<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use App\Services\ProfitService;
use App\Support\BranchContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class WeeklyReportController extends Controller
{
    public function index(Request $request, ProfitService $profit): View
    {
        $start = $request->query('week')
            ? Carbon::parse($request->query('week'))->startOfWeek(Carbon::MONDAY)
            : now()->startOfWeek(Carbon::MONDAY);
        $end = $start->copy()->endOfWeek(Carbon::SUNDAY);
        $branchId = BranchContext::id();
        $summary = $profit->summarize($start, $end, $branchId);
        $products = $this->namedProducts($profit->topProducts($start, $end, $branchId));
        $staff = $this->namedStaff($profit->topStaff($start, $end, $branchId));

        return view('weekly.index', compact('start', 'end', 'summary', 'products', 'staff'));
    }

    public function pdf(Request $request, ProfitService $profit)
    {
        $start = $request->query('week')
            ? Carbon::parse($request->query('week'))->startOfWeek(Carbon::MONDAY)
            : now()->startOfWeek(Carbon::MONDAY);
        $end = $start->copy()->endOfWeek(Carbon::SUNDAY);
        $branchId = BranchContext::id();

        return Pdf::loadView('weekly.pdf', [
            'start' => $start,
            'end' => $end,
            'summary' => $profit->summarize($start, $end, $branchId),
            'products' => $this->namedProducts($profit->topProducts($start, $end, $branchId)),
            'staff' => $this->namedStaff($profit->topStaff($start, $end, $branchId)),
        ])->setPaper('a4')->download('weekly-'.$start->format('Y-m-d').'.pdf');
    }

    private function namedProducts($rows)
    {
        $names = Product::query()->whereIn('id', $rows->pluck('product_id'))->pluck('name', 'id');

        return $rows->map(fn ($row) => [
            'name' => $names[$row->product_id] ?? 'Product',
            'qty' => (int) $row->qty,
            'revenue' => (float) $row->revenue,
        ]);
    }

    private function namedStaff($rows)
    {
        $names = User::query()->whereIn('id', $rows->pluck('user_id'))->pluck('name', 'id');

        return $rows->map(fn ($row) => [
            'name' => $names[$row->user_id] ?? 'Staff',
            'sales' => (int) $row->sales_count,
            'revenue' => (float) $row->revenue,
        ]);
    }
}
