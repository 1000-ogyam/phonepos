<?php

namespace App\Http\Controllers;

use App\Http\Requests\MomoTransactionRequest;
use App\Models\MomoTransaction;
use App\Services\ActivityLogger;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MomoSaleController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->query('date', now()->toDateString());
        $network = $request->query('network');
        $transactions = MomoTransaction::query()
            ->with('user')
            ->forBranch()
            ->whereDate('transacted_at', $date)
            ->when($network, fn ($query) => $query->where('network', $network))
            ->latest('transacted_at')
            ->paginate(10)
            ->withQueryString();

        $base = MomoTransaction::query()->forBranch()->whereDate('transacted_at', $date)
            ->when($network, fn ($query) => $query->where('network', $network));

        return view('momo.index', [
            'transactions' => $transactions,
            'date' => $date,
            'network' => $network,
            'volume' => (float) (clone $base)->sum('amount'),
            'fees' => (float) (clone $base)->sum('fee'),
            'needsBranch' => BranchContext::id() === null,
        ]);
    }

    public function store(MomoTransactionRequest $request, ActivityLogger $log): RedirectResponse
    {
        $branchId = BranchContext::requiredId();
        $transaction = MomoTransaction::query()->create([
            ...$request->safe()->except(['transacted_at']),
            'branch_id' => $branchId,
            'user_id' => $request->user()->id,
            'transacted_at' => $request->date('transacted_at'),
        ]);
        $log->log('momo.recorded', strtoupper($transaction->network).' '.$transaction->type.' fee '.money($transaction->fee), $transaction, [], $request->user(), $branchId);

        return redirect()->route('momo.index', ['date' => $transaction->transacted_at->toDateString()])->with('success', 'Momo transaction recorded.');
    }
}
