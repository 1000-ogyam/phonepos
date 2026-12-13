@extends('layouts.app')
@section('title', 'Customers')
@section('content')
    <x-page-header title="Customers" subtitle="Balances come from sales minus payments.">
        <x-dialog title="Add customer" name="customer-create" :show="old('_modal') === 'customer-create'">
            <x-slot:trigger>
                <button type="button" class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm font-medium text-white" @click="open = true">Add customer</button>
            </x-slot:trigger>
            @if ($needsBranch)
                <p class="text-sm text-slate-600">Select a branch in the top bar first. Customers are stored against that shop.</p>
            @else
                @include('customers.partials.fields', [
                    'customer' => new \App\Models\Customer,
                    'modal' => 'customer-create',
                    'inDialog' => true,
                ])
            @endif
        </x-dialog>
    </x-page-header>
    <form method="GET" data-live class="mb-4"><input name="q" value="{{ $search }}" placeholder="Name, phone, email" class="w-full max-w-md rounded-lg border-slate-300 text-sm"></form>
    <x-card class="overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-4 py-3">Name</th><th class="px-4 py-3">Phone</th><th class="px-4 py-3">Branch</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr class="border-t">
                        <td class="px-4 py-3 font-medium">{{ $customer->name }}</td>
                        <td class="px-4 py-3">{{ $customer->phone }}</td>
                        <td class="px-4 py-3">{{ $customer->branch?->name }}</td>
                        <td class="px-4 py-3 text-right space-x-3">
                            <button type="button" class="text-sky-700" @click="$dispatch('dialog-open', 'customer-{{ $customer->id }}')">Edit</button>
                            <a class="text-sky-700" href="{{ route('customers.show', $customer) }}">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">No customers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $customers->links() }}</div>
    @foreach ($customers as $customer)
        <x-dialog title="Edit {{ $customer->name }}" name="customer-{{ $customer->id }}" :show="old('_modal') === 'customer-'.$customer->id">
            @include('customers.partials.fields', [
                'modal' => 'customer-'.$customer->id,
                'inDialog' => true,
            ])
        </x-dialog>
    @endforeach
@endsection
