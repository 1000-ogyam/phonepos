<?php

namespace App\Models;

use App\Models\Concerns\ScopesToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductUnit extends Model
{
    use ScopesToBranch;

    public const STATUSES = [
        'in_stock' => 'In stock',
        'sold' => 'Sold',
        'with_dealer' => 'With dealer',
        'transferred' => 'Transferred',
        'returned' => 'Returned',
    ];

    protected $fillable = [
        'product_id', 'branch_id', 'supplier_id', 'dealer_id', 'sale_item_id',
        'imei', 'status', 'cost_price', 'purchased_at', 'sold_at',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'purchased_at' => 'datetime',
            'sold_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function dealer(): BelongsTo
    {
        return $this->belongsTo(Dealer::class);
    }

    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(SaleItem::class);
    }
}
