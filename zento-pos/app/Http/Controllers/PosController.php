<?php

namespace App\Http\Controllers;

use App\Http\Requests\PosCheckoutRequest;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Services\ArkeselSms;
use App\Services\SaleService;
use App\Services\StockService;
use App\Support\BranchContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(StockService $stock): View
    {
        $branchId = BranchContext::id();
        $customers = $branchId
            ? Customer::query()->forBranch()->orderBy('name')->limit(30)->get(['id', 'name', 'phone'])
            : collect();

        return view('pos.index', [
            'needsBranch' => $branchId === null,
            'branchId' => $branchId,
            'branchName' => $branchId ? Branch::query()->whereKey($branchId)->value('name') : null,
            'switchBranches' => auth()->user()?->isOwner()
                ? Branch::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
                : collect(),
            'customers' => $customers,
            'catalog' => $branchId ? $this->catalog($stock, $branchId) : [],
            'taxRate' => tax_rate(),
            'methods' => payment_methods(),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function catalog(StockService $stock, int $branchId): array
    {
        $onHand = $stock->onHandMap($branchId);
        $units = ProductUnit::query()
            ->where('branch_id', $branchId)
            ->where('status', 'in_stock')
            ->orderBy('imei')
            ->get()
            ->groupBy('product_id');

        return Product::query()
            ->with(['brand', 'category'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function (Product $product) use ($onHand, $units) {
                $availableUnits = ($units[$product->id] ?? collect())->take(40)->map(fn (ProductUnit $unit) => [
                    'id' => $unit->id,
                    'imei' => $unit->imei,
                ])->values();
                $qty = $product->tracksImei()
                    ? (int) ($units[$product->id] ?? collect())->count()
                    : (int) ($onHand[$product->id] ?? 0);

                return [
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'model' => $product->model,
                    'brand' => $product->brand?->name,
                    'category' => $product->category?->name,
                    'sku' => $product->sku,
                    'barcode' => $product->barcode,
                    'image' => $product->image ? asset('storage/'.$product->image) : null,
                    'track_type' => $product->track_type,
                    'unit_price' => (float) $product->selling_price,
                    'on_hand' => $qty,
                    'units' => $availableUnits,
                ];
            })
            ->all();
    }

    public function search(Request $request, StockService $stock): JsonResponse
    {
        $branchId = BranchContext::id();
        $term = trim((string) $request->query('q', ''));

        if ($term === '' || ! $branchId) {
            return response()->json(['results' => []]);
        }

        $results = [];
        $imei = normalize_imei($term);

        if (strlen($imei) >= 8) {
            $unit = ProductUnit::query()->with(['product.brand', 'branch'])->where('imei', $imei)->first();

            if ($unit?->product) {
                $results[] = $this->payload($unit->product, $stock, $branchId, $unit);
            }
        }

        $products = Product::query()
            ->where('is_active', true)
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('barcode', 'like', "%{$term}%")
                    ->orWhere('model', 'like', "%{$term}%");
            })
            ->orderBy('name')
            ->limit(12)
            ->get();

        foreach ($products as $product) {
            if ($product->tracksImei()) {
                $units = ProductUnit::query()
                    ->where('product_id', $product->id)
                    ->where('branch_id', $branchId)
                    ->where('status', 'in_stock')
                    ->limit(8)
                    ->get();

                foreach ($units as $unit) {
                    $results[] = $this->payload($product, $stock, $branchId, $unit);
                }
            } else {
                $results[] = $this->payload($product, $stock, $branchId, null);
            }
        }

        return response()->json(['results' => collect($results)->unique(fn ($row) => $row['key'])->values()]);
    }

    public function customers(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));
        $customers = Customer::query()
            ->forBranch()
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%");
                });
            })
            ->orderBy('name')
            ->limit(12)
            ->get(['id', 'name', 'phone']);

        return response()->json(['customers' => $customers]);
    }

    public function checkout(PosCheckoutRequest $request, SaleService $sales): RedirectResponse|JsonResponse
    {
        $sale = $sales->checkout($request->user(), BranchContext::requiredId(), $request->validated());

        if ($sale->wasRecentlyCreated) {
            $saleId = $sale->id;
            dispatch(function () use ($saleId) {
                $saved = Sale::query()->find($saleId);

                if ($saved) {
                    app(ArkeselSms::class)->notifySale($saved);
                }
            })->afterResponse();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'receipt_no' => $sale->receipt_no,
                'html' => view('receipts.body', ['sale' => $sale])->render(),
            ]);
        }

        return redirect()->route('sales.show', $sale)->with('success', 'Sale '.$sale->receipt_no.' completed.');
    }

    private function payload(Product $product, StockService $stock, int $branchId, ?ProductUnit $unit): array
    {
        $available = $unit
            ? ($unit->status === 'in_stock' && (int) $unit->branch_id === $branchId)
            : true;

        return [
            'key' => $product->id.'-'.($unit->id ?? 'qty'),
            'product_id' => $product->id,
            'product_unit_id' => $unit?->id,
            'name' => $product->name,
            'model' => $product->model,
            'sku' => $product->sku,
            'track_type' => $product->track_type,
            'unit_price' => (float) $product->selling_price,
            'imei' => $unit?->imei,
            'status' => $unit?->status,
            'on_hand' => $product->tracksImei()
                ? ProductUnit::query()->where('product_id', $product->id)->where('branch_id', $branchId)->where('status', 'in_stock')->count()
                : $stock->onHand($product->id, $branchId),
            'available' => $available,
            'hint' => $unit && ! $available
                ? 'IMEI '.status_label($unit->status).($unit->branch ? ' · '.$unit->branch->name : '')
                : null,
        ];
    }
}
