@php
    $mine = old('_modal') === 'transfer-create';
    $pick = fn ($key, $default = null) => $mine ? old($key, $default) : $default;
    $defaultFrom = $pick('from_branch_id', $fromBranchId) ?: $branches->first()?->id;
    $defaultTo = $pick('to_branch_id') ?: $branches->first(fn ($branch) => (int) $branch->id !== (int) $defaultFrom)?->id;
    $seed = collect($pick('lines') ?: [['product_id' => '', 'product_unit_id' => '', 'quantity' => 1]])
        ->map(fn ($line) => [
            'product_id' => (string) ($line['product_id'] ?? ''),
            'product_unit_id' => (string) ($line['product_unit_id'] ?? ''),
            'quantity' => (int) ($line['quantity'] ?? 1),
        ])->values();
    $unitOptions = $units->map(fn ($unit) => [
        'id' => (string) $unit->id,
        'branch_id' => (string) $unit->branch_id,
        'label' => $unit->imei.' · '.$unit->product?->name,
    ])->values();
@endphp
@if (! $fromBranchId)
    <p class="mb-3 text-sm text-slate-600">Select the source branch in the top bar so the IMEI list matches that shop. You can still name both branches below.</p>
@endif
<form method="POST" action="{{ route('transfers.store') }}" class="space-y-4" x-data="{ fromBranch: '{{ $defaultFrom }}', units: {{ \Illuminate\Support\Js::from($unitOptions) }}, lines: {{ \Illuminate\Support\Js::from($seed) }} }">
    @csrf
    <input type="hidden" name="_modal" value="transfer-create">
    @if ($mine)<x-form-errors />@endif
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="text-sm font-medium" for="transfer-from">From</label>
            <select id="transfer-from" name="from_branch_id" x-model="fromBranch" class="mt-1 w-full rounded-lg border-slate-300 text-sm" required>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected($defaultFrom == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-sm font-medium" for="transfer-to">To</label>
            <select id="transfer-to" name="to_branch_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm" required>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected($defaultTo == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <x-field label="Note" name="notes" id="transfer-notes" :value="$pick('notes')" :show-error="$mine" raw />
    <div class="space-y-2">
        <p class="text-sm font-medium">Products</p>
        <template x-for="(line, index) in lines" :key="index">
            <div class="grid gap-2 sm:grid-cols-4">
                <select class="rounded-lg border-slate-300 text-sm" :name="`lines[${index}][product_id]`" x-model="line.product_id">
                    <option value="">Choose a product</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                    @endforeach
                </select>
                <select class="rounded-lg border-slate-300 text-sm" :name="`lines[${index}][product_unit_id]`" x-model="line.product_unit_id">
                    <option value="">Quantity item, or pick an IMEI</option>
                    <template x-for="unit in units.filter(unit => unit.branch_id === fromBranch)" :key="unit.id">
                        <option :value="unit.id" x-text="unit.label"></option>
                    </template>
                </select>
                <input type="number" min="1" class="rounded-lg border-slate-300 text-sm" placeholder="Qty" :name="`lines[${index}][quantity]`" x-model="line.quantity">
                <button type="button" class="text-sm text-rose-700" x-show="lines.length > 1" @click="lines.splice(index, 1)">Remove</button>
            </div>
        </template>
        <button type="button" class="btn-secondary" @click="lines.push({ product_id: '', product_unit_id: '', quantity: 1 })">Add product</button>
    </div>
    <div class="flex justify-end gap-2">
        @if (!empty($inDialog))
            <button type="button" class="btn-secondary" @click="open = false">Cancel</button>
        @endif
        <button class="btn-primary">Transfer stock</button>
    </div>
</form>
