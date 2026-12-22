<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\ActivityLogger;
use App\Services\StockService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function index(Request $request, StockService $stock): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->filled('category') ? $request->integer('category') : null;
        $branchId = BranchContext::id();
        $categories = Category::query()->withCount('products')->orderBy('name')->get();
        $products = Product::query()
            ->with(['category', 'brand'])
            ->withExists('movements')
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $stockShops = Branch::query()
            ->where('is_active', true)
            ->when($branchId, fn ($query) => $query->whereKey($branchId))
            ->orderBy('name')
            ->get();
        $branchStock = [];
        StockMovement::query()
            ->selectRaw('product_id, branch_id, SUM(quantity) as qty')
            ->whereIn('product_id', $products->pluck('id'))
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->groupBy('product_id', 'branch_id')
            ->get()
            ->each(function ($row) use (&$branchStock) {
                $branchStock[$row->product_id][$row->branch_id] = (int) $row->qty;
            });

        return view('products.index', [
            'products' => $products,
            'search' => $search,
            'categoryId' => $categoryId,
            'categoryName' => $categories->firstWhere('id', $categoryId)?->name,
            'stock' => $stock->onHandMap($branchId),
            'stockShops' => $stockShops,
            'branchStock' => $branchStock,
            'categories' => $categories,
            'brands' => Brand::query()->orderBy('name')->get(),
            'trashCount' => Product::onlyTrashed()->count(),
        ]);
    }

    public function trash(): View
    {
        return view('products.trash', [
            'products' => Product::onlyTrashed()->with('category')->orderBy('name')->paginate(10),
        ]);
    }

    public function restore(int $product, ActivityLogger $log): RedirectResponse
    {
        $item = Product::onlyTrashed()->findOrFail($product);
        $item->restore();
        $log->log('product.restored', "Restored product {$item->name}", $item);

        return redirect()->route('products.trash')->with('success', 'Product restored.');
    }

    public function template(): StreamedResponse
    {
        $headers = ['Name', 'SKU', 'Selling price', 'Cost price', 'Category', 'Brand', 'Model', 'Barcode', 'Reorder level', 'Tracking', 'Description', 'Active'];

        return response()->streamDownload(function () use ($headers) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            fclose($out);
        }, 'products-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(): View
    {
        return view('products.form', [
            'product' => new Product(['track_type' => 'quantity', 'is_active' => true, 'reorder_level' => 2]),
            'categories' => Category::query()->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'lockedType' => false,
        ]);
    }

    public function store(ProductRequest $request, ActivityLogger $log, StockService $stock): RedirectResponse
    {
        $product = Product::query()->create($this->attributes($request));
        $log->log('product.created', "Added product {$product->name}", $product);
        $this->applyStock($request, $product, $stock, $log);

        return back()->with('success', 'Product saved.');
    }

    public function show(Product $product, StockService $stock): View
    {
        $product->load(['category', 'brand']);
        $byBranch = \App\Models\StockMovement::query()
            ->selectRaw('branch_id, SUM(quantity) as qty')
            ->where('product_id', $product->id)
            ->groupBy('branch_id')
            ->get();
        $branchNames = \App\Models\Branch::query()->whereIn('id', $byBranch->pluck('branch_id'))->get()->keyBy('id');
        $byBranch->each(fn ($row) => $row->setRelation('branch', $branchNames->get($row->branch_id)));

        $units = $product->units()->with(['branch', 'dealer'])->latest()->limit(30)->get();
        $movements = $product->movements()
            ->with(['branch', 'user', 'unit', 'reference'])
            ->forBranch()
            ->latest('id')
            ->limit(8)
            ->get();

        return view('products.show', [
            'product' => $product,
            'byBranch' => $byBranch,
            'units' => $units,
            'movements' => $movements,
            'onHand' => $stock->onHand($product->id, BranchContext::id()),
            'categories' => Category::query()->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'lockedType' => $product->movements()->exists(),
        ]);
    }

    public function edit(Product $product): View
    {
        return view('products.form', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'lockedType' => $product->movements()->exists(),
        ]);
    }

    public function update(ProductRequest $request, Product $product, ActivityLogger $log, StockService $stock): RedirectResponse
    {
        $before = ['selling_price' => (float) $product->selling_price, 'cost_price' => (float) $product->cost_price];
        $attributes = $this->attributes($request, $product);

        if ($product->movements()->exists()) {
            $attributes['track_type'] = $product->track_type;
        }

        $product->update($attributes);

        if ($before['selling_price'] !== (float) $product->selling_price || $before['cost_price'] !== (float) $product->cost_price) {
            $log->log('price.changed', "Updated prices for {$product->name}", $product, [
                'before' => $before,
                'after' => ['selling_price' => (float) $product->selling_price, 'cost_price' => (float) $product->cost_price],
            ]);
        } else {
            $log->log('product.updated', "Updated product {$product->name}", $product);
        }

        $this->applyStock($request, $product->fresh(), $stock, $log);

        return back()->with('success', 'Product updated.');
    }

    public function destroy(Product $product, StockService $stock, ActivityLogger $log): RedirectResponse
    {
        if ($stock->onHand($product->id) > 0) {
            return back()->with('error', 'This product still has stock. Deactivate it, or adjust the stock to zero first.');
        }

        $name = $product->name;
        $product->delete();
        $log->log('product.deleted', "Deleted product {$name}");

        return redirect()->route('products.index')->with('success', 'Product deleted.');
    }

    private function applyStock(ProductRequest $request, Product $product, StockService $stock, ActivityLogger $log): void
    {
        if ($product->tracksImei() || ! $request->exists('stock')) {
            return;
        }

        $allowed = BranchContext::id()
            ? [BranchContext::id()]
            : Branch::query()->where('is_active', true)->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach ($request->input('stock', []) as $branchId => $wanted) {
            $branchId = (int) $branchId;

            if (! in_array($branchId, $allowed, true) || $wanted === null || $wanted === '') {
                continue;
            }

            $wanted = (int) $wanted;
            $current = $stock->onHand($product->id, $branchId);
            $delta = $wanted - $current;

            if ($delta === 0) {
                continue;
            }

            $stock->adjustQuantity($product, $branchId, $delta, 'Set from product form', $request->user());
            $log->log(
                'stock.adjusted',
                "Set {$product->name} stock to {$wanted}",
                $product,
                ['from' => $current, 'to' => $wanted],
                $request->user(),
                $branchId,
            );
        }
    }

    private function attributes(ProductRequest $request, ?Product $existing = null): array
    {
        $data = $request->safe()->only([
            'name', 'model', 'sku', 'barcode', 'cost_price', 'selling_price', 'reorder_level', 'track_type', 'description',
        ]);
        $data['category_id'] = $this->categoryId($request);
        $data['brand_id'] = $this->brandId($request);
        $data['is_active'] = $request->boolean('is_active');
        $data['barcode'] = $data['barcode'] ?: null;

        if ($request->hasFile('image')) {
            if ($existing?->image) {
                Storage::disk('public')->delete($existing->image);
            }
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        return $data;
    }

    private function categoryId(ProductRequest $request): int
    {
        if ($request->filled('new_category')) {
            $name = trim($request->string('new_category')->value());
            $existing = Category::query()->where('name', $name)->first();

            if ($existing) {
                return $existing->id;
            }

            $slug = $this->uniqueSlug(Category::class, Str::slug($name) ?: 'category');

            return Category::query()->create(['name' => $name, 'slug' => $slug])->id;
        }

        return (int) $request->input('category_id');
    }

    private function brandId(ProductRequest $request): ?int
    {
        if ($request->filled('new_brand')) {
            $name = trim($request->string('new_brand')->value());

            return Brand::query()->firstOrCreate(['name' => $name])->id;
        }

        return $request->input('brand_id') ? (int) $request->input('brand_id') : null;
    }

    private function uniqueSlug(string $model, string $base): string
    {
        $slug = $base;
        $i = 1;

        while ($model::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }
}
