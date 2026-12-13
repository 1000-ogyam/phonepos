<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransferRequest;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Transfer;
use App\Services\TransferService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TransferController extends Controller
{
    public function index(): View
    {
        $transfers = Transfer::query()
            ->with(['fromBranch', 'toBranch', 'creator'])
            ->visible()
            ->latest()
            ->paginate(10);

        $branchId = BranchContext::id();

        return view('transfers.index', [
            'transfers' => $transfers,
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'units' => $this->unitsFor($branchId),
            'fromBranchId' => $branchId,
        ]);
    }

    public function create(): View
    {
        $branchId = BranchContext::id();

        return view('transfers.create', [
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'units' => $this->unitsFor($branchId),
            'fromBranchId' => $branchId,
        ]);
    }

    public function store(TransferRequest $request, TransferService $transfers): RedirectResponse
    {
        $lines = collect($request->input('lines'))
            ->filter(fn ($line) => ! empty($line['product_id']))
            ->values()
            ->all();

        $transfer = $transfers->send(
            $request->user(),
            (int) $request->input('from_branch_id'),
            (int) $request->input('to_branch_id'),
            $lines,
            $request->input('notes'),
        );

        return back()->with('success', 'Stock transfer '.$transfer->reference.' completed. Stock left the source shop and arrived at the destination.');
    }

    public function show(Transfer $transfer): View
    {
        $transfer->load(['items.product', 'items.unit', 'fromBranch', 'toBranch', 'creator']);
        $visible = BranchContext::id();

        if ($visible && ! in_array($visible, [(int) $transfer->from_branch_id, (int) $transfer->to_branch_id], true)) {
            abort(404);
        }

        return view('transfers.show', compact('transfer'));
    }

    public function dispatch(Transfer $transfer, TransferService $transfers): RedirectResponse
    {
        $transfers->dispatch($transfer, request()->user());

        return back()->with('success', 'Transfer is now in transit. Source stock has been reduced.');
    }

    public function receive(Transfer $transfer, TransferService $transfers): RedirectResponse
    {
        $transfers->receive($transfer, request()->user());

        return back()->with('success', 'Transfer received. Destination stock has been increased.');
    }

    private function unitsFor(?int $branchId)
    {
        return ProductUnit::query()
            ->with('product')
            ->where('status', 'in_stock')
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->orderBy('imei')
            ->get();
    }
}
