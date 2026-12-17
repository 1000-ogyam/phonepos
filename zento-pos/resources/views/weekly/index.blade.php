@extends('layouts.app')
@section('title', 'Weekly report')
@section('content')
    @php
        $query = fn ($week) => array_filter(['week' => $week, 'category' => $categoryId]);
    @endphp
    <x-page-header title="Week of {{ $start->format('d M') }}" subtitle="Open a day to see only that day’s sales.{{ $categoryId ? ' Expenses are left out of a single category.' : '' }}">
        <a class="btn-secondary" href="{{ route('weekly.index', $query($start->copy()->subWeek()->toDateString())) }}">Previous</a>
        <a class="btn-secondary" href="{{ route('weekly.index', $query($start->copy()->addWeek()->toDateString())) }}">Next</a>
        <button type="button" class="btn-secondary" onclick="window.print()">Print</button>
        <a class="btn-primary" href="{{ route('weekly.pdf', $query($start->toDateString())) }}">PDF</a>
    </x-page-header>
    <form method="GET" data-live class="mb-4 flex flex-wrap items-end gap-2">
        <input type="hidden" name="week" value="{{ $start->toDateString() }}">
        <label class="text-sm">Category
            <select name="category" class="mt-1 block rounded-lg border-slate-300 text-sm">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($categoryId == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
    </form>
    <div class="mb-4 grid gap-4 sm:grid-cols-4">
        <x-card><p class="text-sm text-slate-500">Total Sales</p><p class="text-xl font-semibold">{{ money($summary['total']) }}</p><p class="text-xs text-slate-500">{{ $summary['count'] }} sales</p></x-card>
        <x-card><p class="text-sm text-slate-500">Cash</p><p class="text-xl font-semibold">{{ money($summary['cash']) }}</p></x-card>
        <x-card><p class="text-sm text-slate-500">Momo</p><p class="text-xl font-semibold">{{ money($summary['momo']) }}</p></x-card>
        <x-card><p class="text-sm text-slate-500">Profit (after tax, cost, expenses)</p><p class="text-xl font-semibold">{{ money($summary['profit']) }}</p></x-card>
    </div>
    <x-card class="overflow-x-auto p-0" x-data="{ open: null }">
        <table class="shop-table week-table">
            <thead class="bg-slate-50 text-left text-slate-500">
                <tr>
                    <th>Day</th>
                    <th class="num">Sales</th>
                    <th class="num">Total</th>
                    <th class="num">Cash</th>
                    <th class="num">Momo</th>
                    <th class="num">Card</th>
                    <th class="num">Expenses</th>
                    <th class="num">Profit</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($days as $day)
                    <tr class="week-day{{ $day['count'] === 0 && (float) $day['expenses'] == 0 ? ' is-empty' : '' }}" :class="{ 'is-open': open === '{{ $day['name'] }}' }">
                        <td>
                            <button type="button" class="week-day-btn" @click="open = open === '{{ $day['name'] }}' ? null : '{{ $day['name'] }}'">
                                <span class="week-caret" x-text="open === '{{ $day['name'] }}' ? '▾' : '▸'"></span>
                                <span>
                                    <span class="week-weekday">{{ $day['weekday'] }}</span>
                                    <span class="week-date">{{ $day['date'] }}</span>
                                </span>
                            </button>
                        </td>
                        <td class="num">{{ $day['count'] }}</td>
                        <td class="num">{{ money($day['total']) }}</td>
                        <td class="num">{{ money($day['cash']) }}</td>
                        <td class="num">{{ money($day['momo']) }}</td>
                        <td class="num">{{ money($day['card']) }}</td>
                        <td class="num">{{ money($day['expenses']) }}</td>
                        <td class="num">{{ money($day['profit']) }}</td>
                    </tr>
                    <tr class="week-sales" x-show="open === '{{ $day['name'] }}'" x-cloak>
                        <td colspan="8">
                            @if ($day['sales']->isEmpty())
                                <p class="week-empty">No sales this day.</p>
                            @else
                                <p class="week-sales-label">{{ $day['weekday'] }} sales</p>
                                <table class="week-sales-table">
                                    <thead>
                                        <tr>
                                            <th>Receipt</th>
                                            <th>Time</th>
                                            <th>Customer</th>
                                            <th>Items</th>
                                            <th>Pay</th>
                                            <th class="num">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($day['sales'] as $sale)
                                            <tr>
                                                <td class="week-receipt"><a href="{{ $sale['url'] }}">{{ $sale['receipt'] }}</a></td>
                                                <td>{{ $sale['when'] }}</td>
                                                <td>{{ $sale['customer'] }}</td>
                                                <td class="week-item">{{ $sale['items'] }}</td>
                                                <td>{{ strtoupper($sale['method']) }}</td>
                                                <td class="num">{{ money($sale['total']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </td>
                    </tr>
                @endforeach
                <tr class="week-total">
                    <td>Week total</td>
                    <td class="num">{{ $summary['count'] }}</td>
                    <td class="num">{{ money($summary['total']) }}</td>
                    <td class="num">{{ money($summary['cash']) }}</td>
                    <td class="num">{{ money($summary['momo']) }}</td>
                    <td class="num">{{ money($summary['card']) }}</td>
                    <td class="num">{{ money($summary['expenses']) }}</td>
                    <td class="num">{{ money($summary['profit']) }}</td>
                </tr>
            </tbody>
        </table>
    </x-card>
@endsection
