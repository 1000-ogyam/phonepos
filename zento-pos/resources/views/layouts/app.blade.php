<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ProdeskPOS') · {{ $businessName ?? '1 Baron Phones' }}</title>
    @if (! empty($businessLogo))
        <link rel="icon" href="{{ $businessLogo }}">
        <link rel="apple-touch-icon" href="{{ $businessLogo }}">
    @endif
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:500,600,700|inter:400,500,600&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        if (localStorage.getItem('zento.sidebar') === 'true') {
            document.documentElement.classList.add('sidebar-collapsed');
        }
    </script>
</head>
<body class="h-full bg-[#eef1f5] text-slate-800 antialiased @yield('body-class')" style="font-family: 'Plus Jakarta Sans', Inter, system-ui, sans-serif" x-data="{ sidebarOpen: false, collapsed: document.documentElement.classList.contains('sidebar-collapsed'), toggleSidebar() { if (window.matchMedia('(max-width: 1023px)').matches) { this.sidebarOpen = !this.sidebarOpen; return; } this.collapsed = !this.collapsed; document.documentElement.classList.toggle('sidebar-collapsed', this.collapsed); localStorage.setItem('zento.sidebar', this.collapsed ? 'true' : 'false'); } }" @keydown.escape.window="sidebarOpen = false">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-3 focus:py-2">Skip to content</a>
    <div class="fixed inset-0 z-30 bg-[#0c2340]/50 lg:hidden" x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"></div>
    @include('partials.sidebar')
    <div class="shell-main min-h-screen">
        @include('partials.topbar')
        <main id="main">
            @isset($header)
                <div class="mb-6">{{ $header }}</div>
            @endisset
            @isset($slot)
                {{ $slot }}
            @endisset
            @yield('content')
        </main>
        @include('partials.footer')
    </div>
    @include('partials.flash')
    <script>
        document.addEventListener('submit', (event) => {
            const message = event.target?.dataset?.confirm;
            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
