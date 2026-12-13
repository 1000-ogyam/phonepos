<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\ActivityLogger;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $category = $request->query('category');
        $expenses = Expense::query()
            ->with(['category', 'user', 'branch'])
            ->forBranch()
            ->when($category, fn ($query) => $query->where('expense_category_id', $category))
            ->when($from, fn ($query) => $query->whereDate('spent_on', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('spent_on', '<=', $to))
            ->latest('spent_on')
            ->paginate(10)
            ->withQueryString();

        $total = (clone $expenses)->total()
            ? Expense::query()->forBranch()
                ->when($category, fn ($query) => $query->where('expense_category_id', $category))
                ->when($from, fn ($query) => $query->whereDate('spent_on', '>=', $from))
                ->when($to, fn ($query) => $query->whereDate('spent_on', '<=', $to))
                ->sum('amount')
            : 0;

        return view('expenses.index', [
            'expenses' => $expenses,
            'categories' => ExpenseCategory::query()->orderBy('name')->get(),
            'total' => (float) $total,
            'filters' => compact('from', 'to', 'category'),
            'needsBranch' => BranchContext::id() === null,
        ]);
    }

    public function create(): View
    {
        return view('expenses.form', [
            'expense' => new Expense(['spent_on' => now()->toDateString()]),
            'categories' => ExpenseCategory::query()->orderBy('name')->get(),
            'needsBranch' => BranchContext::id() === null,
        ]);
    }

    public function store(ExpenseRequest $request, ActivityLogger $log): RedirectResponse
    {
        $categoryId = $this->categoryId($request);
        $expense = Expense::query()->create([
            'branch_id' => BranchContext::requiredId(),
            'expense_category_id' => $categoryId,
            'user_id' => $request->user()->id,
            'amount' => $request->input('amount'),
            'spent_on' => $request->input('spent_on'),
            'note' => $request->input('note'),
        ]);
        $log->log('expense.created', 'Recorded expense '.money($expense->amount), $expense);

        return redirect()->route('expenses.index')->with('success', 'Expense recorded.');
    }

    public function edit(Expense $expense): View
    {
        return view('expenses.form', [
            'expense' => $expense,
            'categories' => ExpenseCategory::query()->orderBy('name')->get(),
            'needsBranch' => false,
        ]);
    }

    public function update(ExpenseRequest $request, Expense $expense, ActivityLogger $log): RedirectResponse
    {
        $expense->update([
            'expense_category_id' => $this->categoryId($request),
            'amount' => $request->input('amount'),
            'spent_on' => $request->input('spent_on'),
            'note' => $request->input('note'),
        ]);
        $log->log('expense.updated', 'Updated an expense', $expense);

        return redirect()->route('expenses.index')->with('success', 'Expense updated.');
    }

    public function destroy(Expense $expense, ActivityLogger $log): RedirectResponse
    {
        $expense->delete();
        $log->log('expense.deleted', 'Deleted an expense', $expense);

        return redirect()->route('expenses.index')->with('success', 'Expense deleted.');
    }

    private function categoryId(ExpenseRequest $request): int
    {
        if ($request->filled('new_category')) {
            return ExpenseCategory::query()->firstOrCreate([
                'name' => trim($request->string('new_category')->value()),
            ])->id;
        }

        return (int) $request->input('expense_category_id');
    }
}
