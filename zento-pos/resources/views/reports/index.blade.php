@extends('layouts.app')
@section('title', 'Reports')
@section('content')
    <x-page-header title="Reports" subtitle="Use the branch switcher to change the scope, then export PDF or CSV." />
    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ([
            ['Sales', 'Receipts, totals, and payment mix.', 'reports.sales'],
            ['Inventory', 'On-hand quantities and reorder levels.', 'reports.inventory'],
            ['Expenses', 'Spending by date.', 'reports.expenses'],
            ['Profit', 'Revenue, cost, expenses, and net.', 'reports.profit'],
        ] as [$title, $text, $route])
            <a href="{{ route($route) }}" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 hover:ring-amber-300">
                <h2 class="text-lg font-semibold">{{ $title }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $text }}</p>
            </a>
        @endforeach
    </div>
@endsection
