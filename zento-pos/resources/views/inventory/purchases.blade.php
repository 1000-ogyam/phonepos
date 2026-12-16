@extends('layouts.app')
@section('title', 'Stock in receipts')
@section('content')
    <x-page-header title="Purchases" subtitle="Each saved purchase adds the stock. A return later takes it back out.">
        @if (auth()->user()->hasPermission('suppliers.manage'))
            @include('suppliers.partials.purchase-dialog')
            <a href="{{ route('suppliers.index') }}" class="btn-secondary">Suppliers</a>
        @endif
        <a href="{{ route('inventory.movements') }}" class="btn-secondary">Stock History</a>
        <a href="{{ route('inventory.index') }}" class="btn-secondary">Stock levels</a>
    </x-page-header>
    <form method="GET" data-live class="mb-4">
        <input name="q" value="{{ $search }}" placeholder="Receipt or supplier" class="rounded-lg border-slate-300 text-sm">
    </form>
    <x-card class="overflow-x-auto p-0">
        <table class="shop-table">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th>Date</th>
                <th>Receipt</th>
                <th>Supplier</th>
                <th>Shop</th>
                <th class="num">Lines</th>
                <th class="num">Total</th>
                <th>By</th>
            </tr></thead>
            <tbody>
                @forelse ($purchases as $purchase)
                    <tr class="border-t">
                        <td class="px-4 py-3">{{ $purchase->purchased_on?->format('d M Y') }}</td>
                        <td class="px-4 py-3"><a href="{{ route('inventory.purchases.show', $purchase) }}" class="font-medium text-navy-800">{{ $purchase->reference }}</a></td>
                        <td class="px-4 py-3">
                            @if ($purchase->supplier && auth()->user()->hasPermission('suppliers.view'))
                                <a class="text-navy-800" href="{{ route('suppliers.show', $purchase->supplier) }}">{{ $purchase->supplier->name }}</a>
                            @else
                                {{ $purchase->supplier?->name ?? '—' }}
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $purchase->branch?->name }}</td>
                        <td class="num">{{ $purchase->items_count }}</td>
                        <td class="num">{{ money($purchase->total) }}</td>
                        <td class="px-4 py-3">{{ $purchase->user?->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No purchases yet. Record one to add stock.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $purchases->links() }}</div>
@endsection
