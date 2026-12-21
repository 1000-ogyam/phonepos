@php
    $mine = old('_modal') === $modal && (string) old('_record', '') === (string) ($supplier->exists ? $supplier->id : '');
    $pick = fn ($key, $default = null) => $mine ? old($key, $default) : $default;
    $prefix = $modal.($supplier->exists ? '-'.$supplier->id : '');
    $active = $pick('is_active', $supplier->is_active ?? true);
    $activeOn = ! in_array($active, [false, 0, '0', null], true);
@endphp
<form method="POST" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="space-y-4">
    @csrf
    @if ($supplier->exists) @method('PUT') @endif
    <input type="hidden" name="_modal" value="{{ $modal }}">
    <input type="hidden" name="_record" value="{{ $supplier->exists ? $supplier->id : '' }}">
    @if ($mine)<x-form-errors />@endif
    <x-field label="Name" name="name" :id="$prefix.'-name'" :value="$pick('name', $supplier->name)" :show-error="$mine" raw required />
    <x-field label="Date" name="added_on" :id="$prefix.'-added-on'" type="date" :value="$pick('added_on', $supplier->added_on?->toDateString())" :show-error="$mine" raw />
    <x-field label="Phone" name="phone" :id="$prefix.'-phone'" :value="$pick('phone', $supplier->phone)" :show-error="$mine" raw />
    <x-field label="Email" name="email" :id="$prefix.'-email'" type="email" :value="$pick('email', $supplier->email)" :show-error="$mine" raw />
    <x-field label="Address" name="address" :id="$prefix.'-address'" :value="$pick('address', $supplier->address)" :show-error="$mine" raw />
    <div>
        <label class="text-sm font-medium" for="{{ $prefix }}-notes">Notes</label>
        <textarea id="{{ $prefix }}-notes" name="notes" class="mt-1 w-full rounded-lg border-slate-300 text-sm" rows="2">{{ $pick('notes', $supplier->notes) }}</textarea>
    </div>
    <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked($activeOn)> Active
    </label>
    <div class="flex justify-end gap-2">
        @if (!empty($inDialog))
            <button type="button" class="btn-secondary" @click="open = false">Cancel</button>
        @endif
        <button class="btn-primary">Save</button>
    </div>
</form>
