@php
    $stockProducts = $catalog ?? $products;
    $modal = $modal ?? 'stock-in';
    $formAction = $formAction ?? route('inventory.stock-in.store');
    $mine = old('_modal') === $modal;
    $chosenSupplier = $mine ? old('supplier_id') : ($selectedSupplier ?? null);
    $productOptions = $stockProducts->map(fn ($product) => [
        'id' => (string) $product->id,
        'name' => $product->name,
        'sku' => $product->sku,
        'track' => $product->track_type,
        'cost' => (string) $product->cost_price,
    ])->values();
    $restored = [];
    if ($mine) {
        foreach (old('lines', []) as $line) {
            $product = $stockProducts->firstWhere('id', (int) ($line['product_id'] ?? 0));
            if (! $product) {
                continue;
            }
            $restored[] = [
                'product_id' => (string) $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'track' => $product->track_type,
                'quantity' => $line['quantity'] ?? 1,
                'unit_cost' => $line['unit_cost'] ?? $product->cost_price,
                'imeis' => $line['imeis'] ?? '',
            ];
        }
    }
@endphp
@if ($needsBranch)
    <p class="text-sm text-slate-600">Select a branch in the top bar first.</p>
@else
    <form method="POST" action="{{ $formAction }}" class="stock-form" x-data="{
        query: '',
        products: @js($productOptions),
        lines: @js($restored),
        get matches() {
            const q = this.query.trim().toLowerCase();
            if (!q) return [];
            return this.products.filter(product => (product.name + ' ' + (product.sku || '')).toLowerCase().includes(q)).slice(0, 8);
        },
        add(product) {
            const existing = this.lines.find(line => line.product_id === product.id);
            if (existing) {
                if (product.track !== 'imei') existing.quantity = Number(existing.quantity || 0) + 1;
            } else {
                this.lines.push({ product_id: product.id, name: product.name, sku: product.sku, track: product.track, quantity: 1, unit_cost: product.cost, imeis: '' });
            }
            this.query = '';
        },
        addFirst() {
            if (this.matches.length) this.add(this.matches[0]);
        },
        countImeis(line) {
            const count = line.imeis.split(/\n/).map(value => value.trim()).filter(Boolean).length;
            if (count) line.quantity = count;
        }
    }">
        @csrf
        <input type="hidden" name="_modal" value="{{ $modal }}">
        @if ($mine)<x-form-errors />@endif
        <div class="stock-form-meta">
            <div>
                <label class="text-sm font-medium">Supplier</label>
                <select name="supplier_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    <option value="">None</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) $chosenSupplier === (string) $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
                <input name="new_supplier" value="{{ $mine ? old('new_supplier') : '' }}" placeholder="Or a new supplier name" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            </div>
            <x-field label="Date" name="purchased_on" id="{{ $modal }}-purchased-on" type="date" :value="$mine ? old('purchased_on', now()->toDateString()) : now()->toDateString()" :show-error="$mine" raw required />
            <x-field label="Note" name="notes" id="{{ $modal }}-notes" :value="$mine ? old('notes') : ''" :show-error="$mine" raw />
        </div>
        <div class="stock-search">
            <label class="text-sm font-medium" for="{{ $modal }}-product-search">Product</label>
            <input id="{{ $modal }}-product-search" type="search" x-model="query" @keydown.enter.prevent="addFirst()" placeholder="Search name or SKU, then add" class="mt-1 w-full rounded-lg border-slate-300 text-sm" autocomplete="off">
            <div class="stock-matches" x-show="matches.length" x-cloak>
                <template x-for="product in matches" :key="product.id">
                    <button type="button" @click="add(product)">
                        <span x-text="product.name"></span>
                        <span class="text-slate-400" x-text="product.sku"></span>
                    </button>
                </template>
            </div>
        </div>
        <p class="text-xs text-slate-500" x-show="!lines.length">Search a product and add it. Accessories take a quantity. Phones take one IMEI per unit.</p>
        <template x-for="(line, index) in lines" :key="line.product_id + '-' + index">
            <div class="stock-line" :class="line.track === 'imei' ? 'is-imei' : ''">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-slate-800" x-text="line.name"></p>
                    <p class="truncate text-xs text-slate-400" x-text="line.sku"></p>
                    <input type="hidden" :name="'lines['+index+'][product_id]'" :value="line.product_id">
                </div>
                <label class="block text-xs text-slate-500">Qty
                    <input type="number" min="1" class="mt-1 w-full rounded-lg border-slate-300 text-sm" :name="'lines['+index+'][quantity]'" x-model="line.quantity" :readonly="line.track === 'imei'">
                </label>
                <label class="block text-xs text-slate-500">Cost
                    <input type="number" min="0" step="0.01" class="mt-1 w-full rounded-lg border-slate-300 text-sm" :name="'lines['+index+'][unit_cost]'" x-model="line.unit_cost" required>
                </label>
                <textarea x-show="line.track === 'imei'" class="stock-imei rounded-lg border-slate-300 text-sm" rows="1" :name="'lines['+index+'][imeis]'" x-model="line.imeis" @input="countImeis(line)" placeholder="IMEI"></textarea>
                <button type="button" class="text-xs text-rose-700" @click="lines.splice(index, 1)">Remove</button>
            </div>
        </template>
        <div class="flex justify-end gap-2">
            @if (!empty($inDialog))
                <button type="button" class="btn-secondary" @click="$dispatch('dialog-close', @js($modal))">Cancel</button>
            @endif
            <button class="btn-primary" :disabled="!lines.length">{{ $submitLabel ?? 'Receive stock' }}</button>
        </div>
    </form>
@endif
