@extends('layouts.app')
@section('title', 'IMEI lookup')
@section('content')
    <x-page-header title="IMEI lookup" subtitle="The full life of a handset: purchase, branch, sale, dealer, transfer, and return." />
    <form method="GET" data-live class="mb-4">
        <label class="sr-only" for="q">IMEI</label>
        <input id="q" name="q" value="{{ $term }}" placeholder="Enter an IMEI" class="w-full max-w-md rounded-lg border-slate-300 text-sm">
    </form>
    @if ($term && ! $unit)
        <x-card><p class="text-sm text-slate-600">No handset matches that IMEI.</p></x-card>
    @endif
    @if ($unit)
        <x-card class="mb-4">
            <p class="text-lg font-semibold">{{ $unit->imei }}</p>
            <p class="text-sm text-slate-600">{{ $unit->product?->name }} · {{ $unit->branch?->name }}</p>
            <div class="mt-2"><x-badge :tone="status_tone($unit->status)">{{ status_label($unit->status) }}</x-badge></div>
            @if ($unit->saleItem?->sale)
                <p class="mt-2 text-sm">Sold on {{ $saleDate = local_dt($unit->saleItem->sale->sold_at) }} to {{ $unit->saleItem->sale->customer?->name ?? 'a walk-in' }}.</p>
            @endif
        </x-card>
        <x-card>
            <ol class="space-y-4">
                @foreach ($timeline as $event)
                    <li>
                        <p class="text-sm font-medium">{{ $event['title'] }}</p>
                        <p class="text-sm text-slate-600">{{ $event['body'] }}</p>
                        <p class="text-xs text-slate-400">{{ local_dt($event['at']) }}</p>
                    </li>
                @endforeach
            </ol>
        </x-card>
    @endif
@endsection
