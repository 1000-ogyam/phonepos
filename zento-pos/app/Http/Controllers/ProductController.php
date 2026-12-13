<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SaleItem;
use App\Services\ActivityLogger;
use App\Services\StockService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request, StockService $stock): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->filled('category') ? $request->integer('category') : null;
        $branchId = BranchContext::id();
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

        $profits = SaleItem::query()
            ->selectRaw('product_id, SUM(total - (cost_price * quantity)) as profit')
            ->when($branchId, fn ($query) => $query->whereHas('sale', fn ($sale) => $sale->where('branch_id', $branchId)))
            ->groupBy('product_id')
            ->pluck('profit', 'product_id');

        return view('products.index', [
            'products' => $products,
            'search' => $search,
            'categoryId' => $categoryId,
            'stock' => $stock->onHandMap($branchId),
            'profits' => $profits,
            'categories' => Category::query()->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
        ]);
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

    public function store(ProductRequest $request, ActivityLogger $log): RedirectResponse
    {
        $product = Product::query()->create($this->attributes($request));
        $log->log('product.created', "Added product {$product->name}", $product);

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

    public function update(ProductRequest $request, Product $product, ActivityLogger $log): RedirectResponse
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
