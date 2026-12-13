<?php

namespace App\Services\Insights;

use App\Models\Dealer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\SaleItem;
use App\Services\StockService;
use Illuminate\Support\Carbon;

class RuleBasedInsightService implements InsightProvider
{
    public function __construct(private StockService $stock) {}

    public function generate(?int $branchId): array
    {
        $insights = [];

        foreach ($this->lowStock($branchId) as $insight) {
            $insights[] = $insight;
        }

        foreach ($this->slowMoving($branchId) as $insight) {
            $insights[] = $insight;
        }

        $best = $this->bestSellers($branchId);

        if ($best) {
            $insights[] = $best;
        }

        $spike = $this->expenseSpike($branchId);

        if ($spike) {
            $insights[] = $spike;
        }

        foreach ($this->overdueDealers($branchId) as $insight) {
            $insights[] = $insight;
        }

        if ($insights === []) {
            $insights[] = new Insight(
                'Nothing unusual right now',
                'Stock, sales, expenses, and dealer balances look steady for this branch view.',
                'success',
                route('dashboard'),
            );
        }

        return $insights;
    }

    private function lowStock(?int $branchId): array
    {
        $onHand = $this->stock->onHandMap($branchId);
        $insights = [];

        $products = Product::query()->where('is_active', true)->orderBy('name')->get();

        foreach ($products as $product) {
            $qty = $onHand[$product->id] ?? 0;

            if ($qty <= $product->reorder_level) {
                $insights[] = new Insight(
                    $qty === 0 ? "{$product->name} is out of stock" : "{$product->name} is running low",
                    $qty === 0
                        ? 'There is nothing left to sell. Restock before the next rush.'
                        : "{$qty} left, reorder level is {$product->reorder_level}.",
                    $qty === 0 ? 'danger' : 'warning',
                    route('inventory.index', ['filter' => 'low']),
                );
            }

            if (count($insights) >= 5) {
                break;
            }
        }

        return $insights;
    }

    private function slowMoving(?int $branchId): array
    {
        $soldIds = SaleItem::query()
            ->whereHas('sale', function ($query) use ($branchId) {
                $query->where('sold_at', '>=', now()->subDays(30))
                    ->when($branchId, fn ($inner) => $inner->where('branch_id', $branchId));
            })
            ->distinct()
            ->pluck('product_id');

        $onHand = $this->stock->onHandMap($branchId);
        $insights = [];

        $products = Product::query()->where('is_active', true)->whereNotIn('id', $soldIds)->get();

        foreach ($products as $product) {
            $qty = $onHand[$product->id] ?? 0;

            if ($qty > 0) {
                $insights[] = new Insight(
                    "{$product->name} has not sold in 30 days",
                    "{$qty} still on hand. Consider a bundle, a price review, or moving it to the other branch.",
                    'info',
                    route('products.show', $product),
                );
            }

            if (count($insights) >= 3) {
                break;
            }
        }

        return $insights;
    }

    private function bestSellers(?int $branchId): ?Insight
    {
        $rows = SaleItem::query()
            ->selectRaw('product_id, SUM(quantity) as qty')
            ->whereHas('sale', function ($query) use ($branchId) {
                $query->where('sold_at', '>=', now()->subDays(30))
                    ->when($branchId, fn ($inner) => $inner->where('branch_id', $branchId));
            })
            ->groupBy('product_id')
            ->orderByDesc('qty')
            ->limit(3)
            ->get();

        if ($rows->isEmpty()) {
            return null;
        }

        $names = Product::query()->whereIn('id', $rows->pluck('product_id'))->pluck('name', 'id');
        $parts = $rows->map(fn ($row) => ($names[$row->product_id] ?? 'Item').' ('.(int) $row->qty.')')->implode(', ');

        return new Insight(
            'Best sellers this month',
            $parts,
            'success',
            route('reports.sales'),
        );
    }

    private function expenseSpike(?int $branchId): ?Insight
    {
        $start = now()->startOfWeek(Carbon::MONDAY);
        $thisWeek = (float) $this->expenseSum($branchId, $start, now());
        $previous = [];

        for ($i = 1; $i <= 4; $i++) {
            $from = $start->copy()->subWeeks($i);
            $previous[] = $this->expenseSum($branchId, $from, $from->copy()->endOfWeek(Carbon::SUNDAY));
        }

        $average = array_sum($previous) / 4;

        if ($average > 0 && $thisWeek > $average * 1.5) {
            return new Insight(
                'Expenses are higher than usual',
                'This week is '.money($thisWeek).' against a four-week average of '.money($average).'.',
                'warning',
                route('expenses.index'),
            );
        }

        return null;
    }

    private function expenseSum(?int $branchId, Carbon $from, Carbon $to): float
    {
        return (float) Expense::query()
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->whereBetween('spent_on', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');
    }

    private function overdueDealers(?int $branchId): array
    {
        $dealers = Dealer::query()
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->withLedger()
            ->with(['supplyItems.supply'])
            ->where('is_active', true)
            ->get();

        $insights = [];

        foreach ($dealers as $dealer) {
            if ($dealer->balance() <= 0) {
                continue;
            }

            $overdue = $dealer->supplyItems->contains(function ($item) {
                return $item->status === 'with_dealer'
                    && $item->supply
                    && $item->supply->supplied_at->lt(now()->subDays(14));
            });

            if ($overdue) {
                $insights[] = new Insight(
                    "{$dealer->name} has an overdue balance",
                    money($dealer->balance()).' still open, with phones out for more than 14 days.',
                    'danger',
                    route('dealers.show', $dealer),
                );
            }

            if (count($insights) >= 3) {
                break;
            }
        }

        return $insights;
    }
}
