<?php

namespace App\Models\Concerns;

use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;

trait ScopesToBranch
{
    public function scopeForBranch(Builder $query, ?int $branchId = null, string $column = 'branch_id'): Builder
    {
        $branchId ??= BranchContext::id();

        if ($branchId) {
            $query->where($query->getModel()->qualifyColumn($column), $branchId);
        }

        return $query;
    }
}
