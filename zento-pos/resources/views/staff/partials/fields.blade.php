@php
    $mine = old('_modal') === $modal && (string) old('_record', '') === (string) ($member->exists ? $member->id : '');
    $pick = fn ($key, $default = null) => $mine ? old($key, $default) : $default;
    $prefix = $modal.($member->exists ? '-'.$member->id : '');
    $active = $pick('is_active', $member->is_active ?? true);
    $activeOn = ! in_array($active, [false, 0, '0', null], true);
@endphp
<form method="POST" action="{{ $member->exists ? route('staff.update', $member) : route('staff.store') }}" class="space-y-4">
    @csrf
    @if ($member->exists) @method('PUT') @endif
    <input type="hidden" name="_modal" value="{{ $modal }}">
    <input type="hidden" name="_record" value="{{ $member->exists ? $member->id : '' }}">
    @if ($mine)<x-form-errors />@endif
    <x-field label="Name" name="name" :id="$prefix.'-name'" :value="$pick('name', $member->name)" :show-error="$mine" raw required />
    <x-field label="Email" name="email" :id="$prefix.'-email'" type="email" :value="$pick('email', $member->email)" :show-error="$mine" raw required />
    <x-field label="Phone" name="phone" :id="$prefix.'-phone'" :value="$pick('phone', $member->phone)" :show-error="$mine" raw />
    <div>
        <label class="text-sm font-medium" for="{{ $prefix }}-role">Role</label>
        <select id="{{ $prefix }}-role" name="role_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm" required>
            @foreach ($roles as $role)
                <option value="{{ $role->id }}" @selected($pick('role_id', $member->role_id) == $role->id)>{{ $role->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="text-sm font-medium" for="{{ $prefix }}-branch">Branch</label>
        <select id="{{ $prefix }}-branch" name="branch_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            <option value="">None (owner)</option>
            @foreach ($branches as $branch)
                <option value="{{ $branch->id }}" @selected($pick('branch_id', $member->branch_id) == $branch->id)>{{ $branch->name }}</option>
            @endforeach
        </select>
    </div>
    <x-field label="{{ $member->exists ? 'New password' : 'Password' }}" name="password" :id="$prefix.'-password'" type="password" value="" :show-error="$mine" raw />
    <x-field label="Confirm password" name="password_confirmation" :id="$prefix.'-password-confirmation'" type="password" value="" :show-error="$mine" raw />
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
