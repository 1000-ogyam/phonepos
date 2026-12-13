@props(['movements', 'showProduct' => true])
<x-card class="overflow-x-auto p-0">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left text-slate-500"><tr>
            <th class="px-4 py-3">When</th>
            @if ($showProduct)<th class="px-4 py-3">Product</th>@endif
            <th class="px-4 py-3">Branch</th>
            <th class="px-4 py-3">Type</th>
            <th class="px-4 py-3">In</th>
            <th class="px-4 py-3">Out</th>
            <th class="px-4 py-3">IMEI</th>
            <th class="px-4 py-3">By</th>
            <th class="px-4 py-3">Reference</th>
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
                    <td class="px-4 py-3">{{ $movement->quantity > 0 ? $movement->quantity : '—' }}</td>
                    <td class="px-4 py-3">{{ $movement->quantity < 0 ? abs($movement->quantity) : '—' }}</td>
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
