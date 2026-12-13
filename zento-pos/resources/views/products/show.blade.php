@extends('layouts.app')
@section('title', $product->name)
@section('content')
    <x-page-header :title="$product->name" :subtitle="trim(($product->brand?->name.' '.$product->model).' · '.$product->sku)">
        @if (auth()->user()->hasPermission('products.manage'))
            <x-dialog title="Edit {{ $product->name }}" name="product-{{ $product->id }}" :show="old('_modal') === 'product-'.$product->id" size="max-w-3xl">
                <x-slot:trigger>
                    <button type="button" class="rounded-lg bg-white px-4 py-2 text-sm ring-1 ring-slate-300" @click="open = true">Edit</button>
                </x-slot:trigger>
                @include('products.partials.fields', [
                    'modal' => 'product-'.$product->id,
                    'inDialog' => true,
                ])
            </x-dialog>
            <form method="POST" action="{{ route('products.destroy', $product) }}" data-confirm="Delete this product?">
                @csrf @method('DELETE')
                <button class="rounded-lg px-4 py-2 text-sm text-rose-700 ring-1 ring-rose-200">Delete</button>
            </form>
        @endif
    </x-page-header>
    <div class="grid gap-4 lg:grid-cols-3">
        <x-card>
            @if ($product->image)
                <img src="{{ asset('storage/'.$product->image) }}" alt="" class="mb-3 h-40 w-full rounded-lg object-cover">
            @endif
            <p class="text-sm text-slate-500">Selling price</p>
            <p class="text-2xl font-semibold">{{ money($product->selling_price) }}</p>
            <p class="mt-2 text-sm">Cost {{ money($product->cost_price) }} · On hand here {{ $onHand }}</p>
            <p class="mt-2 text-sm">{{ $product->tracksImei() ? 'IMEI tracked' : 'Quantity tracked' }} · Reorder at {{ $product->reorder_level }}</p>
            <div class="mt-2">
                @if ($product->is_active)
                    <x-badge tone="green">Active</x-badge>
                @else
                    <x-badge tone="slate">Inactive</x-badge>
                @endif
            </div>
        </x-card>
        <x-card class="lg:col-span-2">
            <h2 class="text-sm font-medium">Stock by branch</h2>
            <ul class="mt-3 divide-y text-sm">
                @forelse ($byBranch as $row)
                    <li class="flex justify-between py-2"><span>{{ $row->branch?->name ?? 'Branch' }}</span><span>{{ (int) $row->qty }}</span></li>
                @empty
                    <li class="py-2 text-slate-500">No stock movements yet.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
    <div class="mt-4">
        <div class="mb-2 flex items-center justify-between">
            <h2 class="text-sm font-medium">Recent movements</h2>
            <a href="{{ route('inventory.movements', ['product' => $product->id]) }}" class="text-sm text-emerald-700">Full history</a>
        </div>
        @include('inventory.partials.movements-table', ['movements' => $movements, 'showProduct' => false])
    </div>
    @if ($product->tracksImei())
        <x-card class="mt-4 overflow-x-auto p-0">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-500"><tr>
                    <th class="px-4 py-3">IMEI</th><th class="px-4 py-3">Branch</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Dealer</th>
                </tr></thead>
                <tbody>
                    @foreach ($units as $unit)
                        <tr class="border-t">
                            <td class="px-4 py-3">{{ $unit->imei }}</td>
                            <td class="px-4 py-3">{{ $unit->branch?->name }}</td>
                            <td class="px-4 py-3"><x-badge :tone="status_tone($unit->status)">{{ status_label($unit->status) }}</x-badge></td>
                            <td class="px-4 py-3">{{ $unit->dealer?->name }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>
    @endif
@endsection
