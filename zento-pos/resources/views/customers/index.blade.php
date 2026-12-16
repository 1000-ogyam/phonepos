@extends('layouts.app')
@section('title', 'Customers')
@section('content')
    @php $canManageCustomers = auth()->user()->hasPermission('customers.manage'); @endphp
    <x-page-header title="Customers" subtitle="Each row is something a customer bought. Straight is paid in full. Installment still has a balance.">
        @include('exchange.actions', ['type' => 'customers', 'label' => 'customers'])
        @if ($canManageCustomers)
        <x-dialog title="Add customer" name="customer-create" :show="old('_modal') === 'customer-create'">
            <x-slot:trigger>
                <button type="button" class="btn-primary" @click="open = true">Add customer</button>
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
        @endif
    </x-page-header>
    <form method="GET" data-live class="mb-4"><input name="q" value="{{ $search }}" placeholder="Name, phone, email, receipt, or IMEI" class="w-full max-w-md rounded-lg border-slate-300 text-sm"></form>
    <x-card class="overflow-x-auto p-0">
        <table class="shop-table" style="min-width:72rem">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th>Phone</th>
                <th>IMEI</th>
                <th>Description</th>
                <th class="num">Amount</th>
                <th>Customer Name</th>
                <th>Customer Number</th>
                <th class="num">Total Spent</th>
                <th class="num">Balance Owed</th>
                @if ($canManageCustomers)
                    <th class="actions">Actions</th>
                @endif
            </tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    @php $customer = $row['customer']; @endphp
                    <tr class="border-t">
                        <td>{{ $row['phone'] ?: '—' }}</td>
                        <td class="sku">{{ $row['imei'] ?: '—' }}</td>
                        <td>
                            @if ($row['description'] === 'Installment')
                                <x-badge tone="amber">Installment</x-badge>
                            @elseif ($row['description'] === 'Dealer')
                                <x-badge tone="blue">Dealer</x-badge>
                            @elseif ($row['description'] === 'Straight')
                                <x-badge>Straight</x-badge>
                            @else
                                —
                            @endif
                        </td>
                        <td class="num">{{ $row['amount'] === null ? '—' : money($row['amount']) }}</td>
                        <td><a class="font-medium text-navy-800" href="{{ route('customers.show', $customer) }}">{{ $customer->name }}</a></td>
                        <td>{{ $customer->phone ?: '—' }}</td>
                        <td class="num">{{ money($row['spent']) }}</td>
                        <td class="num">
                            @if ($row['balance'] > 0.009)
                                <span class="text-rose-700">{{ money($row['balance']) }}</span>
                            @else
                                <x-badge tone="green">Paid up</x-badge>
                            @endif
                        </td>
                        @if ($canManageCustomers)
                            <td class="actions">
                                <button type="button" class="text-navy-800" @click="$dispatch('dialog-open', 'customer-{{ $customer->id }}')">Edit</button>
                                <form method="POST" action="{{ route('customers.destroy', $customer) }}" class="inline" data-confirm="Delete {{ $customer->name }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-rose-700">Delete</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canManageCustomers ? 9 : 8 }}" class="px-4 py-8 text-center text-slate-500">No customers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $customers->links() }}</div>
    @if ($canManageCustomers)
    @foreach ($customers as $customer)
        <x-dialog title="Edit {{ $customer->name }}" name="customer-{{ $customer->id }}" :show="old('_modal') === 'customer-'.$customer->id">
            @include('customers.partials.fields', [
                'modal' => 'customer-'.$customer->id,
                'inDialog' => true,
            ])
        </x-dialog>
    @endforeach
    @endif
@endsection
