@extends('layouts.app')
@section('title', 'Inventory report')
@section('content')
    <x-page-header title="Inventory report" subtitle="Current on-hand stock for the branch view." />
    @include('reports.partials.range', ['export' => 'inventory'])
    <x-card class="overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-4 py-3">Product</th><th class="px-4 py-3">Category</th><th class="px-4 py-3">SKU</th><th class="px-4 py-3">On hand</th><th class="px-4 py-3">Reorder</th><th class="px-4 py-3">Price</th>
            </tr></thead>
            <tbody>
                @foreach ($products as $product)
                    <tr class="border-t">
                        <td class="px-4 py-3">{{ $product->name }}</td>
                        <td class="px-4 py-3">{{ $product->category?->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $product->sku }}</td>
                        <td class="px-4 py-3">{{ $product->on_hand }}</td>
                        <td class="px-4 py-3">{{ $product->reorder_level }}</td>
                        <td class="px-4 py-3">{{ money($product->selling_price) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-card>
@endsection
