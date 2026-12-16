<?php

namespace App\Models;

use App\Models\Concerns\ScopesToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    use ScopesToBranch;

    public const TYPES = [
        'purchase' => 'Stock in',
        'purchase_return' => 'Supplier return',
        'sale' => 'Sale',
        'adjustment' => 'Adjustment',
        'transfer_out' => 'Transfer out',
        'transfer_in' => 'Transfer in',
        'dealer_supply' => 'Dealer supply',
        'dealer_return' => 'Dealer return',
        'return' => 'Restock',
    ];

    protected $fillable = [
        'branch_id', 'product_id', 'product_unit_id', 'type', 'quantity',
        'unit_cost', 'reference_type', 'reference_id', 'reason', 'user_id',
    ];

    protected function casts(): array
    {
        return ['unit_cost' => 'decimal:2'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'product_unit_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo()->morphWith([
            SaleItem::class => ['sale'],
            DealerSupplyItem::class => ['supply.dealer'],
            PurchaseReturn::class => ['purchase'],
        ]);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? status_label($this->type);
    }

    public function typeTone(): string
    {
        return match ($this->type) {
            'purchase', 'transfer_in', 'dealer_return', 'return' => 'green',
            'sale', 'transfer_out', 'dealer_supply', 'purchase_return' => 'blue',
            'adjustment' => 'amber',
            default => 'slate',
        };
    }

    public function referenceLabel(): ?string
    {
        $reference = $this->reference;

        return match (true) {
            $reference instanceof Purchase => $reference->reference,
            $reference instanceof PurchaseReturn => $reference->reference,
            $reference instanceof SaleItem => $reference->sale?->receipt_no,
            $reference instanceof Transfer => $reference->reference,
            $reference instanceof DealerSupplyItem => $reference->supply?->dealer?->name,
            default => null,
        };
    }

    public function referenceUrl(): ?string
    {
        $user = auth()->user();
        $reference = $this->reference;

        if (! $user || ! $reference) {
            return null;
        }

        return match (true) {
            $reference instanceof Purchase && $user->hasPermission('inventory.view') => route('inventory.purchases.show', $reference),
            $reference instanceof PurchaseReturn && $reference->purchase && $user->hasPermission('inventory.view') => route('inventory.purchases.show', $reference->purchase),
            $reference instanceof SaleItem && $reference->sale && $user->hasPermission('pos.access') => route('sales.show', $reference->sale),
            $reference instanceof Transfer && $user->hasPermission('transfers.manage') => route('transfers.show', $reference),
            $reference instanceof DealerSupplyItem && $reference->supply?->dealer && $user->hasPermission('dealers.view') => route('dealers.show', $reference->supply->dealer),
            default => null,
        };
    }
}
