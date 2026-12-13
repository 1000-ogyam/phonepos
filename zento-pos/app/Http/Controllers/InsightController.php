<?php

namespace App\Http\Controllers;

use App\Services\Insights\InsightProvider;
use App\Services\Insights\ShopAnswerer;
use App\Support\BranchContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InsightController extends Controller
{
    public function index(Request $request, InsightProvider $insights, ShopAnswerer $answerer): View
    {
        $question = trim((string) $request->query('q', ''));

        return view('insights.index', [
            'insights' => $insights->generate(BranchContext::id()),
            'question' => $question,
            'answer' => $question !== '' ? $answerer->answer($question, BranchContext::id()) : null,
            'prompts' => [
                'Total sales for the week',
                'Products sold today',
                'What is out of stock',
                'Expenses this month',
                'What happened today',
            ],
        ]);
    }
}
