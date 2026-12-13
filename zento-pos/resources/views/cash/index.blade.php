@extends('layouts.app')
@section('title', 'Momo & Cash')
@section('content')
    <x-page-header title="Momo & Cash" subtitle="Float for the drawer and the mobile-money wallet. POS takings are included in the expected closing. {{ $period === 'day' ? $from->format('d M Y') : $from->format('d M Y').' – '.$to->format('d M Y') }}." />
    <form method="GET" data-live class="mb-4 flex flex-wrap gap-2">
        <input name="q" value="{{ $search }}" placeholder="Search notes, type, or amount" class="rounded-lg border-slate-300 text-sm">
        <select name="period" class="rounded-lg border-slate-300 text-sm">
            @foreach (['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly', 'year' => 'Yearly', 'all' => 'All time'] as $value => $label)
                <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="date" name="date" value="{{ $date }}" class="rounded-lg border-slate-300 text-sm">
    </form>
    @if ($needsBranch)
        <x-card><p class="text-sm">Select a branch to manage that shop's float.</p></x-card>
    @else
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach (['cash' => $cash, 'momo' => $momo] as $channel => $summary)
                <x-card>
                    <h2 class="text-lg font-semibold capitalize">{{ $channel }} float</h2>
                    <dl class="mt-3 grid grid-cols-2 gap-2 text-sm">
                        <div>Opening</div><div>{{ money($summary['opening']) }}</div>
                        <div>Deposits</div><div>{{ money($summary['deposits']) }}</div>
                        <div>Withdrawals</div><div>{{ money($summary['withdrawals']) }}</div>
                        <div>POS in</div><div>{{ money($summary['pos_in']) }}</div>
                        <div>Expected close</div><div>{{ money($summary['expected']) }}</div>
                        <div>Recorded close</div><div>{{ $summary['actual'] === null ? '—' : money($summary['actual']) }}</div>
                        <div>Variance</div><div>{{ $summary['variance'] === null ? '—' : money($summary['variance']) }}</div>
                    </dl>
                    <ul class="mt-3 max-h-36 space-y-1.5 overflow-y-auto text-xs text-slate-600">
                        @forelse ($summary['entries']->take(20) as $entry)
                            <li>{{ \Illuminate\Support\Carbon::parse($entry->entry_date)->format('d M') }} · {{ ucfirst($entry->type) }} · {{ money($entry->amount) }}@if ($entry->note) · {{ $entry->note }}@endif</li>
                        @empty
                            <li>No matching entries in this period.</li>
                        @endforelse
                    </ul>
                    <form method="POST" action="{{ route('cash.store') }}" class="mt-4 grid gap-2">
                        @csrf
                        <input type="hidden" name="channel" value="{{ $channel }}">
                        <input type="hidden" name="period" value="{{ $period }}">
                        <input type="hidden" name="q" value="{{ $search }}">
                        <input type="hidden" name="entry_date" value="{{ $date }}">
                        <select name="type" class="rounded-lg border-slate-300 text-sm">
                            <option value="opening">Opening balance</option>
                            <option value="deposit">Deposit</option>
                            <option value="withdrawal">Withdrawal</option>
                            <option value="closing">Closing balance</option>
                        </select>
                        <input name="amount" type="number" min="0" step="0.01" required placeholder="Amount" class="rounded-lg border-slate-300 text-sm">
                        <input name="note" placeholder="Note" class="rounded-lg border-slate-300 text-sm">
                        <button class="btn-primary">Save entry</button>
                    </form>
                </x-card>
            @endforeach
        </div>
    @endif
@endsection
