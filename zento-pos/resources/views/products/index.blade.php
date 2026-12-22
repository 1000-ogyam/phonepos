@extends('layouts.app')
@section('title', 'Products')
@section('content')
    @php
        $canManage = auth()->user()->hasPermission('products.manage');
        $query = fn (array $extra = []) => array_filter(array_merge(['q' => $search, 'category' => $categoryId], $extra), fn ($value) => $value !== null && $value !== '');
        $exportLabel = $categoryName ? 'Export '.$categoryName : 'Export';
        $importLabel = $categoryName ? 'Import to '.$categoryName : 'Import';
    @endphp
    <x-page-header title="Products" subtitle="Manage your product catalog">
        @if ($canManage)
            <a href="{{ route('products.trash') }}" class="btn-secondary">Trash ({{ $trashCount }})</a>
            <a href="{{ route('products.template') }}" class="btn-secondary">Template</a>
        @endif
        @include('exchange.actions', [
            'type' => 'products',
            'label' => $categoryName ?: 'products',
            'exportLabel' => $exportLabel,
            'importLabel' => $importLabel,
            'exportQuery' => $categoryId ? ['category' => $categoryId] : [],
            'importCategory' => $categoryId,
        ])
        @if ($canManage)
            <x-dialog title="Add Product" name="product-create" :show="old('_modal') === 'product-create'" size="max-w-2xl">
                <x-slot:trigger>
                    <button type="button" class="btn-primary" @click="open = true">Add Product</button>
                </x-slot:trigger>
                @include('products.partials.fields', [
                    'product' => new \App\Models\Product(['track_type' => 'quantity', 'is_active' => true, 'reorder_level' => 2]),
                    'lockedType' => false,
                    'modal' => 'product-create',
                    'inDialog' => true,
                    'stockShops' => $stockShops,
                    'productStock' => [],
                ])
            </x-dialog>
        @endif
    </x-page-header>
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($categories as $category)
            <a href="{{ route('products.index', $query(['category' => $category->id])) }}" class="{{ $categoryId === $category->id ? 'btn-primary' : 'btn-secondary' }}">{{ $category->name }} ({{ $category->products_count }})</a>
        @endforeach
    </div>
    <form method="GET" data-live class="mb-4 flex flex-wrap items-center gap-2">
        @if ($categoryId)
            <input type="hidden" name="category" value="{{ $categoryId }}">
        @endif
        <label class="sr-only" for="q">Search products</label>
        <input id="q" name="q" value="{{ $search }}" placeholder="Search by name or SKU" class="w-full max-w-md rounded-lg border-slate-300 text-sm">
        <a href="{{ route('products.index') }}" class="{{ $categoryId || $search !== '' ? 'btn-secondary' : 'btn-primary' }}">All</a>
    </form>
    <x-card class="overflow-x-auto p-0">
        <table class="shop-table">
            <thead><tr>
                <th>Product</th>
                <th>SKU</th>
                <th>Category</th>
                <th class="num">Price</th>
                <th class="num">Profit</th>
                <th class="num">Stock</th>
                <th>Status</th>
                <th class="actions">Actions</th>
            </tr></thead>
            <tbody>
                @forelse ($products as $product)
                    @php
                        $qty = $stock[$product->id] ?? 0;
                        $price = (float) $product->selling_price;
                        $profit = $price - (float) $product->cost_price;
                        $margin = $price > 0 ? (int) round($profit / $price * 100) : 0;
                    @endphp
                    <tr>
                        <td>
                            <a class="name text-navy-800" href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
                            <p class="meta">{{ trim(($product->brand?->name ?? '').' '.($product->model ?? '')) }}</p>
                        </td>
                        <td class="sku">{{ $product->sku }}</td>
                        <td>{{ $product->category?->name ?? '—' }}</td>
                        <td class="num">{{ money($product->selling_price) }}</td>
                        <td class="num">{{ money($profit) }} ({{ $margin }}%)</td>
                        <td class="num">
                            {{ $qty }}
                            @if ($qty <= $product->reorder_level)
                                <x-badge tone="amber">Low stock</x-badge>
                            @endif
                        </td>
                        <td>
                            @if ($product->is_active)
                                <x-badge tone="green">Active</x-badge>
                            @else
                                <x-badge>Inactive</x-badge>
                            @endif
                        </td>
                        <td class="actions">
                            @if ($canManage)
                                <button type="button" class="text-navy-800" @click="$dispatch('dialog-open', 'product-{{ $product->id }}')">Edit</button>
                                <form method="POST" action="{{ route('products.destroy', $product) }}" class="inline" data-confirm="Move {{ $product->name }} to trash?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-rose-700">Delete</button>
                                </form>
                            @endif
                            <a class="text-navy-800" href="{{ route('products.show', $product) }}">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">No products yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-3">{{ $products->links() }}</div>
    @if ($canManage)
        @foreach ($products as $product)
            <x-dialog title="Edit {{ $product->name }}" name="product-{{ $product->id }}" :show="old('_modal') === 'product-'.$product->id" size="max-w-2xl">
                @include('products.partials.fields', [
                    'lockedType' => (bool) $product->movements_exists,
                    'modal' => 'product-'.$product->id,
                    'inDialog' => true,
                    'stockShops' => $stockShops,
                    'productStock' => $branchStock[$product->id] ?? [],
                ])
            </x-dialog>
        @endforeach
    @endif
@endsection
