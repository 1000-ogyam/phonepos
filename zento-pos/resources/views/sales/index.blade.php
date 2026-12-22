@extends('layouts.app')
@section('title', $mine ? 'My Sales' : 'Receipts')
@section('content')
    <x-page-header :title="$mine ? 'My Sales' : 'Receipts'" :subtitle="$mine ? 'Sales you recorded at this shop.' : 'Sales for the branch you are viewing.'">
        <a href="{{ route('pos.index') }}" class="btn-primary">Back to POS</a>
    </x-page-header>
    <x-card class="overflow-x-auto p-0">
        <table class="shop-table">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th>Receipt</th><th>When</th><th>Customer</th><th>Staff</th><th class="num">Total</th><th class="actions">Actions</th>
            </tr></thead>
            <tbody>
                @forelse ($sales as $sale)
                    <tr class="border-t border-slate-100">
                        <td class="px-4 py-3 font-medium">{{ $sale->receipt_no }}</td>
                        <td class="px-4 py-3">{{ local_dt($sale->sold_at) }}</td>
                        <td class="px-4 py-3">{{ $sale->customer?->name ?? 'Walk-in' }}</td>
                        <td class="px-4 py-3">{{ $sale->user?->name }}</td>
                        <td class="num">{{ money($sale->total) }}</td>
                        <td class="actions">
                            <a href="{{ route('sales.show', $sale) }}" class="text-navy-800">Open</a>
                            @if (auth()->user()->hasPermission('sales.edit'))
                                <a href="{{ route('sales.edit', $sale) }}" class="text-navy-800">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No sales yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $sales->links() }}</div>
@endsection
