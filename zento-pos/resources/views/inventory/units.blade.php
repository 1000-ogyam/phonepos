@extends('layouts.app')
@section('title', 'IMEI units')
@section('content')
    <x-page-header title="IMEI units" subtitle="Every handset keeps its own status." />
    <form method="GET" data-live class="mb-4 flex flex-wrap gap-2">
        <input name="q" value="{{ $search }}" placeholder="IMEI" class="rounded-lg border-slate-300 text-sm">
        <select name="status" class="rounded-lg border-slate-300 text-sm">
            <option value="">Any status</option>
            @foreach (\App\Models\ProductUnit::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-300">Search</button>
    </form>
    <x-card class="overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-4 py-3">IMEI</th><th class="px-4 py-3">Phone</th><th class="px-4 py-3">Branch</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody>
                @forelse ($units as $unit)
                    <tr class="border-t">
                        <td class="px-4 py-3 font-medium">{{ $unit->imei }}</td>
                        <td class="px-4 py-3">{{ $unit->product?->name }}</td>
                        <td class="px-4 py-3">{{ $unit->branch?->name }}</td>
                        <td class="px-4 py-3"><x-badge :tone="status_tone($unit->status)">{{ status_label($unit->status) }}</x-badge></td>
                        <td class="px-4 py-3 text-right">
                            @if (auth()->user()->hasPermission('inventory.manage') && $unit->status === 'sold')
                                <form method="POST" action="{{ route('inventory.units.returned', $unit) }}" data-confirm="Mark this phone as returned?">@csrf<button class="text-sm text-sky-700">Mark returned</button></form>
                            @endif
                            @if (auth()->user()->hasPermission('inventory.manage') && $unit->status === 'returned')
                                <form method="POST" action="{{ route('inventory.units.restock', $unit) }}">@csrf<button class="text-sm text-sky-700">Put back in stock</button></form>
                            @endif
                            <a class="text-sm text-slate-600" href="{{ route('imei.index', ['q' => $unit->imei]) }}">History</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No handsets match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $units->links() }}</div>
@endsection
