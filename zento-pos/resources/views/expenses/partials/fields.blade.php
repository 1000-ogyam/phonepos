@php
    $mine = old('_modal') === $modal && (string) old('_record', '') === (string) ($expense->exists ? $expense->id : '');
    $pick = fn ($key, $default = null) => $mine ? old($key, $default) : $default;
    $prefix = $modal.($expense->exists ? '-'.$expense->id : '');
    $spent = $expense->spent_on ? $expense->spent_on->toDateString() : now()->toDateString();
@endphp
<form method="POST" action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}" class="space-y-4">
    @csrf
    @if ($expense->exists) @method('PUT') @endif
    <input type="hidden" name="_modal" value="{{ $modal }}">
    <input type="hidden" name="_record" value="{{ $expense->exists ? $expense->id : '' }}">
    @if ($mine)<x-form-errors />@endif
    <div>
        <label class="text-sm font-medium" for="{{ $prefix }}-category">Category</label>
        <select id="{{ $prefix }}-category" name="expense_category_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            <option value="">Select</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected($pick('expense_category_id', $expense->expense_category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <input name="new_category" value="{{ $pick('new_category') }}" placeholder="Or a new category" class="mt-2 w-full rounded-lg border-slate-300 text-sm">
    </div>
    <x-field label="Amount" name="amount" :id="$prefix.'-amount'" type="number" step="0.01" :value="$pick('amount', $expense->amount)" :show-error="$mine" raw required />
    <x-field label="Date" name="spent_on" :id="$prefix.'-date'" type="date" :value="$pick('spent_on', $spent)" :show-error="$mine" raw required />
    <x-field label="Note" name="note" :id="$prefix.'-note'" :value="$pick('note', $expense->note)" :show-error="$mine" raw />
    <div class="flex justify-end gap-2">
        @if (!empty($inDialog))
            <button type="button" class="btn-secondary" @click="open = false">Cancel</button>
        @endif
        <button class="btn-primary">Save</button>
    </div>
</form>
