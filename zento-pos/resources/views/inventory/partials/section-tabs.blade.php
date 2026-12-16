<div class="mb-4 flex flex-wrap gap-2">
    <a href="{{ route('inventory.index') }}" class="{{ $section === 'levels' ? 'btn-primary' : 'btn-secondary' }}">Stock Levels</a>
    <a href="{{ route('inventory.movements') }}" class="{{ $section === 'history' ? 'btn-primary' : 'btn-secondary' }}">Stock History</a>
</div>
