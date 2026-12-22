@extends('layouts.app')
@section('title', $sale->receipt_no)
@section('content')
    <x-page-header :title="$sale->receipt_no" subtitle="{{ local_dt($sale->sold_at) }} · {{ $sale->branch?->name }}">
        @if (auth()->user()->hasPermission('sales.edit'))
            <a href="{{ route('sales.edit', $sale) }}" class="btn-secondary no-print">Edit sale</a>
        @endif
        <button type="button" class="no-print btn-secondary" onclick="window.print()">Print</button>
        <a href="{{ route('sales.pdf', $sale) }}" class="btn-primary no-print">PDF</a>
    </x-page-header>
    <x-card>
        @include('receipts.body', ['sale' => $sale, 'logo' => $logo])
    </x-card>
    @if (auth()->user()->isOwner())
        @php
            $priceLines = $sale->items->filter(fn ($item) => $item->priceChanged() || (float) $item->discount > 0.009);
        @endphp
        @if ($priceLines->isNotEmpty() || (float) $sale->discount > 0.009)
            <x-card class="mt-4 no-print">
                <h2 class="text-sm font-semibold text-navy-900">Price and discount on this sale</h2>
                <ul class="mt-2 space-y-1 text-sm text-slate-700">
                    @foreach ($priceLines as $item)
                        <li>
                            {{ $item->description }}:
                            catalog {{ money($item->catalogPrice()) }},
                            sold at {{ money($item->unit_price) }}@if ((float) $item->discount > 0.009), discount {{ money($item->discount) }}@endif
                        </li>
                    @endforeach
                    @if ((float) $sale->discount > 0.009)
                        <li>Order discount {{ money($sale->discount) }}</li>
                    @endif
                </ul>
            </x-card>
        @endif
        @if ($history->isNotEmpty())
            <x-card class="mt-4 no-print">
                <h2 class="text-sm font-semibold text-navy-900">Sale history</h2>
                <ul class="mt-2 divide-y">
                    @foreach ($history as $log)
                        <li class="py-2">
                            <p class="text-sm text-slate-800">{{ $log->description }}</p>
                            <p class="text-xs text-slate-500">{{ $log->user?->name ?? 'System' }}@if ($log->user?->role) ({{ $log->user->role->name }})@endif · {{ local_dt($log->created_at) }}</p>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        @endif
    @endif
@endsection
