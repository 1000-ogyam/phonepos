<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdjustmentRequest;
use App\Http\Requests\StockInRequest;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Purchase;
use App\Models\PurchaseReturnItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\ActivityLogger;
use App\Services\PurchaseService;
use App\Services\StockService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $branchId = BranchContext::id();
        $filter = $request->query('filter');
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->filled('category') ? $request->integer('category') : null;
        $branches = $branchId
            ? Branch::query()->whereKey($branchId)->get()
            : Branch::query()->where('is_active', true)->orderBy('name')->get();

        $products = Product::query()
            ->with(['category', 'brand'])
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
            ->get();

        $quantities = StockMovement::query()
            ->selectRaw('product_id, branch_id, SUM(quantity) as qty')
            ->groupBy('product_id', 'branch_id')
            ->get()
            ->keyBy(fn ($row) => $row->product_id.'-'.$row->branch_id);

        $sold = StockMovement::query()
            ->selectRaw('product_id, branch_id, SUM(-quantity) as qty')
            ->whereIn('type', ['sale', 'return'])
            ->groupBy('product_id', 'branch_id')
            ->get()
            ->keyBy(fn ($row) => $row->product_id.'-'.$row->branch_id);

        $rows = collect();

        foreach ($products as $product) {
            foreach ($branches as $branch) {
                $key = $product->id.'-'.$branch->id;
                $qty = (int) ($quantities[$key]->qty ?? 0);
                $soldQty = max(0, (int) ($sold[$key]->qty ?? 0));

                $rows->push((object) [
                    'product' => $product,
                    'branch' => $branch,
                    'qty' => $qty,
                    'sold' => $soldQty,
                    'low' => $qty > 0 && $qty <= (int) $product->reorder_level,
                    'out' => $qty <= 0,
                ]);
            }
        }

        $stats = $rows;
        $rows = match ($filter) {
            'low' => $rows->where('low', true)->values(),
            'out' => $rows->where('out', true)->values(),
            default => $rows,
        };

        $page = (int) $request->query('page', 1);
        $perPage = 10;
        $slice = $rows->slice(($page - 1) * $perPage, $perPage)->values();
        $levels = new \Illuminate\Pagination\LengthAwarePaginator($slice, $rows->count(), $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        $onHand = $stats->where('qty', '>', 0);

        return view('inventory.index', [
            'levels' => $levels,
            'filter' => $filter,
            'search' => $search,
            'categoryId' => $categoryId,
            'categories' => Category::query()->orderBy('name')->get(),
            'catalog' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'quantityProducts' => Product::query()->where('is_active', true)->where('track_type', 'quantity')->orderBy('name')->get(),
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(),
            'needsBranch' => $branchId === null,
            'unitsOnHand' => (int) $onHand->sum('qty'),
            'soldUnits' => (int) $stats->sum('sold'),
            'totalUnits' => (int) $onHand->sum('qty') + (int) $stats->sum('sold'),
            'stockValue' => $onHand->sum(fn ($row) => $row->qty * (float) $row->product->cost_price),
            'retailValue' => $onHand->sum(fn ($row) => $row->qty * (float) $row->product->selling_price),
            'lowCount' => $stats->where('low', true)->count(),
            'outCount' => $stats->where('out', true)->count(),
        ]);
    }

    public function movements(Request $request): View
    {
        $type = $request->query('type');
        $type = is_string($type) && array_key_exists($type, StockMovement::TYPES) ? $type : null;
        $productId = $request->filled('product') ? $request->integer('product') : null;
        $branchFilter = BranchContext::id() ? null : ($request->filled('branch') ? $request->integer('branch') : null);
        $from = $this->queryDate($request, 'from');
        $to = $this->queryDate($request, 'to');
        $search = trim((string) $request->query('q', ''));

        $query = StockMovement::query()
            ->forBranch()
            ->when($type, fn ($inner) => $inner->where('type', $type))
            ->when($productId, fn ($inner) => $inner->where('product_id', $productId))
            ->when($branchFilter, fn ($inner) => $inner->where('branch_id', $branchFilter))
            ->when($from, fn ($inner) => $inner->whereDate('created_at', '>=', $from))
            ->when($to, fn ($inner) => $inner->whereDate('created_at', '<=', $to))
            ->when($search !== '', function ($inner) use ($search) {
                $imei = normalize_imei($search);
                $inner->where(function ($match) use ($search, $imei) {
                    $match->where('reason', 'like', "%{$search}%")
                        ->orWhereHas('product', function ($product) use ($search) {
                            $product->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%");
                        });

                    if ($imei !== '') {
                        $match->orWhereHas('unit', fn ($unit) => $unit->where('imei', 'like', "%{$imei}%"));
                    }
                });
            });

        $totals = (clone $query)
            ->selectRaw('COUNT(*) as movement_count, COALESCE(SUM(CASE WHEN quantity > 0 THEN quantity ELSE 0 END), 0) as qty_in, COALESCE(SUM(CASE WHEN quantity < 0 THEN -quantity ELSE 0 END), 0) as qty_out')
            ->first();

        $movements = $query
            ->with(['product', 'branch', 'user', 'unit', 'reference'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('inventory.movements', [
            'movements' => $movements,
            'totals' => $totals,
            'type' => $type,
            'productId' => $productId,
            'branchFilter' => $branchFilter,
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'products' => Product::query()->orderBy('name')->get(['id', 'name', 'sku']),
            'branches' => BranchContext::id()
                ? collect()
                : Branch::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function purchases(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $purchases = Purchase::query()
            ->with(['supplier', 'user', 'branch'])
            ->withCount('items')
            ->forBranch()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($supplier) => $supplier->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('purchased_on')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('inventory.purchases', [
            'purchases' => $purchases,
            'search' => $search,
        ]);
    }

    public function showPurchase(Purchase $purchase): View
    {
        if (BranchContext::id() && (int) $purchase->branch_id !== BranchContext::id()) {
            abort(404);
        }

        $purchase->load(['supplier', 'user', 'branch', 'items.product', 'returns' => fn ($query) => $query->latest('id')]);
        $imeis = StockMovement::query()
            ->with('unit')
            ->where('reference_type', $purchase->getMorphClass())
            ->where('reference_id', $purchase->id)
            ->whereNotNull('product_unit_id')
            ->get()
            ->groupBy('product_id');
        $returned = PurchaseReturnItem::query()
            ->whereIn('purchase_item_id', $purchase->items->pluck('id'))
            ->selectRaw('purchase_item_id, SUM(quantity) as qty')
            ->groupBy('purchase_item_id')
            ->pluck('qty', 'purchase_item_id');
        $returnableUnits = ProductUnit::query()
            ->whereIn('id', $imeis->flatten()->pluck('product_unit_id')->filter())
            ->where('status', 'in_stock')
            ->where('branch_id', $purchase->branch_id)
            ->orderBy('imei')
            ->get()
            ->groupBy('product_id');

        return view('inventory.purchase', [
            'purchase' => $purchase,
            'imeis' => $imeis,
            'returned' => $returned,
            'returnableUnits' => $returnableUnits,
            'canReturn' => (auth()->user()?->hasPermission('suppliers.manage') ?? false)
                && BranchContext::id() === (int) $purchase->branch_id,
        ]);
    }

    public function create(): View
    {
        return view('inventory.stock-in', [
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(),
            'needsBranch' => BranchContext::id() === null,
        ]);
    }

    public function store(StockInRequest $request, PurchaseService $purchases): RedirectResponse
    {
        $purchases->receive($request->user(), BranchContext::requiredId(), $request->validated());

        return redirect()->route('inventory.index')->with('success', 'Stock received.');
    }

    public function adjustForm(): View
    {
        return view('inventory.adjust', [
            'products' => Product::query()->where('track_type', 'quantity')->where('is_active', true)->orderBy('name')->get(),
            'needsBranch' => BranchContext::id() === null,
        ]);
    }

    public function adjust(AdjustmentRequest $request, StockService $stock, ActivityLogger $log): RedirectResponse
    {
        $branchId = BranchContext::requiredId();
        $product = Product::query()->findOrFail($request->integer('product_id'));
        $signed = $request->input('direction') === 'out'
            ? -1 * $request->integer('quantity')
            : $request->integer('quantity');

        DB::transaction(function () use ($stock, $product, $branchId, $signed, $request, $log) {
            $stock->adjustQuantity($product, $branchId, $signed, $request->string('reason'), $request->user());
            $log->log('stock.adjusted', "Adjusted {$product->name} by {$signed}", $product, ['reason' => $request->input('reason')], $request->user(), $branchId);
        });

        return redirect()->route('inventory.index')->with('success', 'Stock adjusted.');
    }

    public function units(Request $request): View
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));
        $units = ProductUnit::query()
            ->with(['product', 'branch', 'dealer'])
            ->forBranch()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where('imei', 'like', "%".normalize_imei($search).'%'))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('inventory.units', [
            'units' => $units,
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function markReturned(ProductUnit $unit, ActivityLogger $log): RedirectResponse
    {
        if ($unit->status !== 'sold') {
            return back()->with('error', 'Only a sold phone can be marked returned.');
        }

        $unit->update(['status' => 'returned']);
        $log->log('unit.returned', "IMEI {$unit->imei} marked returned", $unit);

        return back()->with('success', 'Phone marked as returned. Restock it when it is ready to sell.');
    }

    public function restock(ProductUnit $unit, StockService $stock, ActivityLogger $log): RedirectResponse
    {
        if ($unit->status !== 'returned') {
            return back()->with('error', 'Only a returned phone can go back on the shelf.');
        }

        $branchId = BranchContext::requiredId();

        DB::transaction(function () use ($unit, $stock, $log, $branchId) {
            $unit->update(['status' => 'in_stock', 'branch_id' => $branchId, 'sold_at' => null, 'sale_item_id' => null]);
            $stock->record($branchId, $unit->product, 1, 'return', request()->user(), $unit, null, 'Restocked after return');
            $log->log('unit.restocked', "IMEI {$unit->imei} restocked", $unit, [], request()->user(), $branchId);
        });

        return back()->with('success', 'Phone is back in stock.');
    }

    private function queryDate(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
