@extends('layouts.app')
@section('title', 'AI Insights')
@section('content')
    <x-page-header title="AI Insights" subtitle="Rule-based checks for now. The same screen can later call a language model without changing the pages." />
    <div class="grid gap-4">
        @foreach ($insights as $insight)
            <x-card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold">{{ $insight->title }}</h2>
                        <p class="mt-1 text-sm text-slate-600">{{ $insight->body }}</p>
                    </div>
                    <x-badge :tone="$insight->tone">{{ ucfirst($insight->tone) }}</x-badge>
                </div>
                @if ($insight->url)
                    <a href="{{ $insight->url }}" class="mt-3 inline-block text-sm text-emerald-700">Open</a>
                @endif
            </x-card>
        @endforeach
    </div>
@endsection
