@extends('layouts.app')
@section('title', 'Profit summary')
@section('content')
    <x-page-header title="Profit summary" subtitle="Net profit is gross profit minus expenses." />
    <form method="GET" data-live class="mb-4 flex flex-wrap gap-2">
        <input type="date" name="from" value="{{ $from->toDateString() }}" class="rounded-lg border-slate-300 text-sm">
        <input type="date" name="to" value="{{ $to->toDateString() }}" class="rounded-lg border-slate-300 text-sm">
        <select name="group" class="rounded-lg border-slate-300 text-sm">
            @foreach (['day' => 'Day', 'week' => 'Week', 'month' => 'Month'] as $key => $label)
                <option value="{{ $key }}" @selected($group === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-300">Update</button>
    </form>
    <div class="grid gap-4 sm:grid-cols-3">
        <x-card><p class="text-sm text-slate-500">Gross profit</p><p class="text-xl font-semibold">{{ money($summary['gross_profit']) }}</p></x-card>
        <x-card><p class="text-sm text-slate-500">Expenses</p><p class="text-xl font-semibold">{{ money($summary['expenses']) }}</p></x-card>
        <x-card><p class="text-sm text-slate-500">Net profit</p><p class="text-xl font-semibold">{{ money($summary['net_profit']) }}</p></x-card>
    </div>
    <x-card class="mt-4"><canvas id="profitChart" class="max-h-72"></canvas></x-card>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (!window.Chart) return;
    new window.Chart(document.getElementById('profitChart'), {
        type: 'bar',
        data: {
            labels: @json($rows->pluck('label')),
            datasets: [
                { label: 'Gross', data: @json($rows->pluck('gross_profit')), backgroundColor: '#0B1F33' },
                { label: 'Expenses', data: @json($rows->pluck('expenses')), backgroundColor: '#E8A317' },
                { label: 'Net', data: @json($rows->pluck('net_profit')), backgroundColor: '#0F766E' },
            ],
        },
        options: { scales: { y: { beginAtZero: true } } },
    });
});
</script>
@endpush
