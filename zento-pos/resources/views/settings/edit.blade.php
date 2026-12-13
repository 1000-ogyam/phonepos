@extends('layouts.app')
@section('title', 'Settings')
@section('content')
    <x-page-header title="Settings" subtitle="Business profile, tax, receipts, and branches.">
        <a href="{{ route('settings.backup') }}" class="rounded-lg bg-white px-4 py-2 text-sm ring-1 ring-slate-300">Download backup</a>
    </x-page-header>
    <div class="grid gap-4 lg:grid-cols-2">
        <x-card>
            <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf @method('PUT')
                <x-form-errors />
                <x-field label="Business name" name="business_name" :value="setting('business_name')" required />
                <x-field label="Address" name="business_address" :value="setting('business_address')" />
                <x-field label="Phone" name="business_phone" :value="setting('business_phone')" />
                <x-field label="Receipt footer" name="receipt_footer" :value="setting('receipt_footer')" />
                <x-field label="Currency code" name="currency_code" :value="setting('currency_code', 'GHS')" required />
                <x-field label="Currency symbol" name="currency_symbol" :value="setting('currency_symbol', 'GH₵')" required />
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="tax_enabled" value="0">
                    <input type="checkbox" name="tax_enabled" value="1" @checked(setting('tax_enabled') === '1')> Charge tax
                </label>
                <x-field label="Tax rate %" name="tax_rate" type="number" step="0.01" :value="setting('tax_rate', 0)" />
                <div>
                    <label class="text-sm font-medium">Receipt paper</label>
                    <select name="receipt_paper" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        <option value="80mm" @selected(setting('receipt_paper', '80mm') === '80mm')>80mm thermal</option>
                        <option value="a4" @selected(setting('receipt_paper') === 'a4')>A4</option>
                    </select>
                </div>
                <fieldset>
                    <legend class="text-sm font-medium">Payment methods</legend>
                    @foreach (['cash' => 'Cash', 'momo' => 'Momo', 'card' => 'Card'] as $key => $label)
                        <label class="mt-2 flex items-center gap-2 text-sm">
                            <input type="checkbox" name="payment_methods[]" value="{{ $key }}" @checked(in_array($key, $methods, true))> {{ $label }}
                        </label>
                    @endforeach
                </fieldset>
                <div>
                    <label class="text-sm font-medium">Logo</label>
                    <input type="file" name="logo" accept="image/*" class="mt-1 block w-full text-sm">
                </div>
                <button class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm text-white">Save settings</button>
            </form>
        </x-card>
        <x-card>
            <h2 class="text-sm font-medium">Branches</h2>
            <ul class="mt-3 divide-y text-sm">
                @foreach ($branches as $branch)
                    <li class="py-3">
                        <form method="POST" action="{{ route('branches.update', $branch) }}" class="grid gap-2 sm:grid-cols-2">
                            @csrf @method('PUT')
                            <input name="name" value="{{ $branch->name }}" class="rounded-lg border-slate-300 text-sm" required>
                            <input name="code" value="{{ $branch->code }}" class="rounded-lg border-slate-300 text-sm" required>
                            <input name="address" value="{{ $branch->address }}" class="rounded-lg border-slate-300 text-sm" placeholder="Address">
                            <input name="phone" value="{{ $branch->phone }}" class="rounded-lg border-slate-300 text-sm" placeholder="Phone">
                            <label class="flex items-center gap-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($branch->is_active)> Active</label>
                            <button class="rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-300">Update</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('branches.store') }}" class="mt-4 grid gap-2 sm:grid-cols-2">
                @csrf
                <input name="name" placeholder="New branch" class="rounded-lg border-slate-300 text-sm" required>
                <input name="code" placeholder="Code" class="rounded-lg border-slate-300 text-sm" required>
                <input name="address" placeholder="Address" class="rounded-lg border-slate-300 text-sm">
                <input name="phone" placeholder="Phone" class="rounded-lg border-slate-300 text-sm">
                <input type="hidden" name="is_active" value="1">
                <button class="rounded-lg bg-[#0B1F33] px-3 py-2 text-sm text-white">Add branch</button>
            </form>
        </x-card>
    </div>
@endsection
