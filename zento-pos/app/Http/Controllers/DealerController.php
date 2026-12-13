<?php

namespace App\Http\Controllers;

use App\Http\Requests\DealerPaymentRequest;
use App\Http\Requests\DealerRequest;
use App\Http\Requests\DealerSupplyRequest;
use App\Models\Branch;
use App\Models\Dealer;
use App\Models\DealerSupplyItem;
use App\Models\ProductUnit;
use App\Services\ActivityLogger;
use App\Services\DealerService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DealerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $dealers = Dealer::query()
            ->with('branch')
            ->withLedger()
            ->forBranch()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('shop_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('dealers.index', [
            'dealers' => $dealers,
            'search' => $search,
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('dealers.form', [
            'dealer' => new Dealer(['is_active' => true, 'branch_id' => BranchContext::id()]),
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(DealerRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['is_active']);
        $data['is_active'] = $request->boolean('is_active');
        $dealer = Dealer::query()->create($data);

        return back()->with('success', 'Dealer saved.');
    }

    public function show(Dealer $dealer): View
    {
        $dealer->load([
            'branch',
            'supplies' => fn ($query) => $query->latest('supplied_at')->with(['items.product', 'items.unit', 'user']),
            'payments' => fn ($query) => $query->latest('paid_at')->with('user'),
        ]);

        $units = ProductUnit::query()
            ->with('product')
            ->where('branch_id', $dealer->branch_id)
            ->where('status', 'in_stock')
            ->whereHas('product', fn ($query) => $query->where('track_type', 'imei'))
            ->orderBy('imei')
            ->get();

        return view('dealers.show', [
            'dealer' => $dealer,
            'units' => $units,
            'canManage' => auth()->user()->hasPermission('dealers.manage'),
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function edit(Dealer $dealer): View
    {
        return view('dealers.form', [
            'dealer' => $dealer,
            'branches' => Branch::query()->orderBy('name')->get(),
        ]);
    }

    public function update(DealerRequest $request, Dealer $dealer): RedirectResponse
    {
        $data = $request->safe()->except(['is_active']);
        $data['is_active'] = $request->boolean('is_active');
        $dealer->update($data);

        return back()->with('success', 'Dealer updated.');
    }

    public function destroy(Dealer $dealer, ActivityLogger $log): RedirectResponse
    {
        if ($dealer->phonesKept() > 0) {
            return back()->with('error', 'This dealer still has phones. Return them before deleting.');
        }

        $name = $dealer->name;
        $dealer->delete();
        $log->log('dealer.deleted', "Deleted dealer {$name}", $dealer);

        return back()->with('success', 'Dealer deleted.');
    }

    public function supply(DealerSupplyRequest $request, Dealer $dealer, DealerService $dealers): RedirectResponse
    {
        $lines = collect($request->input('lines'))
            ->filter(fn ($line) => ! empty($line['selected']))
            ->map(fn ($line) => [
                'product_unit_id' => (int) $line['product_unit_id'],
                'agreed_price' => (float) $line['agreed_price'],
            ])
            ->values()
            ->all();

        $dealers->supply($dealer, $request->user(), $lines, $request->input('notes'));

        return back()->with('success', 'Phones supplied to the dealer. They are no longer in shop stock.');
    }

    public function returnItem(Dealer $dealer, DealerSupplyItem $item, DealerService $dealers): RedirectResponse
    {
        $item->loadMissing('supply');
        abort_unless($item->supply && (int) $item->supply->dealer_id === (int) $dealer->id, 404);
        $dealers->returnItem($item, request()->user());

        return back()->with('success', 'Phone returned to shop stock.');
    }

    public function payment(DealerPaymentRequest $request, Dealer $dealer, DealerService $dealers): RedirectResponse
    {
        $dealers->takePayment($dealer, $request->user(), (float) $request->input('amount'), $request->string('method'), $request->input('note'));

        return back()->with('success', 'Payment recorded.');
    }
}
