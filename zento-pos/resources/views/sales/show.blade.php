@extends('layouts.app')
@section('title', $sale->receipt_no)
@section('content')
    <x-page-header :title="$sale->receipt_no" subtitle="{{ local_dt($sale->sold_at) }} · {{ $sale->branch?->name }}">
        <button type="button" class="no-print btn-secondary" onclick="window.print()">Print</button>
        <a href="{{ route('sales.pdf', $sale) }}" class="btn-primary no-print">PDF</a>
    </x-page-header>
    <x-card>
        @include('receipts.body', ['sale' => $sale, 'logo' => $logo])
    </x-card>
@endsection
