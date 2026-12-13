@extends('layouts.app')
@section('title', 'Activity')
@section('content')
    <x-page-header title="Activity" subtitle="Who changed a sale, a price, stock, or signed in." />
    <form method="GET" data-live class="mb-4 flex flex-wrap gap-2">
        <select name="user" class="rounded-lg border-slate-300 text-sm">
            <option value="">All staff</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected(($filters['user'] ?? '') == $user->id)>{{ $user->name }}</option>
            @endforeach
        </select>
        <select name="branch" class="rounded-lg border-slate-300 text-sm">
            <option value="">All branches</option>
            @foreach ($branches as $branch)
                <option value="{{ $branch->id }}" @selected(($filters['branch'] ?? '') == $branch->id)>{{ $branch->name }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="rounded-lg border-slate-300 text-sm">
        <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="rounded-lg border-slate-300 text-sm">
        <button class="rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-300">Filter</button>
    </form>
    <x-card>
        <ul class="divide-y">
            @forelse ($logs as $log)
                <li class="py-3">
                    <p class="text-sm text-slate-800">{{ $log->description }}</p>
                    <p class="text-xs text-slate-500">{{ $log->user?->name ?? 'System' }} · {{ $log->branch?->name ?? 'All' }} · {{ local_dt($log->created_at) }} · {{ $log->action }}</p>
                </li>
            @empty
                <li class="py-6 text-sm text-slate-500">No activity for this filter.</li>
            @endforelse
        </ul>
    </x-card>
    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
