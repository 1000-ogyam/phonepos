@extends('layouts.app')
@section('title', 'Transfers')
@section('content')
    <x-page-header title="Transfers" subtitle="Pending does not move stock. In transit leaves the source. Received arrives at the destination.">
        <x-dialog title="New transfer" name="transfer-create" :show="old('_modal') === 'transfer-create'" size="max-w-3xl">
            <x-slot:trigger>
                <button type="button" class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm font-medium text-white" @click="open = true">New transfer</button>
            </x-slot:trigger>
            @include('transfers.partials.fields', ['inDialog' => true])
        </x-dialog>
    </x-page-header>
    <x-card class="overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-4 py-3">Reference</th><th class="px-4 py-3">Route</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody>
                @forelse ($transfers as $transfer)
                    <tr class="border-t">
                        <td class="px-4 py-3 font-medium">{{ $transfer->reference }}</td>
                        <td class="px-4 py-3">{{ $transfer->fromBranch?->name }} → {{ $transfer->toBranch?->name }}</td>
                        <td class="px-4 py-3"><x-badge :tone="status_tone($transfer->status)">{{ status_label($transfer->status) }}</x-badge></td>
                        <td class="px-4 py-3 text-right"><a class="text-sky-700" href="{{ route('transfers.show', $transfer) }}">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">No transfers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $transfers->links() }}</div>
@endsection
