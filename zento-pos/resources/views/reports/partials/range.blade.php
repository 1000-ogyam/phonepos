@php
    $exportQuery = array_filter([
        'type' => $export,
        'from' => $from->toDateString(),
        'to' => $to->toDateString(),
        'category' => $categoryId ?? null,
    ]);
@endphp
<form method="GET" data-live class="mb-4 flex flex-wrap items-end gap-2">
    <label class="text-sm">From <input type="date" name="from" value="{{ $from->toDateString() }}" class="mt-1 block rounded-lg border-slate-300 text-sm"></label>
    <label class="text-sm">To <input type="date" name="to" value="{{ $to->toDateString() }}" class="mt-1 block rounded-lg border-slate-300 text-sm"></label>
    @isset($categories)
        <label class="text-sm">Category
            <select name="category" class="mt-1 block rounded-lg border-slate-300 text-sm">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(($categoryId ?? null) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
    @endisset
    <button class="btn-secondary">Apply</button>
    <a class="btn-secondary" href="{{ route('reports.export', ['format' => 'csv'] + $exportQuery) }}">CSV</a>
    <a class="btn-primary" href="{{ route('reports.export', ['format' => 'pdf'] + $exportQuery) }}">PDF</a>
</form>
