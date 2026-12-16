@extends('layouts.app')
@section('title', $customer->name)
@section('content')
    <x-page-header :title="$customer->name" :subtitle="$customer->phone">
        @if (auth()->user()->hasPermission('customers.manage'))
        <x-dialog title="Edit {{ $customer->name }}" name="customer-{{ $customer->id }}" :show="old('_modal') === 'customer-'.$customer->id">
            <x-slot:trigger>
                <button type="button" class="btn-secondary" @click="open = true">Edit</button>
            </x-slot:trigger>
            @include('customers.partials.fields', [
                'modal' => 'customer-'.$customer->id,
                'inDialog' => true,
            ])
        </x-dialog>
        @endif
    </x-page-header>
    <div class="grid gap-4 lg:grid-cols-3">
        <x-card>
            <p class="text-sm text-slate-500">Outstanding</p>
            <p class="text-2xl font-semibold">{{ money($balance) }}</p>
            @if (auth()->user()->hasPermission('customers.manage'))
            <form method="POST" action="{{ route('customers.payments.store', $customer) }}" class="mt-4 space-y-2">
                @csrf
                <x-form-errors />
                <x-field label="Amount" name="amount" type="number" step="0.01" />
                <select name="method" class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="cash">Cash</option><option value="momo">Momo</option><option value="card">Card</option>
                </select>
                <x-field label="Reference" name="reference" />
                <button class="btn-primary">Receive payment</button>
            </form>
            @endif
        </x-card>
        <x-card class="lg:col-span-2">
            <h2 class="text-sm font-medium">Purchase history</h2>
            <ul class="mt-3 divide-y text-sm">
                @forelse ($customer->sales as $sale)
                    <li class="flex justify-between py-2">
                        <a class="text-navy-800" href="{{ route('sales.show', $sale) }}">{{ $sale->receipt_no }}</a>
                        <span>{{ money($sale->total) }} · {{ local_dt($sale->sold_at, 'd M Y') }}</span>
                    </li>
                @empty
                    <li class="py-2 text-slate-500">No purchases yet.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
@endsection
