@php
    $nameParts = preg_split('/\s+/', trim((string) auth()->user()->name)) ?: [];
    $initials = strtoupper(mb_substr($nameParts[0] ?? 'Z', 0, 1).mb_substr($nameParts[1] ?? '', 0, 1));
@endphp
<header class="app-topbar no-print sticky top-0 z-30 flex h-14 items-center justify-between gap-3 border-b border-slate-200/80 bg-white/90 px-3 backdrop-blur sm:px-5">
    <div class="flex min-w-0 items-center gap-2">
        <button type="button" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" @click="toggleSidebar()" aria-label="Menu">
            <x-icon name="menu" />
        </button>
        @auth
            @if (auth()->user()->isOwner())
                <form method="POST" action="{{ route('branch.switch') }}" class="min-w-0">
                    @csrf
                    <label for="branch_id" class="sr-only">Branch</label>
                    <select id="branch_id" name="branch_id" class="max-w-[11rem] rounded-lg border-slate-200 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:max-w-none" onchange="this.form.submit()">
                        <option value="" @selected(! $currentBranchId)>All branches</option>
                        @foreach ($switcherBranches as $branch)
                            <option value="{{ $branch->id }}" @selected((int) $currentBranchId === (int) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </form>
            @else
                <p class="truncate text-sm font-medium text-slate-800">{{ auth()->user()->branch?->name ?? 'No branch assigned' }}</p>
            @endif
        @endauth
    </div>
    <div class="flex items-center gap-2">
        <div class="hidden text-right sm:block">
            <p class="text-sm font-medium leading-tight text-slate-900">{{ auth()->user()->name }}</p>
            <p class="text-[11px] text-slate-500">{{ auth()->user()->role?->name }}</p>
        </div>
        <a href="{{ route('profile.edit') }}" class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-600 text-xs font-semibold text-white" title="{{ auth()->user()->name }}">{{ $initials }}</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="rounded-lg px-2.5 py-1.5 text-sm text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50">Log out</button>
        </form>
    </div>
</header>
