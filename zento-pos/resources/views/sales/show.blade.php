@extends('layouts.app')
@section('title', $sale->receipt_no)
@section('content')
    <x-page-header :title="$sale->receipt_no" subtitle="{{ local_dt($sale->sold_at) }} · {{ $sale->branch?->name }}">
        <button type="button" class="no-print rounded-lg bg-white px-4 py-2 text-sm ring-1 ring-slate-300" onclick="window.print()">Print</button>
        <a href="{{ route('sales.pdf', $sale) }}" class="no-print rounded-lg bg-[#0B1F33] px-4 py-2 text-sm font-medium text-white">PDF</a>
    </x-page-header>
    <x-card>
        @include('receipts.body', ['sale' => $sale, 'logo' => $logo])
    </x-card>
@endsection
