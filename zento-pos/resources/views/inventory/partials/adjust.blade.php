@php
    $adjustProducts = $quantityProducts ?? $products;
    $mine = old('_modal') === 'adjust';
@endphp
@if ($needsBranch)
    <p class="text-sm text-slate-600">Select a branch in the top bar first.</p>
@else
    <form method="POST" action="{{ route('inventory.adjust.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="_modal" value="adjust">
        @if (old('_modal') === 'adjust')<x-form-errors />@endif
        <p class="text-sm text-slate-500">Use this for accessories. Phones are adjusted from the IMEI list.</p>
        <div>
            <label class="text-sm font-medium" for="adjust-product">Product</label>
            <select id="adjust-product" name="product_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm" required>
                @foreach ($adjustProducts as $product)
                    <option value="{{ $product->id }}" @selected(old('_modal') === 'adjust' && old('product_id') == $product->id)>{{ $product->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-sm font-medium" for="adjust-direction">Direction</label>
            <select id="adjust-direction" name="direction" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                <option value="in" @selected(($mine ? old('direction', 'in') : 'in') === 'in')>Add stock</option>
                <option value="out" @selected(old('_modal') === 'adjust' && old('direction') === 'out')>Remove stock</option>
            </select>
        </div>
        <x-field label="Quantity" name="quantity" id="adjust-quantity" type="number" :value="old('_modal') === 'adjust' ? old('quantity', 1) : 1" :show-error="$mine" raw required />
        <x-field label="Reason" name="reason" id="adjust-reason" :value="old('_modal') === 'adjust' ? old('reason') : ''" :show-error="$mine" raw required placeholder="Damaged, count correction, gift..." />
        <div class="flex justify-end gap-2">
            @if (!empty($inDialog))
                <button type="button" class="rounded-lg px-4 py-2 text-sm text-slate-600 ring-1 ring-slate-300" @click="open = false">Cancel</button>
            @endif
            <button class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm font-medium text-white">Save adjustment</button>
        </div>
    </form>
@endif
