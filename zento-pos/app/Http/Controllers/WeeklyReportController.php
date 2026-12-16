<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Sale;
use App\Models\SaleItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class WeeklyReportController extends Controller
{
    public function index(Request $request): View
    {
        return view('weekly.index', $this->report($request));
    }

    public function pdf(Request $request)
    {
        $report = $this->report($request);

        return Pdf::loadView('weekly.pdf', $report)
            ->setPaper('a4', 'landscape')
            ->download('weekly-'.$report['start']->format('Y-m-d').'.pdf');
    }

    private function report(Request $request): array
    {
        $start = $request->query('week')
            ? Carbon::parse($request->query('week'))->startOfWeek(Carbon::MONDAY)
            : now()->startOfWeek(Carbon::MONDAY);
        $end = $start->copy()->endOfWeek(Carbon::SUNDAY);
        $categories = Category::query()->orderBy('name')->get(['id', 'name']);
        $categoryId = $request->filled('category') ? $request->integer('category') : null;
        if ($categoryId && ! $categories->contains('id', $categoryId)) {
            $categoryId = null;
        }

        $sales = Sale::query()
            ->forBranch()
            ->with(['items.product', 'customer'])
            ->whereBetween('sold_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->orderBy('sold_at')
            ->get();
        $expenses = $categoryId
            ? collect()
            : Expense::query()
                ->forBranch()
                ->whereBetween('spent_on', [$start->toDateString(), $end->toDateString()])
                ->get()
                ->groupBy(fn (Expense $expense) => $expense->spent_on->toDateString());

        $days = collect(range(0, 6))->map(function (int $offset) use ($start, $sales, $expenses, $categoryId) {
            $date = $start->copy()->addDays($offset);
            $key = $date->toDateString();
            $slices = $sales
                ->filter(fn (Sale $sale) => $sale->sold_at->timezone(config('app.timezone'))->toDateString() === $key)
                ->map(fn (Sale $sale) => $this->slice($sale, $categoryId))
                ->filter()
                ->values();
            $expenseTotal = round((float) ($expenses[$key] ?? collect())->sum('amount'), 2);

            return [
                'name' => strtolower($date->format('l')),
                'weekday' => $date->format('l'),
                'date' => $date->format('j M'),
                'label' => $date->format('l j M'),
                'count' => $slices->count(),
                'total' => round((float) $slices->sum('total'), 2),
                'cash' => round((float) $slices->where('method', 'cash')->sum('total'), 2),
                'momo' => round((float) $slices->where('method', 'momo')->sum('total'), 2),
                'card' => round((float) $slices->where('method', 'card')->sum('total'), 2),
                'expenses' => $expenseTotal,
                'profit' => round((float) $slices->sum('profit') - $expenseTotal, 2),
                'sales' => $slices,
            ];
        });

        return [
            'start' => $start,
            'end' => $end,
            'categoryId' => $categoryId,
            'categories' => $categories,
            'days' => $days,
            'summary' => [
                'count' => (int) $days->sum('count'),
                'total' => round((float) $days->sum('total'), 2),
                'cash' => round((float) $days->sum('cash'), 2),
                'momo' => round((float) $days->sum('momo'), 2),
                'card' => round((float) $days->sum('card'), 2),
                'expenses' => round((float) $days->sum('expenses'), 2),
                'profit' => round((float) $days->sum('profit'), 2),
            ],
        ];
    }

    private function slice(Sale $sale, ?int $categoryId): ?array
    {
        $items = $sale->items;
        if ($categoryId) {
            $items = $items->filter(fn (SaleItem $item) => (int) $item->product?->category_id === $categoryId)->values();
            if ($items->isEmpty()) {
                return null;
            }
        }

        $total = $categoryId
            ? (float) $items->sum(fn (SaleItem $item) => (float) $item->total)
            : (float) $sale->total;
        $profit = $categoryId
            ? (float) $items->sum(fn (SaleItem $item) => (float) $item->total - ((float) $item->cost_price * (int) $item->quantity))
            : $sale->grossProfit();

        return [
            'receipt' => $sale->receipt_no,
            'url' => route('sales.show', $sale),
            'when' => local_dt($sale->sold_at, 'H:i'),
            'customer' => $sale->customer?->name ?? 'Walk-in',
            'items' => $items->map(function (SaleItem $item) {
                $name = $item->product?->name ?: ($item->description ?: 'Item');
                $imei = $item->imei ? ' · '.$item->imei : '';

                return $name.' × '.$item->quantity.$imei;
            })->implode(', '),
            'method' => (string) $sale->payment_method,
            'total' => round($total, 2),
            'profit' => round($profit, 2),
        ];
    }
}
