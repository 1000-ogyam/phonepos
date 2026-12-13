<?php

namespace App\Models;

use App\Models\Concerns\ScopesToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use ScopesToBranch, SoftDeletes;

    protected $fillable = ['branch_id', 'name', 'phone', 'email', 'address', 'notes'];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function outstandingBalance(): float
    {
        $billed = (float) $this->sales()->sum('total');
        $paid = (float) $this->payments()->sum('amount');

        return round($billed - $paid, 2);
    }
}
