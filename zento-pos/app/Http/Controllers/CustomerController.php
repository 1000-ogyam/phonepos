<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerPaymentRequest;
use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Services\ActivityLogger;
use App\Services\SaleService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $digits = normalize_imei($search);
        $customers = Customer::query()
            ->with('branch')
            ->forBranch()
            ->when($search !== '', function ($query) use ($search, $digits) {
                $query->where(function ($inner) use ($search, $digits) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhereHas('sales', function ($sale) use ($search, $digits) {
                            $sale->where('receipt_no', 'like', "%{$search}%")
                                ->orWhereHas('items', function ($item) use ($search, $digits) {
                                    $item->where('description', 'like', "%{$search}%");
                                    if ($digits !== '') {
                                        $item->orWhere('imei', 'like', "%{$digits}%");
                                    }
                                });
                        });
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'search' => $search,
            'needsBranch' => BranchContext::id() === null,
        ]);
    }

    public function create(): View
    {
        return view('customers.form', ['customer' => new Customer, 'needsBranch' => BranchContext::id() === null]);
    }

    public function store(CustomerRequest $request, ActivityLogger $log): RedirectResponse
    {
        $customer = Customer::query()->create([
            ...$request->validated(),
            'branch_id' => BranchContext::requiredId(),
        ]);
        $log->log('customer.created', "Added customer {$customer->name}", $customer);

        return back()->with('success', 'Customer saved.');
    }

    public function show(Customer $customer): View
    {
        $this->guard($customer);
        $customer->load(['sales' => fn ($query) => $query->latest('sold_at')->limit(20), 'branch']);

        return view('customers.show', [
            'customer' => $customer,
            'balance' => $customer->outstandingBalance(),
        ]);
    }

    public function edit(Customer $customer): View
    {
        $this->guard($customer);

        return view('customers.form', ['customer' => $customer, 'needsBranch' => false]);
    }

    public function update(CustomerRequest $request, Customer $customer, ActivityLogger $log): RedirectResponse
    {
        $this->guard($customer);
        $customer->update($request->safe()->only(['name', 'phone', 'email', 'address', 'notes']));
        $log->log('customer.updated', "Updated customer {$customer->name}", $customer);

        return back()->with('success', 'Customer updated.');
    }

    public function destroy(Customer $customer, ActivityLogger $log): RedirectResponse
    {
        $this->guard($customer);

        if ($customer->sales()->exists()) {
            return back()->with('error', 'This customer has sales history, so the record stays. You can still edit their details.');
        }

        $name = $customer->name;
        $customer->delete();
        $log->log('customer.deleted', "Deleted customer {$name}");

        return redirect()->route('customers.index')->with('success', 'Customer deleted.');
    }

    public function payment(CustomerPaymentRequest $request, Customer $customer, SaleService $sales): RedirectResponse
    {
        $this->guard($customer);
        $sales->receiveCustomerPayment(
            $customer,
            $request->user(),
            $customer->branch_id ?: BranchContext::requiredId(),
            (float) $request->input('amount'),
            $request->string('method'),
            $request->input('reference'),
        );

        return back()->with('success', 'Payment recorded.');
    }

    private function guard(Customer $customer): void
    {
        $branchId = BranchContext::id();

        if ($branchId && $customer->branch_id && (int) $customer->branch_id !== $branchId) {
            abort(404);
        }
    }
}
