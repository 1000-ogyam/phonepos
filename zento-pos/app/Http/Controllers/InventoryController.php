<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdjustmentRequest;
use App\Http\Requests\StockInRequest;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\ActivityLogger;
use App\Services\StockService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $branchId = BranchContext::id();
        $filter = $request->query('filter');
        $search = trim((string) $request->query('q', ''));
        $branches = $branchId
            ? Branch::query()->whereKey($branchId)->get()
            : Branch::query()->where('is_active', true)->orderBy('name')->get();

        $products = Product::query()
            ->with(['category', 'brand'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get();

        $quantities = StockMovement::query()
            ->selectRaw('product_id, branch_id, SUM(quantity) as qty')
            ->groupBy('product_id', 'branch_id')
            ->get()
            ->keyBy(fn ($row) => $row->product_id.'-'.$row->branch_id);

        $rows = collect();

        foreach ($products as $product) {
            foreach ($branches as $branch) {
                $qty = (int) ($quantities[$product->id.'-'.$branch->id]->qty ?? 0);
                $low = $qty <= $product->reorder_level;

                if ($filter === 'low' && ! $low) {
                    continue;
                }

                $rows->push((object) [
                    'product' => $product,
                    'branch' => $branch,
                    'qty' => $qty,
                    'low' => $low,
                ]);
            }
        }

        $page = (int) $request->query('page', 1);
        $perPage = 10;
        $slice = $rows->slice(($page - 1) * $perPage, $perPage)->values();
        $levels = new \Illuminate\Pagination\LengthAwarePaginator($slice, $rows->count(), $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        return view('inventory.index', [
            'levels' => $levels,
            'filter' => $filter,
            'search' => $search,
            'catalog' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'quantityProducts' => Product::query()->where('is_active', true)->where('track_type', 'quantity')->orderBy('name')->get(),
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'needsBranch' => $branchId === null,
        ]);
    }

    public function create(): View
    {
        return view('inventory.stock-in', [
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'needsBranch' => BranchContext::id() === null,
        ]);
    }

    public function store(StockInRequest $request, StockService $stock, ActivityLogger $log): RedirectResponse
    {
        $branchId = BranchContext::requiredId();

        DB::transaction(function () use ($request, $stock, $log, $branchId) {
            $supplierId = $request->input('supplier_id');

            if ($request->filled('new_supplier')) {
                $supplierId = Supplier::query()->create(['name' => trim($request->string('new_supplier'))])->id;
            }

            $purchase = Purchase::query()->create([
                'branch_id' => $branchId,
                'supplier_id' => $supplierId,
                'user_id' => $request->user()->id,
                'reference' => $this->nextPurchaseReference(),
                'purchased_on' => $request->date('purchased_on'),
                'total' => 0,
                'notes' => $request->input('notes'),
            ]);

            $total = 0;

            foreach ($request->input('lines') as $line) {
                $product = Product::query()->findOrFail($line['product_id']);
                $qty = (int) $line['quantity'];
                $cost = round((float) $line['unit_cost'], 2);
                $lineTotal = round($cost * $qty, 2);

                PurchaseItem::query()->create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'total' => $lineTotal,
                ]);

                if ($product->tracksImei()) {
                    $imeis = preg_split('/[\s,]+/', (string) ($line['imeis'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];

                    if (count($imeis) !== $qty) {
                        throw ValidationException::withMessages([
                            'lines' => "Enter exactly {$qty} IMEI(s) for {$product->name}.",
                        ]);
                    }

                    $stock->receiveImeis($product, $branchId, $imeis, $cost, $request->user(), $purchase, $supplierId ? (int) $supplierId : null, $purchase->purchased_on);
                } else {
                    $stock->receiveQuantity($product, $branchId, $qty, $cost, $request->user(), $purchase);
                }

                $product->update(['cost_price' => $cost]);
                $total += $lineTotal;
            }

            $purchase->update(['total' => $total]);
            $log->log('stock.in', "Stock in {$purchase->reference} for ".money($total), $purchase, [], $request->user(), $branchId);
        });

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

    private function nextPurchaseReference(): string
    {
        $last = Purchase::query()->lockForUpdate()->orderByDesc('id')->value('reference');
        $next = $last ? ((int) substr($last, 3)) + 1 : 1;

        return 'PO-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
