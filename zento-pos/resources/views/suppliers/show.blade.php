@extends('layouts.app')
@section('title', $supplier->name)
@section('content')
    @php $canManage = auth()->user()->hasPermission('suppliers.manage'); @endphp
    <x-page-header :title="$supplier->name" :subtitle="trim(($supplier->phone ?: 'No phone').($supplier->address ? ' · '.$supplier->address : ''))">
        @if (! $supplier->is_active)
            <x-badge>Inactive</x-badge>
        @endif
        @if ($canManage)
            @include('suppliers.partials.purchase-dialog', [
                'buttonLabel' => 'Record purchase',
                'selectedSupplier' => $supplier->id,
            ])
            <x-dialog title="Edit {{ $supplier->name }}" name="supplier-{{ $supplier->id }}" :show="old('_modal') === 'supplier-'.$supplier->id">
                <x-slot:trigger>
                    <button type="button" class="btn-secondary" @click="open = true">Edit</button>
                </x-slot:trigger>
                @include('suppliers.partials.fields', [
                    'modal' => 'supplier-'.$supplier->id,
                    'inDialog' => true,
                ])
            </x-dialog>
        @endif
    </x-page-header>
    <div class="mb-4 grid gap-4 sm:grid-cols-4">
        <x-card><p class="text-sm text-slate-500">Purchased</p><p class="text-xl font-semibold">{{ money($supplier->purchasedTotal()) }}</p></x-card>
        <x-card><p class="text-sm text-slate-500">Returned</p><p class="text-xl font-semibold">{{ money($supplier->returnedTotal()) }}</p></x-card>
        <x-card><p class="text-sm text-slate-500">Paid</p><p class="text-xl font-semibold">{{ money($supplier->paidTotal()) }}</p></x-card>
        <x-card>
            <p class="text-sm text-slate-500">Balance owed</p>
            <p class="text-xl font-semibold">{{ money($supplier->balance()) }}</p>
        </x-card>
    </div>
    @if ($supplier->notes)
        <p class="mb-4 text-sm text-slate-600">{{ $supplier->notes }}</p>
    @endif
    @if ($canManage)
        <x-card class="mb-4">
            <h2 class="text-sm font-medium">Pay this supplier</h2>
            @if ($needsBranch)
                <p class="mt-2 text-sm text-slate-600">Select a shop in the top bar first. The payment is stored against that shop.</p>
            @else
                <form method="POST" action="{{ route('suppliers.payments.store', $supplier) }}" class="mt-3 grid gap-2 sm:grid-cols-5">
                    @csrf
                    <x-form-errors />
                    <input name="amount" type="number" step="0.01" min="0.01" required placeholder="Amount" value="{{ old('amount') }}" class="rounded-lg border-slate-300 text-sm">
                    <select name="method" class="rounded-lg border-slate-300 text-sm">
                        <option value="cash">Cash</option>
                        <option value="momo">Momo</option>
                        <option value="card">Card</option>
                    </select>
                    <input name="paid_on" type="date" required value="{{ old('paid_on', now()->toDateString()) }}" class="rounded-lg border-slate-300 text-sm">
                    <input name="reference" placeholder="Reference" value="{{ old('reference') }}" class="rounded-lg border-slate-300 text-sm">
                    <button class="btn-primary">Record payment</button>
                </form>
            @endif
        </x-card>
    @endif
    <x-card class="mb-4 overflow-x-auto p-0">
        <div class="px-4 pt-4"><h2 class="text-sm font-medium">Purchases</h2></div>
        <table class="shop-table">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th>Date</th><th>Receipt</th><th>Shop</th><th class="num">Total</th>
            </tr></thead>
            <tbody>
                @forelse ($supplier->purchases as $purchase)
                    <tr class="border-t">
                        <td>{{ $purchase->purchased_on?->format('d M Y') }}</td>
                        <td><a class="font-medium text-navy-800" href="{{ route('inventory.purchases.show', $purchase) }}">{{ $purchase->reference }}</a></td>
                        <td>{{ $purchase->branch?->name }}</td>
                        <td class="num">{{ money($purchase->total) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">No purchases for this shop yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="grid gap-4 lg:grid-cols-2">
        <x-card class="overflow-x-auto p-0">
            <div class="px-4 pt-4"><h2 class="text-sm font-medium">Returns</h2></div>
            <table class="shop-table">
                <thead class="bg-slate-50 text-left text-slate-500"><tr>
                    <th>Date</th><th>Return</th><th class="num">Credit</th>
                </tr></thead>
                <tbody>
                    @forelse ($supplier->returns as $return)
                        <tr class="border-t">
                            <td>{{ $return->returned_on?->format('d M Y') }}</td>
                            <td>
                                @if ($return->purchase)
                                    <a class="font-medium text-navy-800" href="{{ route('inventory.purchases.show', $return->purchase) }}">{{ $return->reference }}</a>
                                @else
                                    {{ $return->reference }}
                                @endif
                            </td>
                            <td class="num">{{ money($return->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-8 text-center text-slate-500">No returns yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>
        <x-card class="overflow-x-auto p-0">
            <div class="px-4 pt-4"><h2 class="text-sm font-medium">Payments</h2></div>
            <table class="shop-table">
                <thead class="bg-slate-50 text-left text-slate-500"><tr>
                    <th>Date</th><th>Method</th><th class="num">Amount</th>
                </tr></thead>
                <tbody>
                    @forelse ($supplier->payments as $payment)
                        <tr class="border-t">
                            <td>{{ $payment->paid_on?->format('d M Y') }}</td>
                            <td>{{ ucfirst($payment->method) }}@if ($payment->reference) · {{ $payment->reference }}@endif</td>
                            <td class="num">{{ money($payment->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-8 text-center text-slate-500">No payments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>
    </div>
@endsection
