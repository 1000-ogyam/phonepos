@extends('layouts.app')
@section('title', 'Suppliers')
@section('content')
    <x-page-header title="Suppliers" subtitle="What the shop has bought, returned, and still owes.">
        @if (auth()->user()->hasPermission('suppliers.manage'))
            <x-dialog title="Add supplier" name="supplier-create" :show="old('_modal') === 'supplier-create'">
                <x-slot:trigger>
                    <button type="button" class="btn-primary" @click="open = true">Add supplier</button>
                </x-slot:trigger>
                @include('suppliers.partials.fields', [
                    'supplier' => new \App\Models\Supplier(['is_active' => true]),
                    'modal' => 'supplier-create',
                    'inDialog' => true,
                ])
            </x-dialog>
        @endif
    </x-page-header>
    <form method="GET" data-live class="mb-4"><input name="q" value="{{ $search }}" placeholder="Name, phone, or email" class="w-full max-w-md rounded-lg border-slate-300 text-sm"></form>
    <x-card class="overflow-x-auto p-0">
        <table class="shop-table">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th>Supplier</th>
                <th>Date</th>
                <th class="num">Purchased</th>
                <th class="num">Returned</th>
                <th class="num">Paid</th>
                <th class="num">Balance</th>
                <th class="actions">Actions</th>
            </tr></thead>
            <tbody>
                @forelse ($suppliers as $supplier)
                    <tr class="border-t">
                        <td>
                            <a class="font-medium text-navy-800" href="{{ route('suppliers.show', $supplier) }}">{{ $supplier->name }}</a>
                            <p class="text-xs text-slate-500">
                                {{ $supplier->phone ?: 'No phone' }}
                                @if (! $supplier->is_active)
                                    · Inactive
                                @endif
                            </p>
                        </td>
                        <td class="px-4 py-3">{{ $supplier->added_on?->format('d M Y') ?: '—' }}</td>
                        <td class="num">{{ money($supplier->purchasedTotal()) }}</td>
                        <td class="num">{{ money($supplier->returnedTotal()) }}</td>
                        <td class="num">{{ money($supplier->paidTotal()) }}</td>
                        <td class="num">
                            @if ($supplier->balance() > 0.009)
                                <span class="text-rose-700">{{ money($supplier->balance()) }}</span>
                            @elseif ($supplier->balance() < -0.009)
                                <span class="text-emerald-700">{{ money(abs($supplier->balance())) }} credit</span>
                            @else
                                <x-badge tone="green">Paid up</x-badge>
                            @endif
                        </td>
                        <td class="actions">
                            <a class="text-navy-800" href="{{ route('suppliers.show', $supplier) }}">Open</a>
                            @if (auth()->user()->hasPermission('suppliers.manage'))
                                <button type="button" class="text-navy-800" @click="$dispatch('dialog-open', 'supplier-{{ $supplier->id }}')">Edit</button>
                                <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" class="inline" data-confirm="Delete {{ $supplier->name }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-rose-700">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No suppliers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $suppliers->links() }}</div>
    @if (auth()->user()->hasPermission('suppliers.manage'))
        @foreach ($suppliers as $supplier)
            <x-dialog title="Edit {{ $supplier->name }}" name="supplier-{{ $supplier->id }}" :show="old('_modal') === 'supplier-'.$supplier->id">
                @include('suppliers.partials.fields', [
                    'modal' => 'supplier-'.$supplier->id,
                    'inDialog' => true,
                ])
            </x-dialog>
        @endforeach
    @endif
@endsection
