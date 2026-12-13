<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $businessName ?? '1 Baron Phones' }} · ProdeskPOS</title>
    @if (! empty($businessLogo))
        <link rel="icon" href="{{ $businessLogo }}">
        <link rel="apple-touch-icon" href="{{ $businessLogo }}">
    @endif
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:500,600,700|inter:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-white font-sans text-slate-900 antialiased" style="font-family: 'Plus Jakarta Sans', Inter, system-ui, sans-serif">
    <div class="min-h-screen lg:grid lg:grid-cols-2">
        <aside class="relative hidden overflow-hidden bg-emerald-700 lg:flex lg:flex-col lg:justify-between" style="background-image: linear-gradient(160deg, #34d399 0%, #059669 46%, #064e3b 100%)">
            <div class="pointer-events-none absolute -left-16 top-24 h-48 w-48 rounded-full bg-white/10"></div>
            <div class="pointer-events-none absolute bottom-28 right-8 h-28 w-28 rounded-full bg-white/10"></div>
            <div class="pointer-events-none absolute right-24 top-16 h-16 w-16 rounded-full bg-white/10"></div>

            <a href="{{ route('login') }}" class="relative z-10 flex items-center gap-2 px-8 pt-8 text-white">
                @if (! empty($businessLogo))
                    <img src="{{ $businessLogo }}" alt="" class="h-9 w-9 rounded-xl bg-white object-cover">
                @else
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-sm font-bold text-emerald-600">P</span>
                @endif
                <span class="text-lg font-semibold tracking-tight">ProdeskPOS</span>
            </a>

            <div class="relative z-10 mx-auto w-full max-w-sm px-8">
                <div class="rounded-[28px] bg-white/15 p-3 ring-1 ring-white/30">
                    <div class="rounded-[22px] bg-gradient-to-b from-emerald-200 to-emerald-500 px-7 py-8 text-emerald-950">
                        <p class="text-3xl font-bold leading-tight tracking-tight">Sell<br>smarter</p>
                        <span class="mt-4 inline-flex rounded-md bg-yellow-300 px-3 py-1 text-sm font-semibold text-emerald-950">Every IMEI counted</span>
                        <div class="mt-8 rounded-2xl bg-emerald-950/90 p-4 text-white shadow-lg">
                            <div class="flex items-center justify-between text-xs text-emerald-200">
                                <span>Today</span>
                                <span class="rounded bg-emerald-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">ProdeskPOS</span>
                            </div>
                            <p class="mt-2 text-lg font-semibold">GH₵ 4,485</p>
                            <div class="mt-3 space-y-1.5">
                                <div class="h-1.5 w-full rounded-full bg-white/20"><div class="h-1.5 w-4/5 rounded-full bg-emerald-400"></div></div>
                                <div class="h-1.5 w-full rounded-full bg-white/20"><div class="h-1.5 w-3/5 rounded-full bg-yellow-300"></div></div>
                                <div class="h-1.5 w-full rounded-full bg-white/20"><div class="h-1.5 w-2/5 rounded-full bg-white/80"></div></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="relative z-10 px-8 pb-10 text-white">
                <p class="text-lg font-semibold">Sales, stock, and every IMEI in one place.</p>
                <p class="mt-1 text-sm text-emerald-50/90">Sign in to pick up where you left off.</p>
            </div>
        </aside>

        <main class="flex min-h-screen flex-col">
            <header class="flex items-center justify-between gap-3 px-5 py-4 sm:px-8">
                <a href="{{ route('login') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-slate-800 lg:invisible">
                    @if (! empty($businessLogo))
                        <img src="{{ $businessLogo }}" alt="" class="h-8 w-8 rounded-lg object-cover">
                    @else
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 text-xs font-bold text-white">P</span>
                    @endif
                    <span class="font-semibold text-slate-900">ProdeskPOS</span>
                </a>
                <a href="https://prodesk24.com" class="text-sm text-slate-500 hover:text-emerald-700" target="_blank" rel="noopener">Powered by <span class="font-semibold text-emerald-700">prodesk24</span></a>
            </header>
            <div class="flex flex-1 items-start justify-center px-5 pb-10 pt-4 sm:px-8 lg:items-center lg:pt-0">
                <div class="w-full max-w-[420px]">
                    {{ $slot }}
                </div>
            </div>
        </main>
    </div>
    @if (session('error'))
        <div class="fixed right-4 top-4 z-50 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800 ring-1 ring-rose-200">{{ session('error') }}</div>
    @endif
</body>
</html>
