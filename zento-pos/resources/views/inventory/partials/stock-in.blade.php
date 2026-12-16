@php
    $stockProducts = $catalog ?? $products;
    $modal = $modal ?? 'stock-in';
    $formAction = $formAction ?? route('inventory.stock-in.store');
    $mine = old('_modal') === $modal;
    $chosenSupplier = $mine ? old('supplier_id') : ($selectedSupplier ?? null);
@endphp
@if ($needsBranch)
    <p class="text-sm text-slate-600">Select a branch in the top bar first.</p>
@else
    <form method="POST" action="{{ $formAction }}" class="space-y-4" x-data="{ lines: [{ product_id: '', quantity: 1, unit_cost: '', imeis: '' }] }">
        @csrf
        <input type="hidden" name="_modal" value="{{ $modal }}">
        @if ($mine)<x-form-errors />@endif
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label class="text-sm font-medium">Supplier</label>
                <select name="supplier_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    <option value="">None</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) $chosenSupplier === (string) $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
                <input name="new_supplier" value="{{ $mine ? old('new_supplier') : '' }}" placeholder="Or a new supplier name" class="mt-2 w-full rounded-lg border-slate-300 text-sm">
            </div>
            <x-field label="Date" name="purchased_on" id="{{ $modal }}-purchased-on" type="date" :value="$mine ? old('purchased_on', now()->toDateString()) : now()->toDateString()" :show-error="$mine" raw required />
            <x-field label="Note" name="notes" id="{{ $modal }}-notes" :value="$mine ? old('notes') : ''" :show-error="$mine" raw />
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
        <button type="button" class="text-sm text-navy-800" @click="lines.push({ product_id: '', quantity: 1, unit_cost: '', imeis: '' })">Add line</button>
        <div class="flex justify-end gap-2">
            @if (!empty($inDialog))
                <button type="button" class="btn-secondary" @click="$dispatch('dialog-close', @js($modal))">Cancel</button>
            @endif
            <button class="btn-primary">{{ $submitLabel ?? 'Receive stock' }}</button>
        </div>
    </form>
@endif
