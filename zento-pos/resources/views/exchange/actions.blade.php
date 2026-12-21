@php
    $label = $label ?? $type;
    $canImport = $canImport ?? match ($type) {
        'products' => auth()->user()->hasPermission('products.manage'),
        'customers' => auth()->user()->hasPermission('customers.manage'),
        'dealers' => auth()->user()->hasPermission('dealers.manage'),
        'inventory' => auth()->user()->hasPermission('inventory.manage'),
        default => true,
    };
    $allShops = in_array($type, ['products', 'inventory'], true) && auth()->user()->isOwner() && ! \App\Support\BranchContext::id();
    $importNeedsBranch = ! \App\Support\BranchContext::id() && ! $allShops;
    $exportLabel = $exportLabel ?? 'Export';
    $importLabel = $importLabel ?? 'Import';
    $exportQuery = $exportQuery ?? [];
    $importCategory = $importCategory ?? null;
@endphp
<a href="{{ route($type.'.export', $exportQuery) }}" class="btn-secondary">{{ $exportLabel }}</a>
@if ($canImport)
    <x-dialog title="{{ $importLabel }}" name="import-{{ $type }}" :show="$errors->has('file') || $errors->has('branch')">
        <x-slot:trigger>
            <button type="button" class="btn-secondary" @click="open = true">{{ $importLabel }}</button>
        </x-slot:trigger>
        <form method="POST" action="{{ route($type.'.import') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            @if ($importCategory)
                <input type="hidden" name="category" value="{{ $importCategory }}">
            @endif
            <p class="text-sm text-slate-600">Upload a CSV. When the column names differ from the shop, you match them before anything is saved.</p>
            @if ($importNeedsBranch)
                <p class="text-sm text-slate-600">Select a shop in the top bar first. Rows are saved to that shop.@if ($type === 'dealers') An owner can also include a Branch column.@endif</p>
            @endif
            @if ($allShops)
                <p class="text-sm text-slate-600">All branches is selected, so stock is saved to every shop.@if ($type === 'inventory') A Branch column can name one shop instead. Phones with IMEIs need one shop selected, or a Branch column.@endif</p>
            @endif
            @if ($type === 'products')
                <p class="text-sm text-slate-600">A Stock column is saved to the shop selected in the top bar, or to every shop when All branches is selected. Stock is added when that product is still at zero in the shop.</p>
            @endif
            @if ($type === 'inventory')
                <p class="text-sm text-slate-600">Each row adds stock. It does not replace what is already in the shop. A product file can create the item when the SKU is new, then add the Stock count. Phones that already use IMEIs still need an IMEI column. A stock count with no IMEIs is added as quantity.</p>
            @endif
            @error('file')<p class="text-sm text-rose-700">{{ $message }}</p>@enderror
            @error('branch')<p class="text-sm text-rose-700">{{ $message }}</p>@enderror
            <input type="file" name="file" accept=".csv,text/csv,.txt" required class="block w-full text-sm">
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary" @click="open = false">Cancel</button>
                <button class="btn-primary">Continue</button>
            </div>
        </form>
    </x-dialog>
@endif
