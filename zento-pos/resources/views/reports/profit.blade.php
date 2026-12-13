@extends('layouts.app')
@section('title', 'Profit report')
@section('content')
    <x-page-header title="Profit report" subtitle="Gross profit is sales after discounts, minus cost. Net subtracts expenses." />
    @include('reports.partials.range', ['export' => 'profit'])
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach (['revenue' => 'Revenue', 'cogs' => 'Cost of goods', 'gross_profit' => 'Gross profit', 'expenses' => 'Expenses', 'net_profit' => 'Net profit'] as $key => $label)
            <x-card><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-xl font-semibold">{{ money($summary[$key]) }}</p></x-card>
        @endforeach
    </div>
@endsection
