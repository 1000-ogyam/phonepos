@props(['title', 'show' => false, 'size' => 'max-w-md', 'name' => null])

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
        <div x-show="open" x-transition.opacity.duration.120ms class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
            <div class="dialog-backdrop fixed inset-0" @click="open = false"></div>
            <div class="relative mx-auto my-3 w-full {{ $size }} px-3 sm:my-5">
                <div class="dialog-sheet" role="dialog" aria-modal="true" aria-label="{{ $title }}">
                    <div class="dialog-head">
                        <h2>{{ $title }}</h2>
                        <button type="button" class="dialog-close" @click="open = false" aria-label="Close">×</button>
                    </div>
                    <div class="dialog-body">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
