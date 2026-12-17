@extends('layouts.app')
@section('title', 'Inventory')
@section('content')
    @php
        $categoryName = $categories->firstWhere('id', $categoryId)?->name;
        $query = fn (array $extra = []) => array_filter(array_merge(['q' => $search, 'filter' => $filter, 'category' => $categoryId], $extra), fn ($value) => $value !== null && $value !== '');
    @endphp
    <x-page-header title="Inventory" subtitle="Stock levels and movement history">
        @if (auth()->user()->hasPermission('inventory.manage'))
            <x-dialog title="Record Movement" name="stock-in" :show="old('_modal') === 'stock-in'" size="max-w-3xl">
                <x-slot:trigger>
                    <button type="button" class="btn-primary" @click="open = true">Record Movement</button>
                </x-slot:trigger>
                @include('inventory.partials.stock-in', ['inDialog' => true])
            </x-dialog>
            <x-dialog title="Adjust quantity" name="adjust" :show="old('_modal') === 'adjust'">
                <x-slot:trigger>
                    <button type="button" class="btn-secondary" @click="open = true">Adjust</button>
                </x-slot:trigger>
                @include('inventory.partials.adjust', ['inDialog' => true])
            </x-dialog>
        @endif
        <a href="{{ route('inventory.purchases') }}" class="btn-secondary">Purchases</a>
        @if (auth()->user()->hasPermission('suppliers.view'))
            <a href="{{ route('suppliers.index') }}" class="btn-secondary">Suppliers</a>
        @endif
        <a href="{{ route('inventory.units') }}" class="btn-secondary">IMEI units</a>
        @include('exchange.actions', ['type' => 'inventory', 'label' => 'inventory'])
    </x-page-header>

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($categories as $category)
            <a href="{{ route('inventory.index', $query(['category' => $category->id, 'filter' => null])) }}" class="{{ $categoryId === $category->id ? 'btn-primary' : 'btn-secondary' }}">{{ $category->name }}</a>
        @endforeach
        <a href="{{ route('inventory.index', $query(['category' => null, 'filter' => null])) }}" class="{{ $categoryId ? 'btn-secondary' : 'btn-primary' }}">All</a>
    </div>

    <div class="mb-3 grid gap-3 sm:grid-cols-3">
        <x-card>
            <p class="text-sm text-slate-500">Total Stocked{{ $categoryName ? ' ('.$categoryName.')' : '' }}</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ $totalUnits }}</p>
            <p class="mt-1 text-xs text-slate-400">Remaining plus sold</p>
        </x-card>
        <x-card>
            <p class="text-sm text-slate-500">Total Sold</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ $soldUnits }}</p>
            <p class="mt-1 text-xs text-slate-400">All time</p>
        </x-card>
        <x-card>
            <p class="text-sm text-slate-500">Remaining Stock</p>
            <p class="mt-1 text-2xl font-bold tracking-tight text-emerald-600">{{ $unitsOnHand }}</p>
            <p class="mt-1 text-xs text-slate-400">Available now</p>
        </x-card>
    </div>
    <div class="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-card>
            <p class="text-sm text-slate-500">Stock Value (Cost)</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ money($stockValue) }}</p>
        </x-card>
        <x-card>
            <p class="text-sm text-slate-500">Stock Value (Retail)</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ money($retailValue) }}</p>
        </x-card>
        <a href="{{ route('inventory.index', $query(['filter' => 'low'])) }}" class="rounded-xl bg-white p-4 ring-1 {{ $lowCount > 0 ? 'text-amber-800 ring-amber-200' : 'ring-slate-200/80' }}">
            <p class="text-sm text-slate-500">Low Stock Items</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ $lowCount }}</p>
        </a>
        <a href="{{ route('inventory.index', $query(['filter' => 'out'])) }}" class="rounded-xl bg-white p-4 ring-1 {{ $outCount > 0 ? 'text-rose-800 ring-rose-200' : 'ring-slate-200/80' }}">
            <p class="text-sm text-slate-500">Out of Stock</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ $outCount }}</p>
        </a>
    </div>

    @include('inventory.partials.section-tabs', ['section' => 'levels'])

    <form method="GET" data-live class="mb-4 flex flex-wrap gap-2">
        <input type="hidden" name="category" value="{{ $categoryId }}">
        <input type="hidden" name="filter" value="{{ $filter }}">
        <input name="q" value="{{ $search }}" placeholder="Product, SKU, or category" class="rounded-lg border-slate-300 text-sm">
    </form>
    <x-card class="overflow-x-auto p-0">
        <table class="shop-table">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th>Product</th>
                <th>Category</th>
                @if ($needsBranch)
                    <th>Branch</th>
                @endif
                <th class="num">Started with</th>
                <th class="num">Sold</th>
                <th class="num">Stock</th>
                <th>Status</th>
                <th class="actions">History</th>
            </tr></thead>
            <tbody>
                @forelse ($levels as $row)
                    <tr>
                        <td><a href="{{ route('products.show', $row->product) }}" class="font-medium">{{ $row->product->name }}</a></td>
                        <td>{{ $row->product->category?->name ?? '—' }}</td>
                        @if ($needsBranch)
                            <td>{{ $row->branch->name }}</td>
                        @endif
                        <td class="num">{{ $row->qty + $row->sold }}</td>
                        <td class="num">{{ $row->sold }}</td>
                        <td class="num">{{ $row->qty }}</td>
                        <td>
                            @if ($row->qty <= 0)
                                <x-badge tone="danger">Out of Stock</x-badge>
                            @elseif ($row->low)
                                <x-badge tone="amber">Low Stock</x-badge>
                            @else
                                <x-badge tone="green">In Stock</x-badge>
                            @endif
                        </td>
                        <td class="actions">
                            <a href="{{ route('inventory.movements', array_filter(['product' => $row->product->id, 'branch' => $needsBranch ? $row->branch->id : null])) }}" class="text-navy-800">History</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $needsBranch ? 8 : 7 }}" class="empty">No stock rows.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $levels->links() }}</div>
@endsection
