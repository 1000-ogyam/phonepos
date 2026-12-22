<?php

namespace App\Http\Controllers;

use App\Http\Requests\StaffRequest;
use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $staff = User::query()
            ->with(['role', 'branch'])
            ->when(! $request->user()->isOwner(), fn ($query) => $query->where('branch_id', $request->user()->branch_id))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('staff.index', [
            'staff' => $staff,
            'search' => $search,
            'roles' => $this->roles($request),
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('staff.form', [
            'member' => new User(['is_active' => true]),
            'roles' => $this->roles($request),
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(StaffRequest $request, ActivityLogger $log): RedirectResponse
    {
        $data = $this->checked($request);
        $member = User::query()->create($data);
        $log->log('staff.created', "Added staff {$member->name}", $member);

        return redirect()->route('staff.index')->with('success', 'Staff member saved.');
    }

    public function edit(Request $request, User $staff): View
    {
        $this->guard($request, $staff);

        return view('staff.form', [
            'member' => $staff,
            'roles' => $this->roles($request),
            'branches' => Branch::query()->orderBy('name')->get(),
        ]);
    }

    public function update(StaffRequest $request, User $staff, ActivityLogger $log): RedirectResponse
    {
        $this->guard($request, $staff);
        $data = $this->checked($request, $staff);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $staff->update($data);
        $log->log('staff.updated', "Updated staff {$staff->name}", $staff);

        return redirect()->route('staff.index')->with('success', 'Staff member updated.');
    }

    public function toggle(Request $request, User $staff, ActivityLogger $log): RedirectResponse
    {
        $this->guard($request, $staff);

        if ($staff->is($request->user())) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $staff->update(['is_active' => ! $staff->is_active]);
        $log->log('staff.toggled', ($staff->is_active ? 'Activated ' : 'Deactivated ').$staff->name, $staff);

        return back()->with('success', $staff->is_active ? 'Account activated.' : 'Account deactivated.');
    }

    private function roles(Request $request)
    {
        Role::ensureShopRoles();

        $query = Role::query()->orderByRaw("CASE slug WHEN 'owner' THEN 1 WHEN 'manager' THEN 2 WHEN 'supervisor' THEN 3 WHEN 'accountant' THEN 4 WHEN 'cashier' THEN 5 ELSE 6 END");

        if ($request->user()->isManager()) {
            $query->where('slug', 'cashier');
        }

        return $query->get();
    }

    private function checked(StaffRequest $request, ?User $existing = null): array
    {
        $role = Role::query()->findOrFail($request->integer('role_id'));
        $actor = $request->user();

        if ($actor->isManager() && $role->slug !== 'cashier') {
            abort(403);
        }

        $branchId = $request->input('branch_id');

        if ($role->slug === 'owner') {
            $branchId = null;
        } elseif (! $branchId) {
            abort(422, 'Managers, supervisors, accountants, and cashiers need a branch.');
        }

        if ($actor->isManager()) {
            $branchId = $actor->branch_id;
        }

        $data = [
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'phone' => $request->input('phone'),
            'role_id' => $role->id,
            'branch_id' => $branchId,
            'is_active' => $request->boolean('is_active', true),
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->input('password');
        } elseif (! $existing) {
            $data['password'] = $request->input('password');
        }

        return $data;
    }

    private function guard(Request $request, User $staff): void
    {
        if ($request->user()->isOwner()) {
            return;
        }

        abort_unless($staff->role?->slug === 'cashier' && (int) $staff->branch_id === (int) $request->user()->branch_id, 403);
    }
}
