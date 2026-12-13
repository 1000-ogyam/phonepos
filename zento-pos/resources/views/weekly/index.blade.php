@extends('layouts.app')
@section('title', 'Weekly report')
@section('content')
    <x-page-header title="Week of {{ $start->format('d M') }}" subtitle="{{ $start->format('d M Y') }} – {{ $end->format('d M Y') }}">
        <a class="rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-300" href="{{ route('weekly.index', ['week' => $start->copy()->subWeek()->toDateString()]) }}">Previous</a>
        <a class="rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-300" href="{{ route('weekly.index', ['week' => $start->copy()->addWeek()->toDateString()]) }}">Next</a>
        <button type="button" class="rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-300" onclick="window.print()">Print</button>
        <a class="rounded-lg bg-[#0B1F33] px-3 py-2 text-sm text-white" href="{{ route('weekly.pdf', ['week' => $start->toDateString()]) }}">PDF</a>
    </x-page-header>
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
