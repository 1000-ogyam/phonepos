<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\ProfitService;
use App\Services\StockService;
use App\Support\BranchContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('reports.index');
    }

    public function sales(Request $request, ProfitService $profit): View
    {
        [$from, $to] = $this->range($request);
        $categoryId = $this->categoryId($request);
        $summary = $profit->summarize($from, $to, BranchContext::id());
        $sales = Sale::query()
            ->with(['customer', 'user', 'branch', 'items.product.category'])
            ->forBranch()
            ->whereBetween('sold_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($categoryId, fn ($query) => $query->whereHas('items.product', fn ($product) => $product->where('category_id', $categoryId)))
            ->latest('sold_at')
            ->paginate(10)
            ->withQueryString();

        return view('reports.sales', [
            'sales' => $sales,
            'summary' => $summary,
            'from' => $from,
            'to' => $to,
            'categoryId' => $categoryId,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function inventory(Request $request, StockService $stock): View
    {
        $branchId = BranchContext::id();
        $categoryId = $this->categoryId($request);
        $onHand = $stock->onHandMap($branchId);
        $products = Product::query()
            ->with(['category', 'brand'])
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->orderBy('name')
            ->get()
            ->map(function (Product $product) use ($onHand) {
                $product->on_hand = $onHand[$product->id] ?? 0;

                return $product;
            });

        return view('reports.inventory', [
            'products' => $products,
            'categoryId' => $categoryId,
            'categories' => Category::query()->orderBy('name')->get(),
            'from' => now()->startOfMonth(),
            'to' => now(),
        ]);
    }

    public function expenses(Request $request): View
    {
        [$from, $to] = $this->range($request);
        $expenses = Expense::query()
            ->with(['category', 'branch', 'user'])
            ->forBranch()
            ->whereBetween('spent_on', [$from->toDateString(), $to->toDateString()])
            ->orderByDesc('spent_on')
            ->paginate(10)
            ->withQueryString();
        $total = (float) Expense::query()
            ->forBranch()
            ->whereBetween('spent_on', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');

        return view('reports.expenses', compact('expenses', 'total', 'from', 'to'));
    }

    public function profit(Request $request, ProfitService $profit): View
    {
        [$from, $to] = $this->range($request);
        $summary = $profit->summarize($from, $to, BranchContext::id());

        return view('reports.profit', compact('summary', 'from', 'to'));
    }

    public function export(Request $request, string $type, ProfitService $profit, StockService $stock)
    {
        [$from, $to] = $this->range($request);
        $format = $request->query('format', 'csv');
        $branchId = BranchContext::id();

        $categoryId = $this->categoryId($request);
        [$title, $headers, $rows] = match ($type) {
            'sales' => $this->salesRows($from, $to, $categoryId),
            'inventory' => $this->inventoryRows($stock, $branchId, $categoryId),
            'expenses' => $this->expenseRows($from, $to),
            'profit' => $this->profitRows($profit, $from, $to, $branchId),
            default => abort(404),
        };

        if ($format === 'pdf') {
            return Pdf::loadView('reports.pdf', compact('title', 'headers', 'rows', 'from', 'to'))
                ->setPaper('a4')
                ->download(str($title)->slug().'.pdf');
        }

        return $this->csv($title, $headers, $rows);
    }

    private function range(Request $request): array
    {
        $from = $request->query('from') ? Carbon::parse($request->query('from')) : now()->startOfMonth();
        $to = $request->query('to') ? Carbon::parse($request->query('to')) : now();

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    private function categoryId(Request $request): ?int
    {
        return $request->filled('category') ? $request->integer('category') : null;
    }

    private function salesRows(Carbon $from, Carbon $to, ?int $categoryId = null): array
    {
        $sales = Sale::query()->with(['customer', 'user'])->forBranch()
            ->whereBetween('sold_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($categoryId, fn ($query) => $query->whereHas('items.product', fn ($product) => $product->where('category_id', $categoryId)))
            ->orderBy('sold_at')->get();

        $rows = $sales->map(fn (Sale $sale) => [
            $sale->receipt_no,
            local_dt($sale->sold_at),
            $sale->customer?->name ?? 'Walk-in',
            $sale->user?->name,
            $sale->payment_method,
            number_format((float) $sale->total, 2, '.', ''),
        ])->all();

        return ['Sales report', ['Receipt', 'When', 'Customer', 'Staff', 'Method', 'Total'], $rows];
    }

    private function inventoryRows(StockService $stock, ?int $branchId, ?int $categoryId = null): array
    {
        $onHand = $stock->onHandMap($branchId);
        $rows = Product::query()
            ->with('category')
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product) => [
                $product->name,
                $product->category?->name,
                $product->sku,
                $product->track_type,
                $onHand[$product->id] ?? 0,
                $product->reorder_level,
                number_format((float) $product->selling_price, 2, '.', ''),
            ])->all();

        return ['Inventory report', ['Product', 'Category', 'SKU', 'Tracking', 'On hand', 'Reorder', 'Price'], $rows];
    }

    private function expenseRows(Carbon $from, Carbon $to): array
    {
        $rows = Expense::query()->with('category')->forBranch()
            ->whereBetween('spent_on', [$from->toDateString(), $to->toDateString()])
            ->orderBy('spent_on')->get()
            ->map(fn (Expense $expense) => [
                $expense->spent_on->format('Y-m-d'),
                $expense->category?->name,
                $expense->note,
                number_format((float) $expense->amount, 2, '.', ''),
            ])->all();

        return ['Expenses report', ['Date', 'Category', 'Note', 'Amount'], $rows];
    }

    private function profitRows(ProfitService $profit, Carbon $from, Carbon $to, ?int $branchId): array
    {
        $summary = $profit->summarize($from, $to, $branchId);
        $rows = [
            ['Revenue', number_format($summary['revenue'], 2, '.', '')],
            ['COGS', number_format($summary['cogs'], 2, '.', '')],
            ['Gross profit', number_format($summary['gross_profit'], 2, '.', '')],
            ['Expenses', number_format($summary['expenses'], 2, '.', '')],
            ['Net profit', number_format($summary['net_profit'], 2, '.', '')],
        ];

        return ['Profit report', ['Metric', 'Amount'], $rows];
    }

    private function csv(string $title, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, str($title)->slug().'.csv', ['Content-Type' => 'text/csv']);
    }
}
