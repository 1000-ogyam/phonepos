@extends('layouts.app')
@section('title', 'Weekly report')
@section('content')
    <x-page-header title="Week of {{ $start->format('d M') }}" subtitle="{{ $day ? $rangeStart->format('l, d M Y') : $start->format('d M Y').' – '.$end->format('d M Y') }}">
        <a class="btn-secondary" href="{{ route('weekly.index', array_filter(['week' => $start->copy()->subWeek()->toDateString(), 'day' => $day, 'q' => $search])) }}">Previous</a>
        <a class="btn-secondary" href="{{ route('weekly.index', array_filter(['week' => $start->copy()->addWeek()->toDateString(), 'day' => $day, 'q' => $search])) }}">Next</a>
        <button type="button" class="btn-secondary" onclick="window.print()">Print</button>
        <a class="btn-primary" href="{{ route('weekly.pdf', array_filter(['week' => $start->toDateString(), 'day' => $day, 'q' => $search])) }}">PDF</a>
    </x-page-header>
    <form method="GET" data-live class="mb-4 flex flex-wrap gap-2">
        <input type="hidden" name="week" value="{{ $start->toDateString() }}">
        <input name="q" value="{{ $search }}" placeholder="Search products or staff" class="rounded-lg border-slate-300 text-sm">
        <select name="day" class="rounded-lg border-slate-300 text-sm">
            <option value="">Whole week</option>
            @foreach (['monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 'thursday' => 'Thursday', 'friday' => 'Friday', 'saturday' => 'Saturday', 'sunday' => 'Sunday'] as $value => $label)
                <option value="{{ $value }}" @selected($day === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </form>
    <div class="grid gap-4 sm:grid-cols-4">
        <x-card><p class="text-sm text-slate-500">Sales</p><p class="text-xl font-semibold">{{ money($summary['revenue']) }}</p></x-card>
        <x-card><p class="text-sm text-slate-500">Gross profit</p><p class="text-xl font-semibold">{{ money($summary['gross_profit']) }}</p></x-card>
        <x-card><p class="text-sm text-slate-500">Expenses</p><p class="text-xl font-semibold">{{ money($summary['expenses']) }}</p></x-card>
        <x-card><p class="text-sm text-slate-500">Net</p><p class="text-xl font-semibold">{{ money($summary['net_profit']) }}</p></x-card>
    </div>
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <x-card>
            <h2 class="text-sm font-medium">Top products</h2>
            <ul class="mt-3 text-sm">
                @forelse ($products as $product)
                    <li class="flex justify-between py-1"><span>{{ $product['name'] }}</span><span>{{ $product['qty'] }} · {{ money($product['revenue']) }}</span></li>
                @empty
                    <li class="text-slate-500">No sales this week.</li>
                @endforelse
            </ul>
        </x-card>
        <x-card>
            <h2 class="text-sm font-medium">Top staff</h2>
            <ul class="mt-3 text-sm">
                @forelse ($staff as $person)
                    <li class="flex justify-between py-1"><span>{{ $person['name'] }}</span><span>{{ $person['sales'] }} sales · {{ money($person['revenue']) }}</span></li>
                @empty
                    <li class="text-slate-500">No sales this week.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
@endsection
