@extends('layouts.app')
@section('title', 'Stock in receipts')
@section('content')
    <x-page-header title="Stock in receipts" subtitle="Deliveries recorded from Stock in, with supplier and cost.">
        <a href="{{ route('inventory.movements') }}" class="rounded-lg bg-white px-4 py-2 text-sm ring-1 ring-slate-300">Movements</a>
        <a href="{{ route('inventory.index') }}" class="rounded-lg bg-white px-4 py-2 text-sm ring-1 ring-slate-300">Stock levels</a>
    </x-page-header>
    <form method="GET" data-live class="mb-4">
        <input name="q" value="{{ $search }}" placeholder="Receipt or supplier" class="rounded-lg border-slate-300 text-sm">
    </form>
    <x-card class="overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-4 py-3">Date</th>
                <th class="px-4 py-3">Receipt</th>
                <th class="px-4 py-3">Supplier</th>
                <th class="px-4 py-3">Shop</th>
                <th class="px-4 py-3">Lines</th>
                <th class="px-4 py-3">Total</th>
                <th class="px-4 py-3">By</th>
            </tr></thead>
            <tbody>
                @forelse ($purchases as $purchase)
                    <tr class="border-t">
                        <td class="px-4 py-3">{{ $purchase->purchased_on?->format('d M Y') }}</td>
                        <td class="px-4 py-3"><a href="{{ route('inventory.purchases.show', $purchase) }}" class="font-medium text-emerald-700">{{ $purchase->reference }}</a></td>
                        <td class="px-4 py-3">{{ $purchase->supplier?->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $purchase->branch?->name }}</td>
                        <td class="px-4 py-3">{{ $purchase->items_count }}</td>
                        <td class="px-4 py-3">{{ money($purchase->total) }}</td>
                        <td class="px-4 py-3">{{ $purchase->user?->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No stock-in receipts yet. Use Stock in on Inventory to record a delivery.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $purchases->links() }}</div>
@endsection
