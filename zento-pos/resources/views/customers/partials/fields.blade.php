@php
    $mine = old('_modal') === $modal && (string) old('_record', '') === (string) ($customer->exists ? $customer->id : '');
    $pick = fn ($key, $default = null) => $mine ? old($key, $default) : $default;
    $prefix = $modal.($customer->exists ? '-'.$customer->id : '');
@endphp
<form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}" class="space-y-4">
    @csrf
    @if ($customer->exists) @method('PUT') @endif
    <input type="hidden" name="_modal" value="{{ $modal }}">
    <input type="hidden" name="_record" value="{{ $customer->exists ? $customer->id : '' }}">
    @if ($mine)<x-form-errors />@endif
    <x-field label="Name" name="name" :id="$prefix.'-name'" :value="$pick('name', $customer->name)" :show-error="$mine" raw required />
    <x-field label="Phone" name="phone" :id="$prefix.'-phone'" :value="$pick('phone', $customer->phone)" :show-error="$mine" raw />
    <x-field label="Email" name="email" :id="$prefix.'-email'" type="email" :value="$pick('email', $customer->email)" :show-error="$mine" raw />
    <x-field label="Address" name="address" :id="$prefix.'-address'" :value="$pick('address', $customer->address)" :show-error="$mine" raw />
    <div>
        <label class="text-sm font-medium" for="{{ $prefix }}-notes">Notes</label>
        <textarea id="{{ $prefix }}-notes" name="notes" class="mt-1 w-full rounded-lg border-slate-300 text-sm" rows="3">{{ $pick('notes', $customer->notes) }}</textarea>
    </div>
    <div class="flex justify-end gap-2">
        @if (!empty($inDialog))
            <button type="button" class="rounded-lg px-4 py-2 text-sm text-slate-600 ring-1 ring-slate-300" @click="open = false">Cancel</button>
        @endif
        <button class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm font-medium text-white">Save</button>
    </div>
</form>
