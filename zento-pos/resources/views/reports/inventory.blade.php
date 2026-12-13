@extends('layouts.app')
@section('title', 'Inventory report')
@section('content')
    <x-page-header title="Inventory report" subtitle="Current on-hand stock for the branch view." />
    @include('reports.partials.range', ['export' => 'inventory'])
    <x-card class="overflow-x-auto p-0">
        <table class="shop-table">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th>Product</th><th>Category</th><th>SKU</th><th class="num">On hand</th><th class="num">Reorder</th><th class="num">Price</th>
            </tr></thead>
            <tbody>
                @foreach ($products as $product)
                    <tr class="border-t">
                        <td class="px-4 py-3">{{ $product->name }}</td>
                        <td class="px-4 py-3">{{ $product->category?->name ?? '—' }}</td>
                        <td class="sku">{{ $product->sku }}</td>
                        <td class="num">{{ $product->on_hand }}</td>
                        <td class="num">{{ $product->reorder_level }}</td>
                        <td class="num">{{ money($product->selling_price) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-card>
@endsection
