<?php

namespace App\Models;

use App\Models\Concerns\ScopesToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dealer extends Model
{
    use ScopesToBranch, SoftDeletes;

    protected $fillable = [
        'branch_id', 'name', 'shop_name', 'location', 'phone', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function supplies(): HasMany
    {
        return $this->hasMany(DealerSupply::class);
    }

    public function supplyItems(): HasManyThrough
    {
        return $this->hasManyThrough(DealerSupplyItem::class, DealerSupply::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DealerPayment::class);
    }

    public function scopeWithLedger($query)
    {
        return $query
            ->withSum(['supplyItems as kept_value' => fn ($q) => $q->where('status', 'with_dealer')], 'agreed_price')
            ->withCount(['supplyItems as phones_kept' => fn ($q) => $q->where('status', 'with_dealer')])
            ->withSum('payments as paid_total', 'amount');
    }

    public function phonesKept(): int
    {
        if (array_key_exists('phones_kept', $this->attributes)) {
            return (int) $this->attributes['phones_kept'];
        }

        return (int) $this->supplyItems()->where('status', 'with_dealer')->count();
    }

    public function valueKept(): float
    {
        if (array_key_exists('kept_value', $this->attributes)) {
            return round((float) $this->attributes['kept_value'], 2);
        }

        return round((float) $this->supplyItems()->where('status', 'with_dealer')->sum('agreed_price'), 2);
    }

    public function paidTotal(): float
    {
        if (array_key_exists('paid_total', $this->attributes)) {
            return round((float) $this->attributes['paid_total'], 2);
        }

        return round((float) $this->payments()->sum('amount'), 2);
    }

    public function balance(): float
    {
        return round($this->valueKept() - $this->paidTotal(), 2);
    }

    public function isPaidUp(): bool
    {
        return $this->balance() <= 0.009;
    }
}
