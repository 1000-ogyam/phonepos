@extends('layouts.app')
@section('title', 'Products')
@section('content')
    <x-page-header title="Products" subtitle="Phones are tracked by IMEI. Accessories are tracked by quantity.">
        @if (auth()->user()->hasPermission('products.manage'))
            <x-dialog title="Add product" name="product-create" :show="old('_modal') === 'product-create'" size="max-w-3xl">
                <x-slot:trigger>
                    <button type="button" class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm font-medium text-white" @click="open = true">Add product</button>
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
    <form method="GET" data-live class="mb-4">
        <label class="sr-only" for="q">Search products</label>
        <input id="q" name="q" value="{{ $search }}" placeholder="Name, model, SKU, barcode" class="w-full max-w-md rounded-lg border-slate-300 text-sm">
    </form>
    <x-card class="overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-4 py-3">Product</th><th class="px-4 py-3">SKU</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Price</th><th class="px-4 py-3">On hand</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody>
                @forelse ($products as $product)
                    @php $qty = $stock[$product->id] ?? 0; @endphp
                    <tr class="border-t border-slate-100">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $product->name }}</p>
                            <p class="text-xs text-slate-500">{{ $product->brand?->name }} {{ $product->model }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $product->sku }}</td>
                        <td class="px-4 py-3">{{ $product->track_type === 'imei' ? 'IMEI' : 'Quantity' }}</td>
                        <td class="px-4 py-3">{{ money($product->selling_price) }}</td>
                        <td class="px-4 py-3">
                            {{ $qty }}
                            @if ($qty <= $product->reorder_level)
                                <x-badge tone="amber">Low stock</x-badge>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right space-x-3">
                            @if (auth()->user()->hasPermission('products.manage'))
                                <button type="button" class="text-sky-700" @click="$dispatch('dialog-open', 'product-{{ $product->id }}')">Edit</button>
                            @endif
                            <a class="text-sky-700" href="{{ route('products.show', $product) }}">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No products yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-3">{{ $products->links() }}</div>
    @if (auth()->user()->hasPermission('products.manage'))
        @foreach ($products as $product)
            <x-dialog title="Edit {{ $product->name }}" name="product-{{ $product->id }}" :show="old('_modal') === 'product-'.$product->id" size="max-w-3xl">
                @include('products.partials.fields', [
                    'lockedType' => (bool) $product->movements_exists,
                    'modal' => 'product-'.$product->id,
                    'inDialog' => true,
                ])
            </x-dialog>
        @endforeach
    @endif
@endsection
