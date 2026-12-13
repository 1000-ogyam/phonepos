<?php

namespace App\Http\Controllers;

use App\Services\Insights\InsightProvider;
use App\Support\BranchContext;
use Illuminate\View\View;

class InsightController extends Controller
{
    public function index(InsightProvider $insights): View
    {
        return view('insights.index', [
            'insights' => $insights->generate(BranchContext::id()),
        ]);
    }
}
