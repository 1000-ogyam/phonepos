<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Dealer;
use App\Models\Product;
use App\Services\ProfitService;
use App\Services\SmsWalletService;
use App\Services\StockService;
use App\Support\BranchContext;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ProfitService $profit, StockService $stock, SmsWalletService $sms): View
    {
        $branchId = BranchContext::id();
        $today = $profit->summarize(now(), now(), $branchId);
        $yesterday = $profit->summarize(now()->subDay(), now()->subDay(), $branchId);
        $series = $profit->dailySeries(now()->subDays(6), now(), $branchId);
        $onHand = $stock->onHandMap($branchId);
        $products = Product::query()->where('is_active', true)->get();
        $low = $products->filter(
            fn (Product $product) => ($onHand[$product->id] ?? 0) <= $product->reorder_level
        )->count();
        $out = $products->filter(
            fn (Product $product) => ($onHand[$product->id] ?? 0) <= 0
        )->count();

        $dealerBalance = Dealer::query()
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->withLedger()
            ->get()
            ->sum(fn (Dealer $dealer) => max(0, $dealer->balance()));

        $activity = ActivityLog::query()
            ->with('user.role')
            ->forBranch()
            ->latest()
            ->paginate(5);

        return view('dashboard.index', [
            'today' => $today,
            'yesterdayRevenue' => $yesterday['revenue'],
            'weekTotal' => round(array_sum($series['values']), 2),
            'series' => $series,
            'lowStock' => $low,
            'outOfStock' => $out,
            'productCount' => $products->count(),
            'dealerBalance' => round($dealerBalance, 2),
            'smsCredits' => auth()->user()?->hasPermission('sms.manage') ? $sms->credits() : null,
            'smsValue' => auth()->user()?->hasPermission('sms.manage') ? $sms->value() : null,
            'activity' => $activity,
            'branchName' => $branchId
                ? (Branch::query()->whereKey($branchId)->value('name') ?: 'Branch')
                : 'All branches',
        ]);
    }
}
