<?php

namespace App\Http\Controllers;

use App\Services\ProfitService;
use App\Support\BranchContext;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ProfitController extends Controller
{
    public function index(Request $request, ProfitService $profit): View
    {
        $group = in_array($request->query('group'), ['day', 'week', 'month'], true) ? $request->query('group') : 'day';
        $from = $request->query('from') ? Carbon::parse($request->query('from')) : now()->startOfMonth();
        $to = $request->query('to') ? Carbon::parse($request->query('to')) : now();
        $branchId = BranchContext::id();
        $summary = $profit->summarize($from, $to, $branchId);
        $rows = $profit->grouped($from, $to, $group, $branchId);

        return view('profit.index', compact('group', 'from', 'to', 'summary', 'rows'));
    }
}
