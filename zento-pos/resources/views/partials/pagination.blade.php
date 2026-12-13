@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex flex-wrap items-center justify-between gap-2 text-sm">
        <p class="text-slate-500">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}</p>
        <div class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="rounded-md px-2 py-1 text-slate-300">Prev</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-md px-2 py-1 text-slate-700 ring-1 ring-slate-200 hover:bg-white">Prev</a>
            @endif
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-1 text-slate-400">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="rounded-md bg-emerald-600 px-2 py-1 text-white" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="rounded-md px-2 py-1 text-slate-700 ring-1 ring-slate-200 hover:bg-white">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-md px-2 py-1 text-slate-700 ring-1 ring-slate-200 hover:bg-white">Next</a>
            @else
                <span class="rounded-md px-2 py-1 text-slate-300">Next</span>
            @endif
        </div>
    </nav>
@endif
