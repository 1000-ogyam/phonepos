@extends('layouts.app')
@section('title', 'Momo & Cash')
@section('content')
    <x-page-header title="Momo & Cash" subtitle="Daily float for the drawer and the mobile-money wallet. POS takings are included in the expected closing." />
    <form method="GET" data-live class="mb-4">
        <input type="date" name="date" value="{{ $date }}" class="rounded-lg border-slate-300 text-sm" onchange="this.form.submit()">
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
                    <form method="POST" action="{{ route('cash.store') }}" class="mt-4 grid gap-2">
                        @csrf
                        <input type="hidden" name="channel" value="{{ $channel }}">
                        <input type="hidden" name="entry_date" value="{{ $date }}">
                        <select name="type" class="rounded-lg border-slate-300 text-sm">
                            <option value="opening">Opening balance</option>
                            <option value="deposit">Deposit</option>
                            <option value="withdrawal">Withdrawal</option>
                            <option value="closing">Closing balance</option>
                        </select>
                        <input name="amount" type="number" min="0" step="0.01" required placeholder="Amount" class="rounded-lg border-slate-300 text-sm">
                        <input name="note" placeholder="Note" class="rounded-lg border-slate-300 text-sm">
                        <button class="rounded-lg bg-[#0B1F33] px-3 py-2 text-sm text-white">Save entry</button>
                    </form>
                </x-card>
            @endforeach
        </div>
    @endif
@endsection
