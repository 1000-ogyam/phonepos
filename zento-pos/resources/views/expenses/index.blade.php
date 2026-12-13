@extends('layouts.app')
@section('title', 'Expenses')
@section('content')
    <x-page-header title="Expenses" subtitle="Filtered total {{ money($total) }}">
        <x-dialog title="Record expense" name="expense-create" :show="old('_modal') === 'expense-create'">
            <x-slot:trigger>
                <button type="button" class="rounded-lg bg-[#0B1F33] px-4 py-2 text-sm font-medium text-white" @click="open = true">Record expense</button>
            </x-slot:trigger>
            @if ($needsBranch)
                <p class="text-sm text-slate-600">Select a branch in the top bar first.</p>
            @else
                @include('expenses.partials.fields', [
                    'expense' => new \App\Models\Expense(['spent_on' => now()]),
                    'modal' => 'expense-create',
                    'inDialog' => true,
                ])
            @endif
        </x-dialog>
    </x-page-header>
    <form method="GET" data-live class="mb-4 flex flex-wrap gap-2">
        <input type="date" name="from" value="{{ $filters['from'] }}" class="rounded-lg border-slate-300 text-sm">
        <input type="date" name="to" value="{{ $filters['to'] }}" class="rounded-lg border-slate-300 text-sm">
        <select name="category" class="rounded-lg border-slate-300 text-sm">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected($filters['category'] == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-300">Filter</button>
    </form>
    <x-card class="overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-4 py-3">Date</th><th class="px-4 py-3">Category</th><th class="px-4 py-3">Note</th><th class="px-4 py-3">Amount</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody>
                @forelse ($expenses as $expense)
                    <tr class="border-t">
                        <td class="px-4 py-3">{{ $expense->spent_on->format('d M Y') }}</td>
                        <td class="px-4 py-3">{{ $expense->category?->name }}</td>
                        <td class="px-4 py-3">{{ $expense->note }}</td>
                        <td class="px-4 py-3">{{ money($expense->amount) }}</td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" class="text-sky-700" @click="$dispatch('dialog-open', 'expense-{{ $expense->id }}')">Edit</button>
                            <form method="POST" action="{{ route('expenses.destroy', $expense) }}" class="inline" data-confirm="Delete this expense?">@csrf @method('DELETE')<button class="text-rose-700">Delete</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No expenses in this filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $expenses->links() }}</div>
    @foreach ($expenses as $expense)
        <x-dialog title="Edit expense" name="expense-{{ $expense->id }}" :show="old('_modal') === 'expense-'.$expense->id">
            @include('expenses.partials.fields', [
                'modal' => 'expense-'.$expense->id,
                'inDialog' => true,
            ])
        </x-dialog>
    @endforeach
@endsection
