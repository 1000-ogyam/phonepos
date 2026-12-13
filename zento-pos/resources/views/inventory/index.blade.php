@extends('layouts.app')
@section('title', 'Inventory')
@section('content')
    <x-page-header title="Inventory" subtitle="Stock is the sum of movements, so a sale or transfer cannot silently overwrite a count.">
        @if (auth()->user()->hasPermission('inventory.manage'))
            <x-dialog title="Stock in" name="stock-in" :show="old('_modal') === 'stock-in'" size="max-w-3xl">
                <x-slot:trigger>
                    <button type="button" class="btn-primary" @click="open = true">Stock in</button>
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
        <a href="{{ route('inventory.movements') }}" class="btn-secondary">Movements</a>
        <a href="{{ route('inventory.purchases') }}" class="btn-secondary">Receipts</a>
        <a href="{{ route('inventory.units') }}" class="btn-secondary">IMEI units</a>
    </x-page-header>
    <div class="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-card>
            <p class="text-sm text-slate-500">On hand</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ $unitsOnHand }}</p>
            <p class="mt-1 text-xs text-slate-400">Unsold units in the shop</p>
        </x-card>
        <x-card>
            <p class="text-sm text-slate-500">Sold</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ $soldUnits }}</p>
            <p class="mt-1 text-xs text-slate-400">Units already sold</p>
        </x-card>
        <x-card>
            <p class="text-sm text-slate-500">Total stock</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ $totalUnits }}</p>
            <p class="mt-1 text-xs text-slate-400">Sold plus still on hand</p>
        </x-card>
        <x-card>
            <p class="text-sm text-slate-500">Stock value (cost)</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ money($stockValue) }}</p>
            <p class="mt-1 text-xs text-slate-400">On hand at last cost</p>
        </x-card>
        <x-card>
            <p class="text-sm text-slate-500">Stock value (retail)</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ money($retailValue) }}</p>
            <p class="mt-1 text-xs text-slate-400">On hand at selling price</p>
        </x-card>
        <a href="{{ route('inventory.index', array_filter(['filter' => 'low', 'category' => $categoryId, 'q' => $search])) }}" class="rounded-xl bg-white p-4 ring-1 {{ $lowCount > 0 ? 'text-amber-800 ring-amber-200' : 'ring-slate-200/80' }}">
            <p class="text-sm text-slate-500">Low stock</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ $lowCount }}</p>
            <p class="mt-1 text-xs text-slate-400">Above zero, at or below reorder</p>
        </a>
        <a href="{{ route('inventory.index', array_filter(['filter' => 'out', 'category' => $categoryId, 'q' => $search])) }}" class="rounded-xl bg-white p-4 ring-1 {{ $outCount > 0 ? 'text-rose-800 ring-rose-200' : 'ring-slate-200/80' }}">
            <p class="text-sm text-slate-500">Out of stock</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ $outCount }}</p>
            <p class="mt-1 text-xs text-slate-400">Nothing left to sell</p>
        </a>
    </div>
    <form method="GET" data-live class="mb-4 flex flex-wrap gap-2">
        <input name="q" value="{{ $search }}" placeholder="Product, SKU, or category" class="rounded-lg border-slate-300 text-sm">
        <select name="category" class="rounded-lg border-slate-300 text-sm">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <select name="filter" class="rounded-lg border-slate-300 text-sm">
            <option value="">All levels</option>
            <option value="low" @selected($filter === 'low')>Low stock</option>
            <option value="out" @selected($filter === 'out')>Out of stock</option>
        </select>
        <button class="btn-secondary">Filter</button>
    </form>
    <x-card class="overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-4 py-3">Product</th><th class="px-4 py-3">Category</th><th class="px-4 py-3">Branch</th><th class="px-4 py-3">On hand</th><th class="px-4 py-3">Sold</th><th class="px-4 py-3">Cost value</th><th class="px-4 py-3">Retail value</th><th class="px-4 py-3">Reorder</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody>
                @forelse ($levels as $row)
                    <tr class="border-t">
                        <td class="px-4 py-3"><a href="{{ route('products.show', $row->product) }}" class="font-medium">{{ $row->product->name }}</a> <span class="text-slate-400">{{ $row->product->sku }}</span></td>
                        <td class="px-4 py-3">{{ $row->product->category?->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $row->branch->name }}</td>
                        <td class="px-4 py-3">{{ $row->qty }}</td>
                        <td class="px-4 py-3">{{ $row->sold }}</td>
                        <td class="px-4 py-3">{{ $row->qty > 0 ? money($row->qty * (float) $row->product->cost_price) : '—' }}</td>
                        <td class="px-4 py-3">{{ $row->qty > 0 ? money($row->qty * (float) $row->product->selling_price) : '—' }}</td>
                        <td class="px-4 py-3">{{ $row->product->reorder_level }}</td>
                        <td class="px-4 py-3">
                            @if ($row->qty <= 0)
                                <x-badge tone="slate">Out</x-badge>
                            @elseif ($row->low)
                                <x-badge tone="amber">Low stock</x-badge>
                            @else
                                <x-badge tone="green">In stock</x-badge>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('inventory.movements', array_filter(['product' => $row->product->id, 'branch' => auth()->user()->isOwner() && ! \App\Support\BranchContext::id() ? $row->branch->id : null])) }}" class="text-sm text-emerald-700">History</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-4 py-8 text-center text-slate-500">No stock rows.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $levels->links() }}</div>
@endsection
