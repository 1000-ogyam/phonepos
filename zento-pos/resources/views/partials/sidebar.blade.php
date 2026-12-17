<aside class="sidebar no-print fixed inset-y-0 left-0 z-40 flex -translate-x-full flex-col text-slate-100 lg:translate-x-0" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
    <div class="sidebar-brand">
        @if (! empty($businessLogo))
            <img src="{{ $businessLogo }}" alt="" class="sidebar-logo">
        @else
            <span class="sidebar-mark">P</span>
        @endif
        <div class="nav-label min-w-0">
            <p class="truncate text-sm font-semibold text-white">{{ $businessName }}</p>
            <p class="truncate text-[11px] text-navy-100/70">ProdeskPOS</p>
        </div>
    </div>
    <nav id="sidebar-nav" class="flex-1 space-y-0.5 overflow-y-auto px-2 py-3" aria-label="Main">
        @foreach ($navItems as $item)
            @php $active = request()->routeIs(...explode('|', $item['active'])); @endphp
            <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}" @click="sidebarOpen = false" class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 text-sm {{ $active ? 'is-active text-white' : 'text-navy-100/80' }}" @if($active) aria-current="page" @endif>
                <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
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
<script>
    (function () {
        var nav = document.getElementById('sidebar-nav');
        if (!nav) return;
        var saved = sessionStorage.getItem('zento.navScroll');
        if (saved) nav.scrollTop = Number(saved);
        var current = nav.querySelector('[aria-current="page"]');
        if (current) {
            var navBox = nav.getBoundingClientRect();
            var itemBox = current.getBoundingClientRect();
            if (itemBox.top < navBox.top + 8) {
                nav.scrollTop -= navBox.top + 8 - itemBox.top;
            } else if (itemBox.bottom > navBox.bottom - 8) {
                nav.scrollTop += itemBox.bottom - (navBox.bottom - 8);
            }
        }
        nav.addEventListener('scroll', function () {
            sessionStorage.setItem('zento.navScroll', String(nav.scrollTop));
        }, { passive: true });
    })();
</script>
