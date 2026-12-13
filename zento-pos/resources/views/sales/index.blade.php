@extends('layouts.app')
@section('title', 'Receipts')
@section('content')
    <x-page-header title="Receipts" subtitle="Sales for the branch you are viewing.">
        <a href="{{ route('pos.index') }}" class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm font-medium text-white">Back to POS</a>
    </x-page-header>
    <x-card class="overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-4 py-3">Receipt</th><th class="px-4 py-3">When</th><th class="px-4 py-3">Customer</th><th class="px-4 py-3">Staff</th><th class="px-4 py-3">Total</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody>
                @forelse ($sales as $sale)
                    <tr class="border-t border-slate-100">
                        <td class="px-4 py-3 font-medium">{{ $sale->receipt_no }}</td>
                        <td class="px-4 py-3">{{ local_dt($sale->sold_at) }}</td>
                        <td class="px-4 py-3">{{ $sale->customer?->name ?? 'Walk-in' }}</td>
                        <td class="px-4 py-3">{{ $sale->user?->name }}</td>
                        <td class="px-4 py-3">{{ money($sale->total) }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('sales.show', $sale) }}" class="text-sky-700">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No sales yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $sales->links() }}</div>
@endsection
