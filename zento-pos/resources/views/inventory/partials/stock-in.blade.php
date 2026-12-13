@php
    $stockProducts = $catalog ?? $products;
    $mine = old('_modal') === 'stock-in';
@endphp
@if ($needsBranch)
    <p class="text-sm text-slate-600">Select a branch in the top bar first.</p>
@else
    <form method="POST" action="{{ route('inventory.stock-in.store') }}" class="space-y-4" x-data="{ lines: [{ product_id: '', quantity: 1, unit_cost: '', imeis: '' }] }">
        @csrf
        <input type="hidden" name="_modal" value="stock-in">
        @if (old('_modal') === 'stock-in')<x-form-errors />@endif
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label class="text-sm font-medium">Supplier</label>
                <select name="supplier_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    <option value="">None</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected(old('_modal') === 'stock-in' && old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
                <input name="new_supplier" value="{{ old('_modal') === 'stock-in' ? old('new_supplier') : '' }}" placeholder="Or a new supplier name" class="mt-2 w-full rounded-lg border-slate-300 text-sm">
            </div>
            <x-field label="Date" name="purchased_on" id="stock-purchased-on" type="date" :value="old('_modal') === 'stock-in' ? old('purchased_on', now()->toDateString()) : now()->toDateString()" :show-error="$mine" raw required />
            <x-field label="Note" name="notes" id="stock-notes" :value="old('_modal') === 'stock-in' ? old('notes') : ''" :show-error="$mine" raw />
        </div>
        <template x-for="(line, index) in lines" :key="index">
            <div class="grid gap-2 rounded-xl bg-slate-50 p-3 sm:grid-cols-4">
                <select class="rounded-lg border-slate-300 text-sm" :name="'lines['+index+'][product_id]'" x-model="line.product_id">
                    <option value="">Product</option>
                    @foreach ($stockProducts as $product)
                        <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->track_type }})</option>
                    @endforeach
                </select>
                <input type="number" min="1" class="rounded-lg border-slate-300 text-sm" :name="'lines['+index+'][quantity]'" x-model="line.quantity" placeholder="Qty">
                <input type="number" min="0" step="0.01" class="rounded-lg border-slate-300 text-sm" :name="'lines['+index+'][unit_cost]'" x-model="line.unit_cost" placeholder="Unit cost">
                <textarea class="rounded-lg border-slate-300 text-sm" rows="2" :name="'lines['+index+'][imeis]'" x-model="line.imeis" placeholder="IMEIs, one per line"></textarea>
            </div>
        </template>
        <button type="button" class="text-sm text-sky-700" @click="lines.push({ product_id: '', quantity: 1, unit_cost: '', imeis: '' })">Add line</button>
        <div class="flex justify-end gap-2">
            @if (!empty($inDialog))
                <button type="button" class="rounded-lg px-4 py-2 text-sm text-slate-600 ring-1 ring-slate-300" @click="$dispatch('dialog-close', 'stock-in')">Cancel</button>
            @endif
            <button class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm font-medium text-white">Receive stock</button>
        </div>
    </form>
@endif
