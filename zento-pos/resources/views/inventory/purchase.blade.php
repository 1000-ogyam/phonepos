@extends('layouts.app')
@section('title', $purchase->reference)
@section('content')
    <x-page-header :title="$purchase->reference" :subtitle="trim(($purchase->supplier?->name ?? 'No supplier').' · '.($purchase->branch?->name ?? '').' · '.$purchase->purchased_on?->format('d M Y'))">
        <a href="{{ route('inventory.purchases') }}" class="btn-secondary">All receipts</a>
        <a href="{{ route('inventory.movements') }}" class="btn-secondary">Movements</a>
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
        <table class="shop-table">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th>Product</th>
                <th class="num">Qty</th>
                <th class="num">Returned</th>
                <th class="num">Unit cost</th>
                <th class="num">Total</th>
                <th>IMEI</th>
            </tr></thead>
            <tbody>
                @foreach ($purchase->items as $item)
                    <tr class="border-t">
                        <td class="px-4 py-3">
                            <a href="{{ route('products.show', $item->product_id) }}" class="font-medium">{{ $item->product?->name }}</a>
                            <span class="block text-xs text-slate-400">{{ $item->product?->sku }}</span>
                        </td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">{{ (int) ($returned[$item->id] ?? 0) }}</td>
                        <td class="num">{{ money($item->unit_cost) }}</td>
                        <td class="num">{{ money($item->total) }}</td>
                        <td class="px-4 py-3">
                            @php $units = $imeis->get($item->product_id, collect()); @endphp
                            @forelse ($units as $movement)
                                @if ($movement->unit)
                                    <a href="{{ route('imei.index', ['q' => $movement->unit->imei]) }}" class="block text-navy-800">{{ $movement->unit->imei }}</a>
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
    @if ($purchase->returns->isNotEmpty())
        <x-card class="mt-4">
            <h2 class="text-sm font-medium">Returns to the supplier</h2>
            <ul class="mt-3 divide-y text-sm">
                @foreach ($purchase->returns as $return)
                    <li class="flex justify-between py-2">
                        <span>{{ $return->reference }} · {{ $return->returned_on?->format('d M Y') }}</span>
                        <span>{{ money($return->total) }}</span>
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif
    @if ($canReturn && $purchase->supplier)
        <x-card class="mt-4">
            <h2 class="text-sm font-medium">Return to {{ $purchase->supplier->name }}</h2>
            <p class="mt-1 text-sm text-slate-600">Only goods still in this shop, and only up to what this purchase brought in. Stock drops when the return is saved.</p>
            <form method="POST" action="{{ route('purchases.returns.store', $purchase) }}" class="mt-4 space-y-4">
                @csrf
                <x-form-errors />
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-field label="Date" name="returned_on" type="date" :value="old('returned_on', now()->toDateString())" required />
                    <x-field label="Note" name="notes" :value="old('notes')" />
                </div>
                @php $shownImei = []; @endphp
                @foreach ($purchase->items as $item)
                    @php
                        $left = (int) $item->quantity - (int) ($returned[$item->id] ?? 0);
                        $units = ($item->product?->tracksImei() && ! isset($shownImei[$item->product_id]))
                            ? $returnableUnits->get($item->product_id, collect())
                            : collect();
                        if ($item->product?->tracksImei()) {
                            $shownImei[$item->product_id] = true;
                        }
                    @endphp
                    <div class="rounded-xl bg-slate-50 p-3">
                        <p class="text-sm font-medium">{{ $item->product?->name }} <span class="font-normal text-slate-500">{{ $left }} left on this purchase</span></p>
                        @if ($item->product?->tracksImei())
                            @forelse ($units as $unit)
                                <label class="mt-2 flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="lines[{{ $item->id }}][units][]" value="{{ $unit->id }}">
                                    <span class="font-mono">{{ $unit->imei }}</span>
                                </label>
                            @empty
                                <p class="mt-1 text-sm text-slate-500">No handset from this purchase is still in stock here.</p>
                            @endforelse
                        @elseif ($left > 0)
                            <input type="number" name="lines[{{ $item->id }}][quantity]" min="0" max="{{ $left }}" value="0" class="mt-2 w-32 rounded-lg border-slate-300 text-sm">
                        @else
                            <p class="mt-1 text-sm text-slate-500">Nothing left to return on this line.</p>
                        @endif
                    </div>
                @endforeach
                <button class="btn-primary">Return selected</button>
            </form>
        </x-card>
    @endif
@endsection
