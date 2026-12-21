@props(['name'])
@php
$paths = [
    'home' => 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5Z',
    'cart' => 'M4 5h2l1.2 9.2a1 1 0 0 0 1 .8h8.7a1 1 0 0 0 1-.8L19.5 8H7',
    'cube' => 'M12 3 4 7.5v9L12 21l8-4.5v-9L12 3Zm0 0v18M4 7.5l8 4.5 8-4.5',
    'archive' => 'M4 7h16v12H4V7Zm0 0 1.5-3h13L20 7M10 11h4',
    'menu' => 'M4 7h16M4 12h16M4 17h16',
    'users' => 'M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm6 1a2.5 2.5 0 1 0 0-5M4 19a5 5 0 0 1 10 0m2 0a4.5 4.5 0 0 1 4-4',
    'receipt' => 'M7 3h10v18l-2-1.5L13 21l-2-1.5L9 21l-2-1.5L5 21V3h2Zm2 5h6M9 11h6M9 15h4',
    'badge' => 'M12 3 5 6v5c0 4.2 2.8 7.4 7 9 4.2-1.6 7-4.8 7-9V6l-7-3Z',
    'chart' => 'M4 19V5M4 19h16M8 16v-5M12 16V8M16 16v-3',
    'truck' => 'M3 7h11v8H3V7Zm11 3h4l3 3v2h-7v-5ZM7 18a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm10 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z',
    'calendar' => 'M5 5h14v14H5V5Zm0 4h14M8 3v4M16 3v4',
    'trending' => 'M4 16l5-5 3 3 7-8M14 6h5v5',
    'wallet' => 'M4 7h16v11H4V7Zm12 5h4M4 7l2-3h10l2 3',
    'spark' => 'M12 3v4M12 17v4M4.9 6.5l2.8 2.8M16.3 14.7l2.8 2.8M3 12h4M17 12h4M4.9 17.5l2.8-2.8M16.3 9.3l2.8-2.8',
    'phone' => 'M8 3h8v18H8V3Zm4 15h.01',
    'search' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14Zm5-2 4 4',
    'store' => 'M4 10h16v9H4v-9ZM3 10l2-6h14l2 6M9 19v-5h6v5',
    'warehouse' => 'M3 10 12 4l9 6v9H3v-9Zm6 9v-5h6v5',
    'bag' => 'M6 8h12l-1 12H7L6 8Zm3 0V7a3 3 0 0 1 6 0v1',
    'clock' => 'M12 7v5l3 2M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z',
    'cog' => 'M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM4 12h2M18 12h2M12 4v2M12 18v2M6.3 6.3l1.4 1.4M16.3 16.3l1.4 1.4M17.7 6.3l-1.4 1.4M7.7 16.3l-1.4 1.4',
    'chevron-left' => 'M15 6 9 12l6 6',
    'chevron-right' => 'M9 6l6 6-6 6',
    'grid' => 'M4 4h7v7H4V4Zm9 0h7v7h-7V4ZM4 13h7v7H4v-7Zm9 0h7v7h-7v-7',
    'list' => 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01',
    'book' => 'M5 4h9a4 4 0 0 1 4 4v12H8a3 3 0 0 0-3 3V4Zm0 16a3 3 0 0 1 3-3h10',
];
$path = $paths[$name] ?? $paths['cube'];
@endphp
<svg {{ $attributes->merge(['class' => 'h-5 w-5']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="{{ $path }}" />
</svg>
