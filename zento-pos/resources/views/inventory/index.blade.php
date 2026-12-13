@extends('layouts.app')
@section('title', 'Inventory')
@section('content')
    <x-page-header title="Inventory" subtitle="Stock is the sum of movements, so a sale or transfer cannot silently overwrite a count.">
        @if (auth()->user()->hasPermission('inventory.manage'))
            <x-dialog title="Stock in" name="stock-in" :show="old('_modal') === 'stock-in'" size="max-w-3xl">
                <x-slot:trigger>
                    <button type="button" class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm font-medium text-white" @click="open = true">Stock in</button>
                </x-slot:trigger>
                @include('inventory.partials.stock-in', ['inDialog' => true])
            </x-dialog>
            <x-dialog title="Adjust quantity" name="adjust" :show="old('_modal') === 'adjust'">
                <x-slot:trigger>
                    <button type="button" class="rounded-lg bg-white px-4 py-2 text-sm ring-1 ring-slate-300" @click="open = true">Adjust</button>
                </x-slot:trigger>
                @include('inventory.partials.adjust', ['inDialog' => true])
            </x-dialog>
        @endif
        <a href="{{ route('inventory.movements') }}" class="rounded-lg bg-white px-4 py-2 text-sm ring-1 ring-slate-300">Movements</a>
        <a href="{{ route('inventory.purchases') }}" class="rounded-lg bg-white px-4 py-2 text-sm ring-1 ring-slate-300">Receipts</a>
        <a href="{{ route('inventory.units') }}" class="rounded-lg bg-white px-4 py-2 text-sm ring-1 ring-slate-300">IMEI units</a>
    </x-page-header>
    <div class="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-card>
            <p class="text-sm text-slate-500">Units on hand</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ $unitsOnHand }}</p>
        </x-card>
        <x-card>
            <p class="text-sm text-slate-500">Stock value</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ money($stockValue) }}</p>
            <p class="mt-1 text-xs text-slate-400">At last cost</p>
        </x-card>
        <a href="{{ route('inventory.index', ['filter' => 'low']) }}" class="rounded-xl bg-white p-4 ring-1 {{ $lowCount > 0 ? 'text-amber-800 ring-amber-200' : 'ring-slate-200/80' }}">
            <p class="text-sm text-slate-500">Low stock</p>
            <p class="mt-1 text-2xl font-bold tracking-tight">{{ $lowCount }}</p>
            <p class="mt-1 text-xs text-slate-400">At or below reorder</p>
        </a>
    </div>
    <form method="GET" data-live class="mb-4 flex flex-wrap gap-2">
        <input name="q" value="{{ $search }}" placeholder="Product or SKU" class="rounded-lg border-slate-300 text-sm">
        <select name="filter" class="rounded-lg border-slate-300 text-sm" onchange="this.form.submit()">
            <option value="">All levels</option>
            <option value="low" @selected($filter === 'low')>Low stock</option>
        </select>
        <button class="rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-300">Filter</button>
    </form>
    <x-card class="overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-4 py-3">Product</th><th class="px-4 py-3">Branch</th><th class="px-4 py-3">On hand</th><th class="px-4 py-3">Value</th><th class="px-4 py-3">Reorder</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody>
                @forelse ($levels as $row)
                    <tr class="border-t">
                        <td class="px-4 py-3"><a href="{{ route('products.show', $row->product) }}" class="font-medium">{{ $row->product->name }}</a> <span class="text-slate-400">{{ $row->product->sku }}</span></td>
                        <td class="px-4 py-3">{{ $row->branch->name }}</td>
                        <td class="px-4 py-3">{{ $row->qty }}</td>
                        <td class="px-4 py-3">{{ $row->qty > 0 ? money($row->qty * (float) $row->product->cost_price) : '—' }}</td>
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
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No stock rows.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $levels->links() }}</div>
@endsection
