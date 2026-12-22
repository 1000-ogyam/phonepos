@extends('layouts.app')
@section('title', 'Edit '.$sale->receipt_no)
@section('content')
    <x-page-header title="Edit {{ $sale->receipt_no }}" subtitle="Correct the sale. Stock, totals, and the cash record follow the new figures.">
        <a href="{{ route('sales.show', $sale) }}" class="btn-secondary">Back to receipt</a>
    </x-page-header>
    <x-form-errors />
    <form method="POST" action="{{ route('sales.update', $sale) }}" class="space-y-4" x-data="{ method: '{{ old('payment_method', $sale->payment_method) }}' }">
        @csrf
        @method('PUT')
        <x-card class="grid gap-4 md:grid-cols-2">
            <x-field label="Sale date" name="sold_at" type="datetime-local" step="1" :value="old('sold_at', $sale->sold_at?->timezone(config('app.timezone'))->format('Y-m-d\TH:i:s'))" required />
            <div>
                <label class="block text-sm font-medium text-slate-700" for="customer_id">Customer</label>
                <select id="customer_id" name="customer_id" class="mt-1 block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-navy-700 focus:ring-navy-700">
                    <option value="">Walk-in Customer</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected((string) old('customer_id', $sale->customer_id) === (string) $customer->id)>{{ $customer->name }}{{ $customer->phone ? ' · '.$customer->phone : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-700" for="notes">Note</label>
                <input id="notes" name="notes" value="{{ old('notes', $sale->notes) }}" class="mt-1 block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-navy-700 focus:ring-navy-700">
            </div>
        </x-card>
        <x-card class="overflow-x-auto p-0">
            <table class="shop-table">
                <thead class="bg-slate-50 text-left text-slate-500">
                    <tr>
                        <th>Item</th>
                        <th class="num">Catalog</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Discount</th>
                        <th>Remove</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->items as $index => $item)
                        <tr class="border-t">
                            <td>
                                <p class="font-medium">{{ $item->description }}</p>
                                @if ($item->imei)
                                    <p class="font-mono text-xs text-slate-500">IMEI {{ $item->imei }}</p>
                                @endif
                                <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}">
                            </td>
                            <td class="num">{{ money($item->catalogPrice()) }}</td>
                            <td>
                                <input type="number" name="items[{{ $index }}][quantity]" min="1" value="{{ old('items.'.$index.'.quantity', $item->quantity) }}" class="w-20 rounded-lg border-slate-200 text-sm" @if ($item->product_unit_id) readonly @endif>
                            </td>
                            <td>
                                <input type="number" name="items[{{ $index }}][unit_price]" min="0" step="0.01" value="{{ old('items.'.$index.'.unit_price', $item->unit_price) }}" class="w-28 rounded-lg border-slate-200 text-sm">
                            </td>
                            <td>
                                <input type="number" name="items[{{ $index }}][discount]" min="0" step="0.01" value="{{ old('items.'.$index.'.discount', $item->discount) }}" class="w-24 rounded-lg border-slate-200 text-sm">
                            </td>
                            <td>
                                <label class="text-sm text-rose-700">
                                    <input type="checkbox" name="items[{{ $index }}][remove]" value="1" @checked(old('items.'.$index.'.remove'))>
                                    Remove
                                </label>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>
        <x-card class="grid gap-4 md:grid-cols-2">
            <x-field label="Order discount" name="order_discount" type="number" step="0.01" min="0" :value="old('order_discount', $sale->discount)" />
            <div>
                <label class="block text-sm font-medium text-slate-700" for="payment_method">Payment</label>
                <select id="payment_method" name="payment_method" class="mt-1 block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-navy-700 focus:ring-navy-700" x-model="method">
                    @foreach ($methods as $method)
                        <option value="{{ $method }}" @selected(old('payment_method', $sale->payment_method) === $method)>{{ strtoupper($method) }}</option>
                    @endforeach
                    <option value="split" @selected(old('payment_method', $sale->payment_method) === 'split')>SPLIT</option>
                </select>
            </div>
            <div x-show="method === 'cash'">
                <x-field label="Amount received" name="tendered" type="number" step="0.01" min="0" :value="old('tendered', $sale->tendered ?? $sale->amount_paid)" />
            </div>
            <div x-show="method !== 'split'">
                <x-field label="Reference" name="reference" :value="old('reference', $sale->payments->first()?->reference)" />
            </div>
            <div class="md:col-span-2 space-y-2" x-show="method === 'split'" x-cloak>
                @php $split = old('payments', $sale->payments->map(fn ($payment) => ['method' => $payment->method, 'amount' => $payment->amount, 'reference' => $payment->reference])->all()); @endphp
                @for ($i = 0; $i < 3; $i++)
                    <div class="grid gap-2 sm:grid-cols-3">
                        <select name="payments[{{ $i }}][method]" class="rounded-lg border-slate-200 text-sm">
                            @foreach ($methods as $method)
                                <option value="{{ $method }}" @selected(($split[$i]['method'] ?? '') === $method)>{{ strtoupper($method) }}</option>
                            @endforeach
                        </select>
                        <input type="number" name="payments[{{ $i }}][amount]" min="0" step="0.01" value="{{ $split[$i]['amount'] ?? '' }}" placeholder="Amount" class="rounded-lg border-slate-200 text-sm">
                        <input type="text" name="payments[{{ $i }}][reference]" value="{{ $split[$i]['reference'] ?? '' }}" placeholder="Reference" class="rounded-lg border-slate-200 text-sm">
                    </div>
                @endfor
            </div>
        </x-card>
        <div class="flex justify-end">
            <button class="btn-primary">Save sale</button>
        </div>
    </form>
@endsection
