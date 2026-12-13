<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $logs = ActivityLog::query()
            ->with(['user.role', 'branch'])
            ->forBranch()
            ->when($request->query('user'), fn ($query, $user) => $query->where('user_id', $user))
            ->when($request->query('branch'), fn ($query, $branch) => $query->where('branch_id', $branch))
            ->when($request->query('from'), fn ($query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($request->query('to'), fn ($query, $to) => $query->whereDate('created_at', '<=', $to))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('description', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('activity.index', [
            'logs' => $logs,
            'users' => User::query()->with('role:id,name')->orderBy('name')->get(['id', 'name', 'role_id']),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $request->only(['q', 'user', 'branch', 'from', 'to']),
            'search' => $search,
        ]);
    }
}
