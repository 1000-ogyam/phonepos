<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaleUpdateRequest;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Sale;
use App\Services\SaleService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $mine = ! $request->user()->isOwner();
        $sales = Sale::query()
            ->with(['customer', 'user', 'branch'])
            ->forBranch()
            ->when($mine, fn ($query) => $query->where('user_id', $request->user()->id))
            ->latest('sold_at')
            ->paginate(10)
            ->withQueryString();

        return view('sales.index', [
            'sales' => $sales,
            'mine' => $mine,
        ]);
    }

    public function show(Sale $sale, SaleService $sales): View
    {
        $this->guardBranch($sale);
        $sales->ensureSaleColumns();
        $sale->load(['items.product', 'payments', 'customer', 'user', 'branch']);

        return view('sales.show', [
            'sale' => $sale,
            'logo' => $this->logoData(),
            'history' => auth()->user()?->isOwner()
                ? ActivityLog::query()
                    ->with('user.role')
                    ->where('subject_type', $sale->getMorphClass())
                    ->where('subject_id', $sale->id)
                    ->whereIn('action', ['sale.created', 'sale.price_changed', 'sale.discount', 'sale.updated'])
                    ->latest()
                    ->get()
                : collect(),
        ]);
    }

    public function edit(Sale $sale, SaleService $sales): View
    {
        abort_unless(auth()->user()?->hasPermission('sales.edit'), 403);
        $this->guardBranch($sale);
        $sales->ensureSaleColumns();
        $sale->load(['items.product', 'payments', 'customer', 'branch']);

        return view('sales.edit', [
            'sale' => $sale,
            'customers' => Customer::query()
                ->where('branch_id', $sale->branch_id)
                ->orderBy('name')
                ->get(['id', 'name', 'phone']),
            'methods' => payment_methods(),
        ]);
    }

    public function update(SaleUpdateRequest $request, Sale $sale, SaleService $sales): RedirectResponse
    {
        $this->guardBranch($sale);
        $sales->update($sale, $request->user(), $request->validated());

        return redirect()->route('sales.show', $sale)->with('success', 'Sale '.$sale->receipt_no.' updated.');
    }

    public function pdf(Sale $sale): Response
    {
        $this->guardBranch($sale);
        $sale->load(['items', 'payments', 'customer', 'user', 'branch']);
        $paper = setting('receipt_paper', '80mm') === 'a4' ? 'a4' : [0, 0, 226.77, 700];
        $pdf = Pdf::loadView('receipts.pdf', [
            'sale' => $sale,
            'logo' => $this->logoData(),
        ])->setPaper($paper);

        return $pdf->stream($sale->receipt_no.'.pdf');
    }

    private function guardBranch(Sale $sale): void
    {
        $user = auth()->user();
        if ($user && ! $user->isOwner() && (int) $sale->user_id !== (int) $user->id) {
            abort(403);
        }

        $branchId = \App\Support\BranchContext::id();

        if ($branchId && (int) $sale->branch_id !== $branchId) {
            abort(404);
        }
    }

    private function logoData(): ?string
    {
        $path = setting('business_logo');

        if (! $path) {
            return null;
        }

        $full = storage_path('app/public/'.$path);

        if (! is_file($full)) {
            return null;
        }

        $mime = mime_content_type($full) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($full));
    }
}
