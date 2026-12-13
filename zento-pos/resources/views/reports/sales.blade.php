@extends('layouts.app')
@section('title', 'Sales report')
@section('content')
    <x-page-header title="Sales report" subtitle="{{ $categoryId ? 'Sales that include '.($categories->firstWhere('id', $categoryId)?->name ?? 'this category').'.' : money($summary['revenue']).' across '.$summary['sales_count'].' sales.' }}" />
    @include('reports.partials.range', ['export' => 'sales'])
    <x-card class="overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-4 py-3">Receipt</th><th class="px-4 py-3">When</th><th class="px-4 py-3">Customer</th><th class="px-4 py-3">Method</th><th class="px-4 py-3">Total</th>
            </tr></thead>
            <tbody>
                @foreach ($sales as $sale)
                    <tr class="border-t">
                        <td class="px-4 py-3"><a class="text-emerald-700" href="{{ route('sales.show', $sale) }}">{{ $sale->receipt_no }}</a></td>
                        <td class="px-4 py-3">{{ local_dt($sale->sold_at) }}</td>
                        <td class="px-4 py-3">{{ $sale->customer?->name ?? 'Walk-in' }}</td>
                        <td class="px-4 py-3">{{ ucfirst($sale->payment_method) }}</td>
                        <td class="px-4 py-3">{{ money($sale->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $sales->links() }}</div>
@endsection
