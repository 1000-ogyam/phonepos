@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $firstName = explode(' ', trim(auth()->user()->name))[0] ?? auth()->user()->name;
    @endphp
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $greeting }}, {{ $firstName }}</h1>
            <p class="mt-0.5 text-sm text-slate-500">{{ $branchName }} · {{ now()->format('l, d M Y') }}</p>
        </div>
        @if (auth()->user()->hasPermission('pos.access'))
            <a href="{{ route('pos.index') }}" class="inline-flex h-10 items-center justify-center rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700">Open POS</a>
        @endif
    </div>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl bg-emerald-600 p-4 text-white">
            <p class="text-sm text-emerald-100">Today's sales</p>
            <p class="mt-2 text-2xl font-bold tracking-tight">{{ money($today['revenue']) }}</p>
            <p class="mt-1 text-xs text-emerald-100">{{ $today['sales_count'] }} {{ $today['sales_count'] === 1 ? 'receipt' : 'receipts' }} · Yesterday {{ money($yesterdayRevenue) }}</p>
        </div>
        <x-card>
            <p class="text-sm text-slate-500">Gross profit</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ money($today['gross_profit']) }}</p>
            <p class="mt-1 text-xs text-slate-400">Before expenses</p>
        </x-card>
        <x-card>
            <p class="text-sm text-slate-500">Net</p>
            <p class="mt-2 text-2xl font-bold tracking-tight {{ $today['net_profit'] < 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ money($today['net_profit']) }}</p>
            <p class="mt-1 text-xs text-slate-400">After today's expenses</p>
        </x-card>
        <x-card>
            <p class="text-sm text-slate-500">Expenses</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ money($today['expenses']) }}</p>
            <p class="mt-1 text-xs text-slate-400">Recorded today</p>
        </x-card>
    </div>

    <div class="mt-3 flex flex-wrap gap-2">
        @if (auth()->user()->hasPermission('inventory.view'))
            <a href="{{ route('inventory.index', ['filter' => 'low']) }}" class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-sm ring-1 {{ $lowStock > 0 ? 'text-amber-800 ring-amber-200' : 'text-slate-600 ring-slate-200' }}">
                <span class="h-1.5 w-1.5 rounded-full {{ $lowStock > 0 ? 'bg-amber-500' : 'bg-emerald-500' }}"></span>
                Low stock · {{ $lowStock }}
            </a>
        @else
            <span class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-sm text-slate-600 ring-1 ring-slate-200">Low stock · {{ $lowStock }}</span>
        @endif
        @if (auth()->user()->hasPermission('dealers.view'))
            <a href="{{ route('dealers.index') }}" class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-sm text-slate-600 ring-1 ring-slate-200 hover:text-emerald-700">
                Dealer balances · {{ money($dealerBalance) }}
            </a>
        @else
            <span class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-sm text-slate-600 ring-1 ring-slate-200">Dealer balances · {{ money($dealerBalance) }}</span>
        @endif
        @if (auth()->user()->hasPermission('reports.view'))
            <a href="{{ route('reports.index') }}" class="inline-flex items-center rounded-full bg-white px-3 py-1.5 text-sm text-slate-600 ring-1 ring-slate-200 hover:text-emerald-700">Reports</a>
        @endif
    </div>

    <div class="mt-3 grid items-start gap-3 lg:grid-cols-5">
        <x-card class="lg:col-span-3">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="text-sm font-semibold text-slate-800">Last 7 days</h2>
                <p class="text-sm text-slate-500">{{ money($weekTotal) }}</p>
            </div>
            <div class="mt-3 h-56">
                <canvas id="salesChart"></canvas>
            </div>
        </x-card>
        <x-card class="lg:col-span-2">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-slate-800">Recent activity</h2>
                @if (auth()->user()->hasPermission('activity.view'))
                    <a href="{{ route('activity.index') }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">View all</a>
                @endif
            </div>
            <ul class="mt-2 divide-y divide-slate-100">
                @forelse ($activity as $log)
                    <li class="py-2.5">
                        <p class="text-sm text-slate-800">{{ $log->description }}</p>
                        <p class="text-xs text-slate-400">{{ $log->user?->name ?? 'System' }} · {{ local_dt($log->created_at) }}</p>
                    </li>
                @empty
                    <li class="py-6 text-sm text-slate-500">No activity yet.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
@endsection
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const canvas = document.getElementById('salesChart');
        if (!canvas || !window.Chart) return;
        new window.Chart(canvas, {
            type: 'bar',
            data: {
                labels: @json($series['labels']),
                datasets: [{
                    label: 'Sales',
                    data: @json($series['values']),
                    backgroundColor: '#059669',
                    borderRadius: 8,
                    maxBarThickness: 28,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#64748b' } },
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { color: '#94a3b8' } },
                },
            },
        });
    });
</script>
@endpush
