@if (session('success') || session('error') || session('status'))
    <div
        x-data="{ show: true }"
        x-show="show"
        x-init="setTimeout(() => show = false, 4500)"
        x-cloak
        class="fixed right-4 top-4 z-50 max-w-sm"
        role="status"
    >
        <div class="rounded-xl px-4 py-3 text-sm shadow-lg ring-1 {{ session('error') ? 'bg-rose-50 text-rose-800 ring-rose-200' : 'bg-navy-50 text-navy-900 ring-navy-200' }}">
            {{ session('success') ?? session('error') ?? session('status') }}
        </div>
    </div>
@endif
