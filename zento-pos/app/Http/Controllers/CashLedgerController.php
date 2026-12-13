<?php

namespace App\Http\Controllers;

use App\Http\Requests\CashEntryRequest;
use App\Services\CashLedgerService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CashLedgerController extends Controller
{
    public function index(Request $request, CashLedgerService $ledger): View
    {
        [$from, $to, $period, $date] = $this->window($request);
        $search = trim((string) $request->query('q', ''));
        $branchId = BranchContext::id();
        $cash = $branchId ? $ledger->periodSummary($branchId, 'cash', $from, $to, $search) : null;
        $momo = $branchId ? $ledger->periodSummary($branchId, 'momo', $from, $to, $search) : null;

        return view('cash.index', [
            'date' => $date,
            'period' => $period,
            'search' => $search,
            'from' => $from,
            'to' => $to,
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

        return redirect()->route('cash.index', array_filter([
            'date' => $request->input('entry_date'),
            'period' => $request->input('period', 'day'),
            'q' => $request->input('q'),
        ]))->with('success', 'Float entry saved.');
    }

    private function window(Request $request): array
    {
        $period = $request->query('period', 'day');

        if (! in_array($period, ['day', 'week', 'month', 'year', 'all'], true)) {
            $period = 'day';
        }

        $anchor = $request->query('date') ? Carbon::parse($request->query('date')) : now();
        [$from, $to] = match ($period) {
            'week' => [$anchor->copy()->startOfWeek(Carbon::MONDAY), $anchor->copy()->endOfWeek(Carbon::SUNDAY)],
            'month' => [$anchor->copy()->startOfMonth(), $anchor->copy()->endOfMonth()],
            'year' => [$anchor->copy()->startOfYear(), $anchor->copy()->endOfYear()],
            'all' => [Carbon::parse('2020-01-01'), now()],
            default => [$anchor->copy()->startOfDay(), $anchor->copy()->endOfDay()],
        };

        return [$from, $to, $period, $anchor->toDateString()];
    }
}
