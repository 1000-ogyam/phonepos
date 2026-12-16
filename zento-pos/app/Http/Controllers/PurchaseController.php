<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchaseReturnRequest;
use App\Http\Requests\StockInRequest;
use App\Models\Purchase;
use App\Services\PurchaseService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;

class PurchaseController extends Controller
{
    public function store(StockInRequest $request, PurchaseService $purchases): RedirectResponse
    {
        $purchase = $purchases->receive($request->user(), BranchContext::requiredId(), $request->validated());

        return redirect()
            ->route('inventory.purchases.show', $purchase)
            ->with('success', 'Purchase saved. Stock has been updated.');
    }

    public function returnToSupplier(PurchaseReturnRequest $request, Purchase $purchase, PurchaseService $purchases): RedirectResponse
    {
        $branchId = BranchContext::requiredId();

        if ((int) $purchase->branch_id !== $branchId) {
            abort(404);
        }

        $lines = [];

        foreach ($request->input('lines', []) as $itemId => $line) {
            if (! is_array($line)) {
                continue;
            }

            $lines[] = [
                'purchase_item_id' => (int) $itemId,
                'quantity' => (int) ($line['quantity'] ?? 0),
                'unit_ids' => array_map('intval', $line['units'] ?? []),
            ];
        }

        $return = $purchases->returnToSupplier(
            $request->user(),
            $purchase,
            $lines,
            (string) $request->input('returned_on'),
            $request->input('notes'),
        );

        return redirect()
            ->route('inventory.purchases.show', $purchase)
            ->with('success', 'Return '.$return->reference.' saved. Stock has been reduced.');
    }
}
