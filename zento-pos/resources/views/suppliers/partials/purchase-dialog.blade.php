@php
    $selectedSupplier = $selectedSupplier ?? null;
@endphp
<x-dialog title="New purchase" name="purchase-create" :show="old('_modal') === 'purchase-create'" size="max-w-3xl">
    <x-slot:trigger>
        <button type="button" class="{{ $buttonClass ?? 'btn-primary' }}" @click="open = true">{{ $buttonLabel ?? 'New purchase' }}</button>
    </x-slot:trigger>
    @include('inventory.partials.stock-in', [
        'products' => \App\Models\Product::query()->where('is_active', true)->orderBy('name')->get(),
        'suppliers' => \App\Models\Supplier::query()->where('is_active', true)->orderBy('name')->get(),
        'needsBranch' => \App\Support\BranchContext::id() === null,
        'formAction' => route('purchases.store'),
        'modal' => 'purchase-create',
        'selectedSupplier' => $selectedSupplier,
        'submitLabel' => 'Save purchase',
        'inDialog' => true,
    ])
</x-dialog>
