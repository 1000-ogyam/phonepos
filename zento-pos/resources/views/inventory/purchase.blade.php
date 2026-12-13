@extends('layouts.app')
@section('title', $purchase->reference)
@section('content')
    <x-page-header :title="$purchase->reference" :subtitle="trim(($purchase->supplier?->name ?? 'No supplier').' · '.($purchase->branch?->name ?? '').' · '.$purchase->purchased_on?->format('d M Y'))">
        <a href="{{ route('inventory.purchases') }}" class="rounded-lg bg-white px-4 py-2 text-sm ring-1 ring-slate-300">All receipts</a>
        <a href="{{ route('inventory.movements') }}" class="rounded-lg bg-white px-4 py-2 text-sm ring-1 ring-slate-300">Movements</a>
    </x-page-header>
    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        <x-card>
            <p class="text-sm text-slate-500">Total cost</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ money($purchase->total) }}</p>
        </x-card>
        <x-card>
            <p class="text-sm text-slate-500">Received by</p>
            <p class="mt-1 text-lg font-semibold">{{ $purchase->user?->name ?? '—' }}</p>
        </x-card>
        <x-card>
            <p class="text-sm text-slate-500">Note</p>
            <p class="mt-1 text-sm text-slate-700">{{ $purchase->notes ?: '—' }}</p>
        </x-card>
    </div>
    <x-card class="overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-4 py-3">Product</th>
                <th class="px-4 py-3">Qty</th>
                <th class="px-4 py-3">Unit cost</th>
                <th class="px-4 py-3">Total</th>
                <th class="px-4 py-3">IMEI</th>
            </tr></thead>
            <tbody>
                @foreach ($purchase->items as $item)
                    <tr class="border-t">
                        <td class="px-4 py-3">
                            <a href="{{ route('products.show', $item->product_id) }}" class="font-medium">{{ $item->product?->name }}</a>
                            <span class="block text-xs text-slate-400">{{ $item->product?->sku }}</span>
                        </td>
                        <td class="px-4 py-3">{{ $item->quantity }}</td>
                        <td class="px-4 py-3">{{ money($item->unit_cost) }}</td>
                        <td class="px-4 py-3">{{ money($item->total) }}</td>
                        <td class="px-4 py-3">
                            @php $units = $imeis->get($item->product_id, collect()); @endphp
                            @forelse ($units as $movement)
                                @if ($movement->unit)
                                    <a href="{{ route('imei.index', ['q' => $movement->unit->imei]) }}" class="block text-emerald-700">{{ $movement->unit->imei }}</a>
                                @endif
                            @empty
                                —
                            @endforelse
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-card>
@endsection
