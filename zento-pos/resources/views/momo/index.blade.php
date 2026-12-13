@extends('layouts.app')
@section('title', 'Momo sales')
@section('content')
    <x-page-header title="Momo sales" subtitle="Service transactions. Commission today {{ money($fees) }} on volume {{ money($volume) }}.">
        <x-dialog title="Record momo sale" name="momo-create" :show="old('_modal') === 'momo-create'" size="max-w-2xl">
            <x-slot:trigger>
                <button type="button" class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm font-medium text-white" @click="open = true">Record sale</button>
            </x-slot:trigger>
            @if ($needsBranch)
                <p class="text-sm text-slate-600">Select a branch first.</p>
            @else
            <form method="POST" action="{{ route('momo.store') }}" class="grid gap-3 sm:grid-cols-2">
                @csrf
                <input type="hidden" name="_modal" value="momo-create">
                <x-form-errors />
                <select name="type" class="rounded-lg border-slate-300 text-sm"><option value="deposit">Deposit</option><option value="withdrawal">Withdrawal</option><option value="transfer">Transfer</option></select>
                <select name="network" class="rounded-lg border-slate-300 text-sm"><option value="mtn">MTN</option><option value="telecel">Telecel</option><option value="at">AT</option></select>
                <input name="customer_phone" required placeholder="Customer phone" class="rounded-lg border-slate-300 text-sm">
                <input name="amount" type="number" min="0.01" step="0.01" required placeholder="Amount" class="rounded-lg border-slate-300 text-sm">
                <input name="fee" type="number" min="0" step="0.01" required placeholder="Fee earned" class="rounded-lg border-slate-300 text-sm">
                <input name="reference" placeholder="Reference" class="rounded-lg border-slate-300 text-sm">
                <input type="datetime-local" name="transacted_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="rounded-lg border-slate-300 text-sm">
                <div class="flex justify-end gap-2 sm:col-span-2">
                    <button type="button" class="rounded-lg px-4 py-2 text-sm text-slate-600 ring-1 ring-slate-300" @click="open = false">Cancel</button>
                    <button class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm text-white">Record</button>
                </div>
            </form>
            @endif
        </x-dialog>
    </x-page-header>
    <form method="GET" data-live class="mb-4 flex gap-2">
        <input type="date" name="date" value="{{ $date }}" class="rounded-lg border-slate-300 text-sm">
        <select name="network" class="rounded-lg border-slate-300 text-sm">
            <option value="">All networks</option>
            <option value="mtn" @selected($network === 'mtn')>MTN</option>
            <option value="telecel" @selected($network === 'telecel')>Telecel</option>
            <option value="at" @selected($network === 'at')>AT</option>
        </select>
        <button class="rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-300">Filter</button>
    </form>
    <x-card class="overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-4 py-3">When</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Network</th><th class="px-4 py-3">Phone</th><th class="px-4 py-3">Amount</th><th class="px-4 py-3">Fee</th>
            </tr></thead>
            <tbody>
                @forelse ($transactions as $transaction)
                    <tr class="border-t">
                        <td class="px-4 py-3">{{ local_dt($transaction->transacted_at) }}</td>
                        <td class="px-4 py-3">{{ ucfirst($transaction->type) }}</td>
                        <td class="px-4 py-3">{{ strtoupper($transaction->network) }}</td>
                        <td class="px-4 py-3">{{ $transaction->customer_phone }}</td>
                        <td class="px-4 py-3">{{ money($transaction->amount) }}</td>
                        <td class="px-4 py-3">{{ money($transaction->fee) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No momo sales for this day.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $transactions->links() }}</div>
@endsection
