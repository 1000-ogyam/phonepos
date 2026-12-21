<?php

namespace App\Models;

use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = ['name', 'added_on', 'phone', 'email', 'address', 'notes', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'added_on' => 'date',
        ];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function scopeWithLedger($query)
    {
        $branchId = BranchContext::id();
        $limit = function ($query) use ($branchId) {
            if ($branchId) {
                $query->where($query->getModel()->qualifyColumn('branch_id'), $branchId);
            }
        };

        return $query
            ->withSum(['purchases as purchased_total' => $limit], 'total')
            ->withSum(['returns as returned_total' => $limit], 'total')
            ->withSum(['payments as paid_total' => $limit], 'amount');
    }

    public function purchasedTotal(): float
    {
        if (array_key_exists('purchased_total', $this->attributes)) {
            return round((float) $this->attributes['purchased_total'], 2);
        }

        return round((float) $this->purchases()->forBranch()->sum('total'), 2);
    }

    public function returnedTotal(): float
    {
        if (array_key_exists('returned_total', $this->attributes)) {
            return round((float) $this->attributes['returned_total'], 2);
        }

        return round((float) $this->returns()->forBranch()->sum('total'), 2);
    }

    public function paidTotal(): float
    {
        if (array_key_exists('paid_total', $this->attributes)) {
            return round((float) $this->attributes['paid_total'], 2);
        }

        return round((float) $this->payments()->forBranch()->sum('amount'), 2);
    }

    public function balance(): float
    {
        return round($this->purchasedTotal() - $this->returnedTotal() - $this->paidTotal(), 2);
    }
}
