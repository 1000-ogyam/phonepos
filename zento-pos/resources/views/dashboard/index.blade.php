@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $firstName = explode(' ', trim(auth()->user()->name))[0] ?? auth()->user()->name;
        $receipts = $today['sales_count'] === 1 ? '1 receipt' : $today['sales_count'].' receipts';
        $change = $yesterdayRevenue > 0
            ? (int) round((($today['revenue'] - $yesterdayRevenue) / $yesterdayRevenue) * 100)
            : null;
    @endphp
    <div class="dash">
        <header class="dash-head">
            <div>
                <p class="dash-kicker">{{ $greeting }}</p>
                <h1 class="dash-title">{{ $firstName }}</h1>
                <p class="dash-meta">{{ $branchName }} · {{ now()->format('l, d M Y') }}</p>
            </div>
            @if (auth()->user()->hasPermission('pos.access'))
                <a href="{{ route('pos.index') }}" class="dash-action">Open POS</a>
            @endif
        </header>

        <section class="dash-stats" aria-label="Today">
            <article class="dash-stat dash-stat--sales">
                <p class="dash-label">Today's sales</p>
                <p class="dash-value">{{ money($today['revenue']) }}</p>
                <p class="dash-note">
                    {{ $receipts }}
                    @if ($change !== null)
                        · {{ $change > 0 ? '+' : '' }}{{ $change }}% vs yesterday
                    @else
                        · Yesterday {{ money($yesterdayRevenue) }}
                    @endif
                </p>
            </article>
            <article class="dash-stat dash-stat--gross">
                <p class="dash-label">Gross profit</p>
                <p class="dash-value">{{ money($today['gross_profit']) }}</p>
                <p class="dash-note">Sales minus the cost of what was sold</p>
            </article>
            <article class="dash-stat dash-stat--net">
                <p class="dash-label">Net profit</p>
                <p class="dash-value {{ $today['net_profit'] < 0 ? 'is-down' : '' }}">{{ money($today['net_profit']) }}</p>
                <p class="dash-note">Gross profit after today's expenses</p>
            </article>
            <article class="dash-stat dash-stat--expense">
                <p class="dash-label">Expenses</p>
                <p class="dash-value">{{ money($today['expenses']) }}</p>
                <p class="dash-note">Recorded for today</p>
            </article>
        </section>

        <section class="dash-follow" aria-label="Follow up">
            @if (auth()->user()->hasPermission('inventory.view'))
                <a href="{{ route('inventory.index') }}" class="dash-link">
                    <div class="dash-link-top">
                        <p class="dash-label">Products</p>
                        <strong>{{ $productCount }}</strong>
                    </div>
                    <p>Active products in the catalog.</p>
                </a>
                <a href="{{ route('inventory.index', ['filter' => 'out']) }}" class="dash-link {{ $outOfStock > 0 ? 'is-warn' : '' }}">
                    <div class="dash-link-top">
                        <p class="dash-label">Out of stock</p>
                        <strong>{{ $outOfStock }}</strong>
                    </div>
                    <p>{{ $outOfStock > 0 ? 'Products with nothing left on hand.' : 'Nothing is out of stock.' }}</p>
                </a>
                <a href="{{ route('inventory.index', ['filter' => 'low']) }}" class="dash-link {{ $lowStock > 0 ? 'is-warn' : '' }}">
                    <div class="dash-link-top">
                        <p class="dash-label">Needs restock</p>
                        <strong>{{ $lowStock }}</strong>
                    </div>
                    <p>{{ $lowStock > 0 ? 'Products at or below their reorder level.' : 'Every product is above its reorder level.' }}</p>
                </a>
            @endif
            @if (auth()->user()->hasPermission('sms.manage'))
                <a href="{{ route('sms.index') }}" class="dash-link {{ ($smsCredits ?? 0) <= 20 ? 'is-warn' : '' }}">
                    <div class="dash-link-top">
                        <p class="dash-label">SMS left</p>
                        <strong>{{ number_format((int) $smsCredits) }}</strong>
                    </div>
                    <p>{{ ($smsCredits ?? 0) < 1 ? 'Buy more so sale texts keep going.' : (($smsCredits ?? 0) <= 20 ? 'SMS is getting finished. Buy more soon.' : money($smsValue).' remaining at the current SMS price.') }}</p>
                </a>
            @endif
            @if (auth()->user()->hasPermission('dealers.view'))
                <a href="{{ route('dealers.index') }}" class="dash-link {{ $dealerBalance > 0 ? 'is-warn' : '' }}">
                    <div class="dash-link-top">
                        <p class="dash-label">Dealer balances</p>
                        <strong>{{ money($dealerBalance) }}</strong>
                    </div>
                    <p>{{ $dealerBalance > 0 ? 'Still out with dealers and not yet paid.' : 'Dealers are paid up.' }}</p>
                </a>
            @endif
        </section>

        <section class="dash-split">
            <article class="dash-panel">
                <div class="dash-panel-head">
                    <div>
                        <h2>Sales this week</h2>
                        <p class="dash-note">The last 7 days, including today.</p>
                    </div>
                    <p class="dash-week">{{ money($weekTotal) }}</p>
                </div>
                <div class="dash-chart">
                    <canvas id="salesChart"></canvas>
                </div>
            </article>
            <article class="dash-panel">
                <div class="dash-panel-head">
                    <h2>Recent activity</h2>
                    @if (auth()->user()->hasPermission('activity.view'))
                        <a href="{{ route('activity.index') }}" class="dash-more">View all</a>
                    @endif
                </div>
                <ul class="dash-activity">
                    @forelse ($activity as $log)
                        <li>
                            <p>{{ $log->description }}</p>
                            <small>{{ $log->user?->name ?? 'System' }}@if ($log->user?->role) · {{ $log->user->role->name }}@endif · {{ local_dt($log->created_at) }}</small>
                        </li>
                    @empty
                        <li><p>No activity yet.</p></li>
                    @endforelse
                </ul>
                @if ($activity->hasPages())
                    <div class="dash-pages">{{ $activity->onEachSide(1)->links() }}</div>
                @endif
            </article>
        </section>
    </div>
@endsection
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const canvas = document.getElementById('salesChart');
        if (!canvas || !window.Chart) return;
        const context = canvas.getContext('2d');
        const gradient = context.createLinearGradient(0, 0, 0, 220);
        gradient.addColorStop(0, '#5d86b8');
        gradient.addColorStop(1, '#16345c');
        new window.Chart(canvas, {
            type: 'bar',
            data: {
                labels: @json($series['labels']),
                datasets: [{
                    label: 'Sales',
                    data: @json($series['values']),
                    backgroundColor: gradient,
                    borderRadius: 8,
                    maxBarThickness: 36,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { displayColors: false } },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { color: '#64748b', font: { size: 12 } } },
                    y: { beginAtZero: true, border: { display: false }, grid: { color: '#f1f5f9' }, ticks: { color: '#94a3b8', font: { size: 12 } } },
                },
            },
        });
    });
</script>
@endpush
