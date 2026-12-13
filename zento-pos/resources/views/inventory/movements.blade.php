@extends('layouts.app')
@section('title', 'Stock movements')
@section('content')
    <x-page-header title="Stock movements" subtitle="Every receipt, sale, adjustment, transfer, and dealer movement that changed stock.">
        <a href="{{ route('inventory.index') }}" class="rounded-lg bg-white px-4 py-2 text-sm ring-1 ring-slate-300">Stock levels</a>
        <a href="{{ route('inventory.purchases') }}" class="rounded-lg bg-white px-4 py-2 text-sm ring-1 ring-slate-300">Stock in receipts</a>
    </x-page-header>

    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        <x-card>
            <p class="text-sm text-slate-500">Movements</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ (int) $totals->movement_count }}</p>
        </x-card>
        <x-card>
            <p class="text-sm text-slate-500">Units in</p>
            <p class="mt-1 text-2xl font-bold tracking-tight text-emerald-700">{{ (int) $totals->qty_in }}</p>
        </x-card>
        <x-card>
            <p class="text-sm text-slate-500">Units out</p>
            <p class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ (int) $totals->qty_out }}</p>
        </x-card>
    </div>

    <form method="GET" data-live class="mb-4 flex flex-wrap gap-2">
        <input name="q" value="{{ $search }}" placeholder="Name, SKU, or IMEI" class="rounded-lg border-slate-300 text-sm">
        <select name="product" class="rounded-lg border-slate-300 text-sm">
            <option value="">All products</option>
            @foreach ($products as $product)
                <option value="{{ $product->id }}" @selected($productId === $product->id)>{{ $product->name }}</option>
            @endforeach
        </select>
        <select name="type" class="rounded-lg border-slate-300 text-sm">
            <option value="">All types</option>
            @foreach (\App\Models\StockMovement::TYPES as $key => $label)
                <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
            @endforeach
        </select>
        @if ($branches->isNotEmpty())
            <select name="branch" class="rounded-lg border-slate-300 text-sm">
                <option value="">All shops</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected($branchFilter === $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        @endif
        <input type="date" name="from" value="{{ $from }}" class="rounded-lg border-slate-300 text-sm">
        <input type="date" name="to" value="{{ $to }}" class="rounded-lg border-slate-300 text-sm">
    </form>

    @include('inventory.partials.movements-table', ['movements' => $movements])
    <div class="mt-4">{{ $movements->links() }}</div>
@endsection
