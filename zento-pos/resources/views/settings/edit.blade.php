@extends('layouts.app')
@section('title', 'Settings')
@section('content')
    <x-page-header title="Settings" subtitle="Business profile, tax, receipts, and branches.">
        <a href="{{ route('settings.backup') }}" class="btn-secondary">Download backup</a>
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
                <fieldset class="space-y-3">
                    <legend class="text-sm font-medium">Sale texts (Arkesel)</legend>
                    <p class="text-sm text-slate-600">The admin gets a text each time a sale is saved, including a sale a cashier made offline and sent later. Usage, remaining texts, and Paystack top-up are on the SMS page.</p>
                    <p><a href="{{ route('sms.index') }}" class="text-sm font-medium text-navy-800">Open SMS</a></p>
                    <x-field label="Admin phone" name="sms_admin_phone" :value="setting('sms_admin_phone')" placeholder="0240000000" />
                    <x-field label="Sender name" name="sms_sender" :value="setting('sms_sender', 'ProdeskPOS')" />
                    <x-field label="Arkesel API key" name="sms_api_key" type="password" autocomplete="new-password" />
                    <p class="text-xs text-slate-500">{{ setting('sms_api_key') ? 'A key is saved. Leave this blank to keep it.' : 'Paste the key from your Arkesel account. It is stored with the shop settings and is not shown again.' }}</p>
                </fieldset>
                <div>
                    <label class="text-sm font-medium">Business logo</label>
                    @if (! empty($businessLogo))
                        <img src="{{ $businessLogo }}" alt="Current business logo" class="mt-2 h-12 w-12 rounded-lg object-cover ring-1 ring-slate-200">
                    @endif
                    <input type="file" name="logo" accept="image/*" class="mt-2 block w-full text-sm">
                    <p class="mt-1 text-xs text-slate-500">Used in the sidebar, the browser tab, and the sign-in page.</p>
                </div>
                <button class="btn-primary">Save settings</button>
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
                            <button class="btn-secondary">Update</button>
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
                <button class="btn-primary">Add branch</button>
            </form>
        </x-card>
    </div>
    <x-card class="mt-4">
        <h2 class="text-sm font-semibold text-slate-900">Empty the shop</h2>
        <p class="mt-1 max-w-2xl text-sm text-slate-600">Removes the sample records so you can start with your own stock. This cannot be undone.</p>
        <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-slate-600">
            <li>Products, stock, IMEIs, sales, customers, expenses, dealers, transfers, cash, momo sales, and activity.</li>
            <li>Other staff accounts and the current branches.</li>
        </ul>
        <p class="mt-3 text-sm text-slate-600">Your sign-in, shop name, logo, and receipt settings stay.</p>
        <form method="POST" action="{{ route('settings.empty') }}" class="mt-4 flex flex-wrap items-end gap-2" data-confirm="This removes the shop records and cannot be undone. Continue?">
            @csrf
            <div>
                <label class="text-sm font-medium" for="empty-confirm">Type EMPTY to confirm</label>
                <input id="empty-confirm" name="confirm" autocomplete="off" required class="mt-1 w-40 rounded-lg border-slate-300 text-sm uppercase" placeholder="EMPTY">
                @error('confirm')
                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <button class="btn-danger">Empty the shop</button>
        </form>
    </x-card>
@endsection
