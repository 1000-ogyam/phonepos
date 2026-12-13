<form method="GET" data-live class="mb-4 flex flex-wrap items-end gap-2">
    <label class="text-sm">From <input type="date" name="from" value="{{ $from->toDateString() }}" class="mt-1 block rounded-lg border-slate-300 text-sm"></label>
    <label class="text-sm">To <input type="date" name="to" value="{{ $to->toDateString() }}" class="mt-1 block rounded-lg border-slate-300 text-sm"></label>
    <button class="btn-secondary">Apply</button>
    <a class="btn-secondary" href="{{ route('reports.export', ['type' => $export, 'format' => 'csv', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">CSV</a>
    <a class="btn-primary" href="{{ route('reports.export', ['type' => $export, 'format' => 'pdf', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">PDF</a>
</form>
