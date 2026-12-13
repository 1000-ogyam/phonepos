<aside class="sidebar no-print fixed inset-y-0 left-0 z-40 flex -translate-x-full flex-col bg-[#064e3b] text-emerald-50 lg:translate-x-0" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
    <div class="flex h-14 items-center gap-3 px-3">
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-sm font-bold text-emerald-600">Z</span>
        <div class="nav-label min-w-0">
            <p class="truncate text-sm font-semibold text-white">{{ $businessName }}</p>
            <p class="truncate text-[11px] text-emerald-200/70">Phone shop POS</p>
        </div>
    </div>
    <nav class="flex-1 space-y-0.5 overflow-y-auto px-2 pb-2" aria-label="Main">
        @foreach ($navItems as $item)
            @php $active = request()->routeIs(...explode('|', $item['active'])); @endphp
            <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}" @click="sidebarOpen = false" class="nav-link flex items-center gap-3 rounded-lg px-3 py-1.5 text-sm {{ $active ? 'bg-white/15 text-white' : 'text-emerald-100/80 hover:bg-white/10 hover:text-white' }}" @if($active) aria-current="page" @endif>
                <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0 {{ $active ? 'text-emerald-300' : '' }}" />
                <span class="nav-label truncate">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
    <button type="button" class="m-2 hidden items-center justify-center gap-2 rounded-lg px-2 py-2 text-xs text-slate-400 hover:bg-white/5 hover:text-white lg:flex" @click="toggleSidebar()" :aria-label="collapsed ? 'Expand menu' : 'Collapse menu'" :title="collapsed ? 'Expand menu' : 'Collapse menu'">
        <span x-show="!collapsed"><x-icon name="chevron-left" /></span>
        <span x-show="collapsed" x-cloak><x-icon name="chevron-right" /></span>
        <span class="nav-label">Collapse</span>
    </button>
</aside>
