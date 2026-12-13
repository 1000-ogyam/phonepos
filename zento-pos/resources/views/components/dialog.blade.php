@props(['title', 'show' => false, 'size' => 'max-w-xl', 'name' => null])

<div
    x-data="{ open: @js((bool) $show) }"
    x-init="if (open) document.body.classList.add('overflow-hidden'); $watch('open', value => document.body.classList.toggle('overflow-hidden', value))"
    x-on:keydown.escape.window="open = false"
    @if ($name) x-on:dialog-open.window="if ($event.detail === @js($name)) open = true" x-on:dialog-close.window="if ($event.detail === @js($name)) open = false" @endif
>
    @isset($trigger)
        {{ $trigger }}
    @endisset

    <template x-teleport="body">
        <div x-show="open" x-transition.opacity class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
            <div class="fixed inset-0 bg-[#064e3b]/40" @click="open = false"></div>
            <div class="relative mx-auto my-4 w-full {{ $size }} px-3 sm:my-8">
                <div class="dialog-sheet max-h-[calc(100vh-2rem)] overflow-y-auto rounded-xl bg-white p-4 shadow-xl sm:p-5" role="dialog" aria-modal="true" aria-label="{{ $title }}">
                    <div class="mb-4 flex items-start justify-between gap-3">
                        <h2 class="text-lg font-semibold text-slate-900">{{ $title }}</h2>
                        <button type="button" class="rounded-lg px-2 py-1 text-slate-400 hover:bg-slate-100" @click="open = false" aria-label="Close">✕</button>
                    </div>
                    {{ $slot }}
                </div>
            </div>
        </div>
    </template>
</div>
