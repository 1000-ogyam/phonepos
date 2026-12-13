<?php

namespace App\Http\Controllers;

use App\Http\Requests\CashEntryRequest;
use App\Services\CashLedgerService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashLedgerController extends Controller
{
    public function index(Request $request, CashLedgerService $ledger): View
    {
        $date = $request->query('date', now()->toDateString());
        $branchId = BranchContext::id();
        $cash = $branchId ? $ledger->summary($branchId, 'cash', $date) : null;
        $momo = $branchId ? $ledger->summary($branchId, 'momo', $date) : null;

        return view('cash.index', [
            'date' => $date,
            'cash' => $cash,
            'momo' => $momo,
            'needsBranch' => $branchId === null,
        ]);
    }

    public function store(CashEntryRequest $request, CashLedgerService $ledger): RedirectResponse
    {
        $ledger->add(
            $request->user(),
            BranchContext::requiredId(),
            $request->string('channel'),
            $request->string('type'),
            (float) $request->input('amount'),
            $request->input('entry_date'),
            $request->input('note'),
        );

        return redirect()->route('cash.index', ['date' => $request->input('entry_date')])->with('success', 'Float entry saved.');
    }
}
