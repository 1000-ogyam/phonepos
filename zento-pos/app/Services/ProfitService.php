<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ProfitService
{
    public function summarize(Carbon $from, Carbon $to, ?int $branchId = null): array
    {
        $sales = $this->sales($from, $to, $branchId);
        $expenses = (float) Expense::query()
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->whereBetween('spent_on', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');

        $subtotal = (float) $sales->sum(fn (Sale $sale) => (float) $sale->subtotal);
        $discount = (float) $sales->sum(fn (Sale $sale) => (float) $sale->discount);
        $tax = (float) $sales->sum(fn (Sale $sale) => (float) $sale->tax);
        $revenue = (float) $sales->sum(fn (Sale $sale) => (float) $sale->total);
        $cogs = (float) $sales->sum(fn (Sale $sale) => $sale->items->sum(
            fn ($item) => (float) $item->cost_price * (int) $item->quantity
        ));
        $gross = round($subtotal - $discount - $cogs, 2);

        return [
            'sales_count' => $sales->count(),
            'revenue' => round($revenue, 2),
            'subtotal' => round($subtotal, 2),
            'discount' => round($discount, 2),
            'tax' => round($tax, 2),
            'cogs' => round($cogs, 2),
            'gross_profit' => $gross,
            'expenses' => round($expenses, 2),
            'net_profit' => round($gross - $expenses, 2),
            'sales' => $sales,
        ];
    }

    public function dailySeries(Carbon $from, Carbon $to, ?int $branchId = null): array
    {
        $sales = $this->sales($from, $to, $branchId);
        $labels = [];
        $values = [];
        $cursor = $from->copy()->startOfDay();
        $end = $to->copy()->startOfDay();

        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $labels[] = $cursor->format('D j');
            $values[] = round((float) $sales->filter(
                fn (Sale $sale) => $sale->sold_at->timezone(config('app.timezone'))->toDateString() === $key
            )->sum(fn (Sale $sale) => (float) $sale->total), 2);
            $cursor->addDay();
        }

        return ['labels' => $labels, 'values' => $values];
    }

    public function grouped(Carbon $from, Carbon $to, string $group, ?int $branchId = null): Collection
    {
        $format = match ($group) {
            'month' => 'Y-m',
            'week' => 'o-\WW',
            default => 'Y-m-d',
        };

        $sales = $this->sales($from, $to, $branchId);
        $expenses = Expense::query()
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->whereBetween('spent_on', [$from->toDateString(), $to->toDateString()])
            ->get();

        $keys = $sales->map(fn (Sale $sale) => $sale->sold_at->timezone(config('app.timezone'))->format($format))
            ->merge($expenses->map(function (Expense $expense) use ($format, $group) {
                $date = $expense->spent_on->copy()->timezone(config('app.timezone'));

                return $group === 'week' ? $date->startOfWeek(Carbon::MONDAY)->format($format) : $date->format($format);
            }))
            ->unique()
            ->sort()
            ->values();

        return $keys->map(function (string $key) use ($sales, $expenses, $format, $group) {
            $bucketSales = $sales->filter(fn (Sale $sale) => $sale->sold_at->timezone(config('app.timezone'))->format($format) === $key);
            $bucketExpenses = $expenses->filter(function (Expense $expense) use ($format, $group, $key) {
                $date = $expense->spent_on->copy();
                $bucket = $group === 'week' ? $date->startOfWeek(Carbon::MONDAY)->format($format) : $date->format($format);

                return $bucket === $key;
            });

            $subtotal = (float) $bucketSales->sum(fn (Sale $sale) => (float) $sale->subtotal);
            $discount = (float) $bucketSales->sum(fn (Sale $sale) => (float) $sale->discount);
            $cogs = (float) $bucketSales->sum(fn (Sale $sale) => $sale->items->sum(
                fn ($item) => (float) $item->cost_price * (int) $item->quantity
            ));
            $gross = round($subtotal - $discount - $cogs, 2);
            $expenseTotal = round((float) $bucketExpenses->sum('amount'), 2);

            return [
                'label' => $key,
                'revenue' => round((float) $bucketSales->sum(fn (Sale $sale) => (float) $sale->total), 2),
                'gross_profit' => $gross,
                'expenses' => $expenseTotal,
                'net_profit' => round($gross - $expenseTotal, 2),
            ];
        });
    }

    public function topProducts(Carbon $from, Carbon $to, ?int $branchId = null, int $limit = 5): Collection
    {
        return SaleItem::query()
            ->selectRaw('product_id, SUM(quantity) as qty, SUM(total) as revenue')
            ->whereHas('sale', function ($query) use ($from, $to, $branchId) {
                $query->whereBetween('sold_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
                    ->when($branchId, fn ($inner) => $inner->where('branch_id', $branchId));
            })
            ->groupBy('product_id')
            ->orderByDesc('qty')
            ->limit($limit)
            ->get();
    }

    public function topStaff(Carbon $from, Carbon $to, ?int $branchId = null, int $limit = 5): Collection
    {
        return Sale::query()
            ->selectRaw('user_id, COUNT(*) as sales_count, SUM(total) as revenue')
            ->whereBetween('sold_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->groupBy('user_id')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get();
    }

    private function sales(Carbon $from, Carbon $to, ?int $branchId): Collection
    {
        return Sale::query()
            ->with('items')
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->whereBetween('sold_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('sold_at')
            ->get();
    }
}
