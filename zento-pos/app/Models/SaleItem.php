<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id', 'product_id', 'product_unit_id', 'description', 'imei',
        'quantity', 'list_price', 'unit_price', 'discount', 'cost_price', 'total',
    ];

    protected function casts(): array
    {
        return [
            'list_price' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function catalogPrice(): float
    {
        if ($this->list_price !== null) {
            return (float) $this->list_price;
        }

        return (float) ($this->product?->selling_price ?? $this->unit_price);
    }

    public function priceChanged(): bool
    {
        return abs($this->catalogPrice() - (float) $this->unit_price) > 0.009;
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'product_unit_id');
    }
}
