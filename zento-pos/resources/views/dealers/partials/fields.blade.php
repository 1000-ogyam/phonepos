@php
    $mine = old('_modal') === $modal && (string) old('_record', '') === (string) ($dealer->exists ? $dealer->id : '');
    $pick = fn ($key, $default = null) => $mine ? old($key, $default) : $default;
    $prefix = $modal.($dealer->exists ? '-'.$dealer->id : '');
    $active = $pick('is_active', $dealer->is_active ?? true);
    $activeOn = ! in_array($active, [false, 0, '0', null], true);
@endphp
<form method="POST" action="{{ $dealer->exists ? route('dealers.update', $dealer) : route('dealers.store') }}" class="space-y-4">
    @csrf
    @if ($dealer->exists) @method('PUT') @endif
    <input type="hidden" name="_modal" value="{{ $modal }}">
    <input type="hidden" name="_record" value="{{ $dealer->exists ? $dealer->id : '' }}">
    @if ($mine)<x-form-errors />@endif
    <x-field label="Name" name="name" :id="$prefix.'-name'" :value="$pick('name', $dealer->name)" :show-error="$mine" raw required />
    <x-field label="Shop" name="shop_name" :id="$prefix.'-shop'" :value="$pick('shop_name', $dealer->shop_name)" :show-error="$mine" raw />
    <x-field label="Location" name="location" :id="$prefix.'-location'" :value="$pick('location', $dealer->location)" :show-error="$mine" raw />
    <x-field label="Phone" name="phone" :id="$prefix.'-phone'" :value="$pick('phone', $dealer->phone)" :show-error="$mine" raw />
    <div>
        <label class="text-sm font-medium" for="{{ $prefix }}-branch">Branch</label>
        <select id="{{ $prefix }}-branch" name="branch_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm" required>
            @foreach ($branches as $branch)
                <option value="{{ $branch->id }}" @selected($pick('branch_id', $dealer->branch_id) == $branch->id)>{{ $branch->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="text-sm font-medium" for="{{ $prefix }}-notes">Notes</label>
        <textarea id="{{ $prefix }}-notes" name="notes" class="mt-1 w-full rounded-lg border-slate-300 text-sm" rows="3">{{ $pick('notes', $dealer->notes) }}</textarea>
    </div>
    <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked($activeOn)> Active
    </label>
    <div class="flex justify-end gap-2">
        @if (!empty($inDialog))
            <button type="button" class="rounded-lg px-4 py-2 text-sm text-slate-600 ring-1 ring-slate-300" @click="open = false">Cancel</button>
        @endif
        <button class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm font-medium text-white">Save</button>
    </div>
</form>
