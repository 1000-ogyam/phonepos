<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    public function log(
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?User $user = null,
        ?int $branchId = null,
    ): ActivityLog {
        $user ??= auth()->user();

        return ActivityLog::query()->create([
            'user_id' => $user?->id,
            'branch_id' => $branchId ?? BranchContext::id() ?? $user?->branch_id,
            'action' => $action,
            'description' => $description,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }
}
