@extends('layouts.app')
@section('title', 'Products')
@section('content')
    <x-page-header title="Products" subtitle="Phones are tracked by IMEI. Accessories are tracked by quantity.">
        @include('exchange.actions', ['type' => 'products', 'label' => 'products'])
        @if (auth()->user()->hasPermission('products.manage'))
            <x-dialog title="Add product" name="product-create" :show="old('_modal') === 'product-create'" size="max-w-2xl">
                <x-slot:trigger>
                    <button type="button" class="btn-primary" @click="open = true">Add product</button>
                </x-slot:trigger>
                @include('products.partials.fields', [
                    'product' => new \App\Models\Product(['track_type' => 'quantity', 'is_active' => true, 'reorder_level' => 2]),
                    'lockedType' => false,
                    'modal' => 'product-create',
                    'inDialog' => true,
                ])
            </x-dialog>
        @endif
    </x-page-header>
    <form method="GET" data-live class="mb-4 flex flex-wrap gap-2">
        <label class="sr-only" for="q">Search products</label>
        <input id="q" name="q" value="{{ $search }}" placeholder="Name, model, SKU, barcode, category" class="w-full max-w-md rounded-lg border-slate-300 text-sm">
        <select name="category" class="rounded-lg border-slate-300 text-sm">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected($categoryId == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </form>
    <x-card class="overflow-x-auto p-0">
        <table class="shop-table">
            <thead><tr>
                <th>Product</th>
                <th>Category</th>
                <th>SKU</th>
                <th>Type</th>
                <th class="num">Cost</th>
                <th class="num">Price</th>
                <th class="num">Profit</th>
                <th class="num">On hand</th>
                <th class="actions">Actions</th>
            </tr></thead>
            <tbody>
                @forelse ($products as $product)
                    @php $qty = $stock[$product->id] ?? 0; @endphp
                    <tr>
                        <td>
                            <p class="name">{{ $product->name }}</p>
                            <p class="meta">{{ trim(($product->brand?->name ?? '').' '.($product->model ?? '')) }}</p>
                        </td>
                        <td>{{ $product->category?->name ?? '—' }}</td>
                        <td class="sku">{{ $product->sku }}</td>
                        <td>{{ $product->track_type === 'imei' ? 'IMEI' : 'Quantity' }}</td>
                        <td class="num">{{ money($product->cost_price) }}</td>
                        <td class="num">{{ money($product->selling_price) }}</td>
                        <td class="num">{{ money((float) $product->selling_price - (float) $product->cost_price) }}</td>
                        <td class="num">
                            {{ $qty }}
                            @if ($qty <= $product->reorder_level)
                                <x-badge tone="amber">Low stock</x-badge>
                            @endif
                        </td>
                        <td class="actions">
                            @if (auth()->user()->hasPermission('products.manage'))
                                <button type="button" class="text-navy-800" @click="$dispatch('dialog-open', 'product-{{ $product->id }}')">Edit</button>
                                <form method="POST" action="{{ route('products.destroy', $product) }}" class="inline" data-confirm="Delete {{ $product->name }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-rose-700">Delete</button>
                                </form>
                            @endif
                            <a class="text-navy-800" href="{{ route('products.show', $product) }}">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty">No products yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-3">{{ $products->links() }}</div>
    @if (auth()->user()->hasPermission('products.manage'))
        @foreach ($products as $product)
            <x-dialog title="Edit {{ $product->name }}" name="product-{{ $product->id }}" :show="old('_modal') === 'product-'.$product->id" size="max-w-2xl">
                @include('products.partials.fields', [
                    'lockedType' => (bool) $product->movements_exists,
                    'modal' => 'product-'.$product->id,
                    'inDialog' => true,
                ])
            </x-dialog>
        @endforeach
    @endif
@endsection
