<?php

namespace App\Models;

use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transfer extends Model
{
    protected $fillable = [
        'reference', 'from_branch_id', 'to_branch_id', 'status', 'notes',
        'created_by', 'dispatched_by', 'received_by', 'dispatched_at', 'received_at',
    ];

    protected function casts(): array
    {
        return [
            'dispatched_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function fromBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransferItem::class);
    }

    public function scopeVisible(Builder $query): Builder
    {
        $branchId = BranchContext::id();

        if ($branchId) {
            $query->where(function (Builder $inner) use ($branchId) {
                $inner->where('from_branch_id', $branchId)->orWhere('to_branch_id', $branchId);
            });
        }

        return $query;
    }
}
