<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierPaymentRequest;
use App\Http\Requests\SupplierRequest;
use App\Models\ProductUnit;
use App\Models\Supplier;
use App\Services\ActivityLogger;
use App\Services\PurchaseService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $suppliers = Supplier::query()
            ->withLedger()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'search' => $search,
        ]);
    }

    public function store(SupplierRequest $request, ActivityLogger $log): RedirectResponse
    {
        $supplier = Supplier::query()->create($this->payload($request));
        $log->log('supplier.created', "Added supplier {$supplier->name}", $supplier);

        return back()->with('success', 'Supplier saved.');
    }

    public function show(Supplier $supplier): View
    {
        $supplier = Supplier::query()->withLedger()->findOrFail($supplier->id);
        $supplier->load([
            'purchases' => fn ($query) => $query->forBranch()->with('branch')->latest('purchased_on')->latest('id'),
            'returns' => fn ($query) => $query->forBranch()->with('purchase')->latest('returned_on')->latest('id'),
            'payments' => fn ($query) => $query->forBranch()->with('user')->latest('paid_on')->latest('id'),
        ]);

        return view('suppliers.show', [
            'supplier' => $supplier,
            'needsBranch' => BranchContext::id() === null,
        ]);
    }

    public function update(SupplierRequest $request, Supplier $supplier, ActivityLogger $log): RedirectResponse
    {
        $supplier->update($this->payload($request));
        $log->log('supplier.updated', "Updated supplier {$supplier->name}", $supplier);

        return back()->with('success', 'Supplier saved.');
    }

    public function destroy(Supplier $supplier, ActivityLogger $log): RedirectResponse
    {
        $used = $supplier->purchases()->exists()
            || $supplier->payments()->exists()
            || $supplier->returns()->exists()
            || ProductUnit::query()->where('supplier_id', $supplier->id)->exists();

        if ($used) {
            return back()->with('error', 'This supplier is already on stock or purchases, so they stay on the list.');
        }

        $name = $supplier->name;
        $supplier->delete();
        $log->log('supplier.deleted', "Deleted supplier {$name}");

        return redirect()->route('suppliers.index')->with('success', 'Supplier deleted.');
    }

    public function payment(SupplierPaymentRequest $request, Supplier $supplier, PurchaseService $purchases): RedirectResponse
    {
        $purchases->pay(
            $supplier,
            $request->user(),
            BranchContext::requiredId(),
            (float) $request->input('amount'),
            (string) $request->input('method'),
            (string) $request->input('paid_on'),
            $request->input('reference'),
            $request->input('notes'),
        );

        return back()->with('success', 'Payment recorded.');
    }

    private function payload(SupplierRequest $request): array
    {
        return [
            'name' => $request->input('name'),
            'added_on' => $request->input('added_on') ?: null,
            'phone' => $request->input('phone'),
            'email' => $request->input('email'),
            'address' => $request->input('address'),
            'notes' => $request->input('notes'),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
