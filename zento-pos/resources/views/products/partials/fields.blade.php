@php
    $mine = old('_modal') === $modal && (string) old('_record', '') === (string) ($product->exists ? $product->id : '');
    $pick = fn ($key, $default = null) => $mine ? old($key, $default) : $default;
    $prefix = $modal.($product->exists ? '-'.$product->id : '');
    $active = $pick('is_active', $product->is_active ?? true);
    $activeOn = ! in_array($active, [false, 0, '0', null], true);
    $lockedType = $lockedType ?? false;
    $selectedBranch = \App\Support\BranchContext::id();
    $stockShops = $stockShops ?? \App\Models\Branch::query()
        ->where('is_active', true)
        ->when($selectedBranch, fn ($query) => $query->whereKey($selectedBranch))
        ->orderBy('name')
        ->get();
    $productStock = $productStock ?? [];
    if ($product->exists && $productStock === []) {
        foreach ($stockShops as $shop) {
            $productStock[$shop->id] = app(\App\Services\StockService::class)->onHand($product->id, $shop->id);
        }
    }
    $track = $pick('track_type', $product->track_type ?: 'quantity');
@endphp
<form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" enctype="multipart/form-data" class="grid gap-4 sm:grid-cols-2" x-data="{ track: @js($track) }">
    @csrf
    @if ($product->exists) @method('PUT') @endif
    <input type="hidden" name="_modal" value="{{ $modal }}">
    <input type="hidden" name="_record" value="{{ $product->exists ? $product->id : '' }}">
    @if ($mine)<div class="sm:col-span-2"><x-form-errors /></div>@endif
    <x-field label="Name" name="name" :id="$prefix.'-name'" :value="$pick('name', $product->name)" :show-error="$mine" raw required />
    <x-field label="Model" name="model" :id="$prefix.'-model'" :value="$pick('model', $product->model)" :show-error="$mine" raw />
    <div>
        <label class="block text-sm font-medium" for="{{ $prefix }}-category">Category</label>
        <select id="{{ $prefix }}-category" name="category_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            <option value="">Select</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected($pick('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <input name="new_category" value="{{ $pick('new_category') }}" placeholder="Or type a new category" class="mt-2 w-full rounded-lg border-slate-300 text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium" for="{{ $prefix }}-brand">Brand</label>
        <select id="{{ $prefix }}-brand" name="brand_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            <option value="">None</option>
            @foreach ($brands as $brand)
                <option value="{{ $brand->id }}" @selected($pick('brand_id', $product->brand_id) == $brand->id)>{{ $brand->name }}</option>
            @endforeach
        </select>
        <input name="new_brand" value="{{ $pick('new_brand') }}" placeholder="Or type a new brand" class="mt-2 w-full rounded-lg border-slate-300 text-sm">
    </div>
    <x-field label="SKU" name="sku" :id="$prefix.'-sku'" :value="$pick('sku', $product->sku)" :show-error="$mine" raw required />
    <x-field label="Barcode" name="barcode" :id="$prefix.'-barcode'" :value="$pick('barcode', $product->barcode)" :show-error="$mine" raw />
    <x-field label="Cost price" name="cost_price" :id="$prefix.'-cost'" type="number" step="0.01" :value="$pick('cost_price', $product->cost_price)" :show-error="$mine" raw required />
    <x-field label="Selling price" name="selling_price" :id="$prefix.'-price'" type="number" step="0.01" :value="$pick('selling_price', $product->selling_price)" :show-error="$mine" raw required />
    <x-field label="Reorder level" name="reorder_level" :id="$prefix.'-reorder'" type="number" :value="$pick('reorder_level', $product->reorder_level ?? 2)" :show-error="$mine" raw required />
    <div>
        <label class="block text-sm font-medium" for="{{ $prefix }}-track">Tracking</label>
        <select id="{{ $prefix }}-track" name="track_type" class="mt-1 w-full rounded-lg border-slate-300 text-sm" x-model="track" @disabled($lockedType)>
            <option value="quantity" @selected($track === 'quantity')>Quantity</option>
            <option value="imei" @selected($track === 'imei')>IMEI</option>
        </select>
        @if ($lockedType)
            <input type="hidden" name="track_type" value="{{ $product->track_type }}">
            <p class="mt-1 text-xs text-slate-500">Tracking is locked because this product already has stock history.</p>
        @endif
    </div>
    <div class="sm:col-span-2" x-show="track === 'quantity'" x-cloak>
        <p class="text-sm font-medium">Stock</p>
        @if ($stockShops->isEmpty())
            <p class="mt-1 text-xs text-slate-500">Add a shop in Settings before entering stock.</p>
        @else
            <div class="mt-1 grid gap-3 sm:grid-cols-2">
                @foreach ($stockShops as $shop)
                    <x-field
                        label="{{ $shop->name }}"
                        name="stock[{{ $shop->id }}]"
                        :id="$prefix.'-stock-'.$shop->id"
                        type="number"
                        min="0"
                        :value="$pick('stock.'.$shop->id, $productStock[$shop->id] ?? 0)"
                        :show-error="$mine"
                        raw
                    />
                @endforeach
            </div>
            <p class="mt-1 text-xs text-slate-500">{{ $selectedBranch ? 'This count is the stock on hand in the selected shop.' : 'All branches is selected, so each shop has its own count.' }}</p>
        @endif
    </div>
    <div class="sm:col-span-2" x-show="track === 'imei'" x-cloak>
        <p class="text-sm font-medium">Stock</p>
        <p class="mt-1 text-xs text-slate-500">Phones are counted by IMEI. Add or remove handsets from Inventory, Stock in.</p>
        @if ($product->exists)
            <ul class="mt-2 space-y-1 text-sm text-slate-700">
                @foreach ($stockShops as $shop)
                    <li>{{ $shop->name }}: {{ (int) ($productStock[$shop->id] ?? 0) }}</li>
                @endforeach
            </ul>
        @endif
    </div>
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium" for="{{ $prefix }}-description">Description</label>
        <textarea id="{{ $prefix }}-description" name="description" rows="2" class="mt-1 w-full rounded-lg border-slate-300 text-sm">{{ $pick('description', $product->description) }}</textarea>
    </div>
    <div>
        <label class="block text-sm font-medium" for="{{ $prefix }}-image">Image</label>
        <input id="{{ $prefix }}-image" name="image" type="file" accept="image/*" class="mt-1 block w-full text-sm">
    </div>
    <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked($activeOn)> Active
    </label>
    <div class="sm:col-span-2 flex justify-end gap-2">
        @if (!empty($inDialog))
            <button type="button" class="btn-secondary" @click="open = false">Cancel</button>
        @endif
        <button class="btn-primary">Save product</button>
    </div>
</form>
