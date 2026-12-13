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
        $report = $this->report($request, $profit);

        return view('weekly.index', $report);
    }

    public function pdf(Request $request, ProfitService $profit)
    {
        $report = $this->report($request, $profit);

        return Pdf::loadView('weekly.pdf', $report)
            ->setPaper('a4')
            ->download('weekly-'.$report['start']->format('Y-m-d').'.pdf');
    }

    private function report(Request $request, ProfitService $profit): array
    {
        $start = $request->query('week')
            ? Carbon::parse($request->query('week'))->startOfWeek(Carbon::MONDAY)
            : now()->startOfWeek(Carbon::MONDAY);
        $end = $start->copy()->endOfWeek(Carbon::SUNDAY);
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $day = in_array($request->query('day'), $days, true) ? $request->query('day') : null;
        $rangeStart = $start->copy();
        $rangeEnd = $end->copy();

        if ($day) {
            $rangeStart = $start->copy()->addDays(array_search($day, $days, true))->startOfDay();
            $rangeEnd = $rangeStart->copy()->endOfDay();
        }

        $search = trim((string) $request->query('q', ''));
        $branchId = BranchContext::id();
        $products = $this->namedProducts($profit->topProducts($rangeStart, $rangeEnd, $branchId, 50));
        $staff = $this->namedStaff($profit->topStaff($rangeStart, $rangeEnd, $branchId, 50));

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $products = $products->filter(fn ($row) => str_contains(mb_strtolower($row['name']), $needle))->values();
            $staff = $staff->filter(fn ($row) => str_contains(mb_strtolower($row['name']), $needle))->values();
        } else {
            $products = $products->take(8)->values();
            $staff = $staff->take(8)->values();
        }

        return [
            'start' => $start,
            'end' => $end,
            'day' => $day,
            'search' => $search,
            'rangeStart' => $rangeStart,
            'summary' => $profit->summarize($rangeStart, $rangeEnd, $branchId),
            'products' => $products,
            'staff' => $staff,
        ];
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
        $users = User::query()->with('role')->whereIn('id', $rows->pluck('user_id'))->get()->keyBy('id');

        return $rows->map(function ($row) use ($users) {
            $user = $users[$row->user_id] ?? null;
            $name = $user?->name ?? 'Staff';

            if ($user?->role) {
                $name .= ' ('.$user->role->name.')';
            }

            return [
                'name' => $name,
                'sales' => (int) $row->sales_count,
                'revenue' => (float) $row->revenue,
            ];
        });
    }
}
