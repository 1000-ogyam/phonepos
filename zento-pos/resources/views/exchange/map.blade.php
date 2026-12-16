@extends('layouts.app')
@section('title', 'Match columns')
@section('content')
    <x-page-header title="Match the columns" subtitle="The file does not use the shop’s column names. Choose what each one means, then import." />
    @if ($errors->any())
        <p class="mb-4 text-sm text-rose-700">{{ $errors->first() }}</p>
    @endif
    <form method="POST" action="{{ route($type.'.import.commit', $token) }}" class="panel max-w-3xl space-y-4">
        @csrf
        <p class="text-sm text-slate-600">Required fields are marked. Leave a column on Ignore when the shop does not need it.</p>
        @foreach ($sheet['headers'] as $index => $header)
            <div class="grid items-start gap-2 border-t border-slate-100 pt-3 sm:grid-cols-[1fr_16rem]">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-800">{{ $header !== '' ? $header : 'Column '.($index + 1) }}</p>
                    @foreach ($sheet['rows'] as $row)
                        @if (trim((string) ($row[$index] ?? '')) !== '')
                            <p class="truncate text-xs text-slate-500">{{ $row[$index] }}</p>
                        @endif
                    @endforeach
                </div>
                <select name="map[{{ $index }}]" class="rounded-lg border-slate-300 text-sm">
                    <option value="">Ignore</option>
                    @foreach ($fields as $key => $field)
                        <option value="{{ $key }}" @selected(($sheet['suggested'][$index] ?? null) === $key)>
                            {{ $field['label'] }}{{ $field['required'] ? ' *' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <div class="flex justify-end gap-2">
            <a href="{{ route($type.'.index') }}" class="btn-secondary">Cancel</a>
            <button class="btn-primary">Import</button>
        </div>
    </form>
@endsection
