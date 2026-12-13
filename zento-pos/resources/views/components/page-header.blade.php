@props(['title', 'subtitle' => null])
<div class="page-head">
    <div class="min-w-0">
        <h1>{{ $title }}</h1>
        @if ($subtitle)
            <p>{{ $subtitle }}</p>
        @endif
    </div>
    @if (! $slot->isEmpty())
        <div class="page-actions">{{ $slot }}</div>
    @endif
</div>
