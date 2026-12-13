@extends('layouts.app')
@section('title', 'Staff')
@section('content')
    <x-page-header title="Staff" subtitle="Owners see every shop. Managers manage cashiers at their branch.">
        @if (auth()->user()->hasPermission('staff.manage'))
            <x-dialog title="Add staff" name="staff-create" :show="old('_modal') === 'staff-create'">
                <x-slot:trigger>
                    <button type="button" class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm font-medium text-white" @click="open = true">Add staff</button>
                </x-slot:trigger>
                @include('staff.partials.fields', [
                    'member' => new \App\Models\User(['is_active' => true]),
                    'modal' => 'staff-create',
                    'inDialog' => true,
                ])
            </x-dialog>
        @endif
    </x-page-header>
    <form method="GET" data-live class="mb-4"><input name="q" value="{{ $search }}" placeholder="Name or email" class="w-full max-w-md rounded-lg border-slate-300 text-sm"></form>
    <x-card class="overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-4 py-3">Name</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">Branch</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody>
                @foreach ($staff as $member)
                    <tr class="border-t">
                        <td class="px-4 py-3"><p class="font-medium">{{ $member->name }}</p><p class="text-xs text-slate-500">{{ $member->email }}</p></td>
                        <td class="px-4 py-3">{{ $member->role?->name }}</td>
                        <td class="px-4 py-3">{{ $member->branch?->name ?? 'All' }}</td>
                        <td class="px-4 py-3">
                            @if ($member->is_active)
                                <x-badge tone="green">Active</x-badge>
                            @else
                                <x-badge tone="slate">Inactive</x-badge>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if (auth()->user()->hasPermission('staff.manage'))
                                <button type="button" class="text-sky-700" @click="$dispatch('dialog-open', 'staff-{{ $member->id }}')">Edit</button>
                                <form method="POST" action="{{ route('staff.toggle', $member) }}" class="inline">@csrf @method('PATCH')
                                    <button class="text-slate-600">{{ $member->is_active ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $staff->links() }}</div>
    @if (auth()->user()->hasPermission('staff.manage'))
        @foreach ($staff as $member)
            <x-dialog title="Edit {{ $member->name }}" name="staff-{{ $member->id }}" :show="old('_modal') === 'staff-'.$member->id">
                @include('staff.partials.fields', [
                    'modal' => 'staff-'.$member->id,
                    'inDialog' => true,
                ])
            </x-dialog>
        @endforeach
    @endif
@endsection
