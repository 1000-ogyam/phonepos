@extends('layouts.app')
@section('title', 'AI Insights')
@section('content')
    <x-page-header title="AI Insights" subtitle="Ask about sales, stock, expenses, dealers, or anything else recorded in the shop." />

    <form method="GET" action="{{ route('insights.index') }}" class="mb-3 flex flex-col gap-2 sm:flex-row">
        <label class="sr-only" for="ask">Ask about the shop</label>
        <input id="ask" name="q" value="{{ $question }}" placeholder="Ask anything. Try “total sales for the week”" class="w-full rounded-lg border-slate-200 text-sm">
        <button class="btn-primary">Ask</button>
    </form>
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($prompts as $prompt)
            <a href="{{ route('insights.index', ['q' => $prompt]) }}" class="rounded-full bg-white px-3 py-1 text-xs font-medium text-emerald-800 ring-1 ring-emerald-200">{{ $prompt }}</a>
        @endforeach
    </div>

    @if ($answer)
        <x-card class="mb-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">You asked</p>
            <p class="mt-1 text-sm text-slate-500">{{ $answer['question'] }}</p>
            <p class="mt-3 text-base font-medium leading-relaxed text-slate-900">{{ $answer['answer'] }}</p>
            @if ($answer['lines'] !== [])
                <ul class="mt-3 space-y-1 text-sm text-slate-600">
                    @foreach ($answer['lines'] as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ul>
            @endif
            @if ($answer['url'])
                <a href="{{ $answer['url'] }}" class="mt-3 inline-block text-sm font-semibold text-emerald-700">Open the records</a>
            @endif
        </x-card>
    @endif

    <div class="grid gap-3">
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
                    <a href="{{ $insight->url }}" class="mt-3 inline-block text-sm font-semibold text-emerald-700">Open</a>
                @endif
            </x-card>
        @endforeach
    </div>
@endsection
