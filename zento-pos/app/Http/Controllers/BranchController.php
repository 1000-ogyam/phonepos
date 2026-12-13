<?php

namespace App\Http\Controllers;

use App\Http\Requests\BranchRequest;
use App\Models\Branch;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function store(BranchRequest $request, ActivityLogger $log): RedirectResponse
    {
        $data = $request->safe()->except(['is_active']);
        $data['is_active'] = $request->boolean('is_active', true);
        $branch = Branch::query()->create($data);
        $log->log('branch.created', "Added branch {$branch->name}", $branch);

        return back()->with('success', 'Branch added.');
    }

    public function update(BranchRequest $request, Branch $branch, ActivityLogger $log): RedirectResponse
    {
        $data = $request->safe()->except(['is_active']);
        $data['is_active'] = $request->boolean('is_active');
        $branch->update($data);
        $log->log('branch.updated', "Updated branch {$branch->name}", $branch);

        return back()->with('success', 'Branch updated.');
    }

    public function switch(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isOwner(), 403);

        $branchId = $request->input('branch_id');

        if ($branchId) {
            $exists = Branch::query()->whereKey($branchId)->where('is_active', true)->exists();
            abort_unless($exists, 422);
            session(['branch_id' => (int) $branchId]);
        } else {
            session()->forget('branch_id');
        }

        return back();
    }
}
