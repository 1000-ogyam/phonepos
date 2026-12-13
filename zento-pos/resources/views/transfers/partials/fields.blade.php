@php
    $mine = old('_modal') === 'transfer-create';
    $pick = fn ($key, $default = null) => $mine ? old($key, $default) : $default;
@endphp
@if (! $fromBranchId)
    <p class="mb-3 text-sm text-slate-600">Select the source branch in the top bar so the IMEI list matches that shop. You can still name both branches below.</p>
@endif
<form method="POST" action="{{ route('transfers.store') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="_modal" value="transfer-create">
    @if ($mine)<x-form-errors />@endif
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="text-sm font-medium" for="transfer-from">From</label>
            <select id="transfer-from" name="from_branch_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm" required>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected($pick('from_branch_id', $fromBranchId) == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-sm font-medium" for="transfer-to">To</label>
            <select id="transfer-to" name="to_branch_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm" required>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected($pick('to_branch_id') == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <x-field label="Note" name="notes" id="transfer-notes" :value="$pick('notes')" :show-error="$mine" raw />
    <div class="grid gap-2 sm:grid-cols-3">
        <select name="lines[0][product_id]" class="rounded-lg border-slate-300 text-sm" required>
            @foreach ($products as $product)
                <option value="{{ $product->id }}" @selected(data_get($pick('lines'), '0.product_id') == $product->id)>{{ $product->name }}</option>
            @endforeach
        </select>
        <select name="lines[0][product_unit_id]" class="rounded-lg border-slate-300 text-sm">
            <option value="">Quantity item, or pick an IMEI</option>
            @foreach ($units as $unit)
                <option value="{{ $unit->id }}" @selected(data_get($pick('lines'), '0.product_unit_id') == $unit->id)>{{ $unit->imei }} · {{ $unit->product?->name }}</option>
            @endforeach
        </select>
        <input type="number" name="lines[0][quantity]" min="1" value="{{ data_get($pick('lines'), '0.quantity', 1) }}" class="rounded-lg border-slate-300 text-sm" placeholder="Qty">
    </div>
    <div class="flex justify-end gap-2">
        @if (!empty($inDialog))
            <button type="button" class="rounded-lg px-4 py-2 text-sm text-slate-600 ring-1 ring-slate-300" @click="open = false">Cancel</button>
        @endif
        <button class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm font-medium text-white">Create pending transfer</button>
    </div>
</form>
