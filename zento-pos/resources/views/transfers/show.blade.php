@extends('layouts.app')
@section('title', $transfer->reference)
@section('content')
    <x-page-header :title="$transfer->reference" :subtitle="$transfer->fromBranch?->name.' → '.$transfer->toBranch?->name">
        <x-badge :tone="status_tone($transfer->status)">{{ status_label($transfer->status) }}</x-badge>
    </x-page-header>
    <x-form-errors />
    <x-card>
        <ul class="divide-y text-sm">
            @foreach ($transfer->items as $item)
                <li class="py-2">{{ $item->product?->name }} · {{ $item->unit?->imei ?? ($item->quantity.' pcs') }}</li>
            @endforeach
        </ul>
        <div class="mt-4 flex gap-2">
            @if ($transfer->status === 'pending')
                <form method="POST" action="{{ route('transfers.dispatch', $transfer) }}" data-confirm="Send this stock? It will leave the source branch.">@csrf<button class="btn-primary">Mark in transit</button></form>
            @endif
            @if ($transfer->status === 'in_transit')
                <form method="POST" action="{{ route('transfers.receive', $transfer) }}" data-confirm="Receive this stock into the destination branch?">@csrf<button class="btn-primary">Mark received</button></form>
            @endif
        </div>
    </x-card>
@endsection
