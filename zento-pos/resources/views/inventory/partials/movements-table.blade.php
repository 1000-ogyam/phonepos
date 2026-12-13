@props(['movements', 'showProduct' => true])
<x-card class="overflow-x-auto p-0">
    <table class="shop-table">
        <thead class="bg-slate-50 text-left text-slate-500"><tr>
            <th>When</th>
            @if ($showProduct)<th>Product</th>@endif
            <th>Branch</th>
            <th>Type</th>
            <th class="num">In</th>
            <th class="num">Out</th>
            <th>IMEI</th>
            <th>By</th>
            <th>Reference</th>
        </tr></thead>
        <tbody>
            @forelse ($movements as $movement)
                <tr class="border-t">
                    <td class="px-4 py-3">{{ local_dt($movement->created_at) }}</td>
                    @if ($showProduct)
                        <td class="px-4 py-3">
                            <a href="{{ route('products.show', $movement->product_id) }}" class="font-medium text-slate-900">{{ $movement->product?->name }}</a>
                            <span class="block text-xs text-slate-400">{{ $movement->product?->sku }}</span>
                        </td>
                    @endif
                    <td class="px-4 py-3">{{ $movement->branch?->name }}</td>
                    <td class="px-4 py-3">
                        <x-badge :tone="$movement->typeTone()">{{ $movement->typeLabel() }}</x-badge>
                        @if ($movement->reason)
                            <span class="mt-1 block text-xs text-slate-500">{{ $movement->reason }}</span>
                        @endif
                    </td>
                    <td class="num">{{ $movement->quantity > 0 ? $movement->quantity : '—' }}</td>
                    <td class="num">{{ $movement->quantity < 0 ? abs($movement->quantity) : '—' }}</td>
                    <td class="px-4 py-3">
                        @if ($movement->unit)
                            <a href="{{ route('imei.index', ['q' => $movement->unit->imei]) }}" class="text-emerald-700">{{ $movement->unit->imei }}</a>
                        @else
                            —
                        @endif
                    </td>
                    <td class="px-4 py-3">{{ $movement->user?->name }}</td>
                    <td class="px-4 py-3">
                        @if ($movement->referenceUrl())
                            <a href="{{ $movement->referenceUrl() }}" class="text-emerald-700">{{ $movement->referenceLabel() }}</a>
                        @else
                            {{ $movement->referenceLabel() ?? '—' }}
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $showProduct ? 9 : 8 }}" class="px-4 py-8 text-center text-slate-500">No stock movements match.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-card>
