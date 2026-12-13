<form method="GET" data-live class="mb-4 flex flex-wrap items-end gap-2">
    <label class="text-sm">From <input type="date" name="from" value="{{ $from->toDateString() }}" class="mt-1 block rounded-lg border-slate-300 text-sm"></label>
    <label class="text-sm">To <input type="date" name="to" value="{{ $to->toDateString() }}" class="mt-1 block rounded-lg border-slate-300 text-sm"></label>
    <button class="rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-300">Apply</button>
    <a class="rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-300" href="{{ route('reports.export', ['type' => $export, 'format' => 'csv', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">CSV</a>
    <a class="rounded-lg bg-[#0B1F33] px-3 py-2 text-sm text-white" href="{{ route('reports.export', ['type' => $export, 'format' => 'pdf', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">PDF</a>
</form>
