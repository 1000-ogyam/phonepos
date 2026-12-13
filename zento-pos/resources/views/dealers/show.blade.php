@extends('layouts.app')
@section('title', $dealer->name)
@section('content')
    <x-page-header :title="$dealer->name" :subtitle="trim($dealer->shop_name.' · '.$dealer->location.' · '.$dealer->phone)">
        @if ($dealer->isPaidUp())
            <x-badge tone="green">Paid up</x-badge>
        @endif
        @if ($canManage)
            <x-dialog title="Edit {{ $dealer->name }}" name="dealer-{{ $dealer->id }}" :show="old('_modal') === 'dealer-'.$dealer->id">
                <x-slot:trigger>
                    <button type="button" class="rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-300" @click="open = true">Edit</button>
                </x-slot:trigger>
                @include('dealers.partials.fields', [
                    'modal' => 'dealer-'.$dealer->id,
                    'inDialog' => true,
                ])
            </x-dialog>
        @endif
    </x-page-header>
    <div class="mb-4 grid gap-4 sm:grid-cols-4">
        <x-card><p class="text-sm text-slate-500">Phones kept</p><p class="text-xl font-semibold">{{ $dealer->phonesKept() }}</p></x-card>
        <x-card><p class="text-sm text-slate-500">Value kept</p><p class="text-xl font-semibold">{{ money($dealer->valueKept()) }}</p></x-card>
        <x-card><p class="text-sm text-slate-500">Paid</p><p class="text-xl font-semibold">{{ money($dealer->paidTotal()) }}</p></x-card>
        <x-card><p class="text-sm text-slate-500">Balance</p><p class="text-xl font-semibold">{{ money($dealer->balance()) }}</p></x-card>
    </div>
    @if ($canManage)
        <x-card class="mb-4">
            <h2 class="text-sm font-medium">Supply phones</h2>
            <form method="POST" action="{{ route('dealers.supply', $dealer) }}" class="mt-3 space-y-2">
                @csrf
                <x-form-errors />
                @forelse ($units as $index => $unit)
                    <label class="flex items-center gap-3 text-sm">
                        <input type="checkbox" name="lines[{{ $index }}][selected]" value="1">
                        <input type="hidden" name="lines[{{ $index }}][product_unit_id]" value="{{ $unit->id }}">
                        <span class="flex-1">{{ $unit->imei }} · {{ $unit->product?->name }}</span>
                        <input type="number" step="0.01" min="0" name="lines[{{ $index }}][agreed_price]" value="{{ $unit->product?->selling_price }}" class="w-32 rounded-lg border-slate-300 text-sm">
                    </label>
                @empty
                    <p class="text-sm text-slate-500">No in-stock phones at this dealer's branch.</p>
                @endforelse
                <input name="notes" placeholder="Note" class="w-full rounded-lg border-slate-300 text-sm">
                <button class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm text-white">Supply selected</button>
            </form>
        </x-card>
        <x-card class="mb-4">
            <h2 class="text-sm font-medium">Payment received</h2>
            <form method="POST" action="{{ route('dealers.payments.store', $dealer) }}" class="mt-3 grid gap-2 sm:grid-cols-4">
                @csrf
                <input name="amount" type="number" step="0.01" min="0.01" required placeholder="Amount" class="rounded-lg border-slate-300 text-sm">
                <select name="method" class="rounded-lg border-slate-300 text-sm"><option value="cash">Cash</option><option value="momo">Momo</option><option value="card">Card</option></select>
                <input name="note" placeholder="Note" class="rounded-lg border-slate-300 text-sm">
                <button class="rounded-lg bg-amber-400 px-4 py-2 text-sm font-semibold text-[#0B1F33]">Record payment</button>
            </form>
        </x-card>
    @endif
    <x-card>
        <h2 class="text-sm font-medium">Phones</h2>
        <ul class="mt-3 divide-y text-sm">
            @foreach ($dealer->supplies as $supply)
                @foreach ($supply->items as $item)
                    <li class="flex items-center justify-between gap-3 py-2">
                        <span>{{ $item->unit?->imei }} · {{ $item->product?->name }} · {{ money($item->agreed_price) }}</span>
                        <span class="flex items-center gap-2">
                            <x-badge :tone="status_tone($item->status)">{{ status_label($item->status) }}</x-badge>
                            @if ($canManage && $item->status === 'with_dealer')
                                <form method="POST" action="{{ route('dealers.items.return', [$dealer, $item]) }}" data-confirm="Return this phone to shop stock?">@csrf<button class="text-sky-700">Return</button></form>
                            @endif
                        </span>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </x-card>
@endsection
