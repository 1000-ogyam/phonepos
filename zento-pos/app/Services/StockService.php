<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function onHand(int $productId, ?int $branchId = null): int
    {
        return (int) StockMovement::query()
            ->where('product_id', $productId)
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->sum('quantity');
    }

    /**
     * @return array<int, int> product_id => quantity
     */
    public function onHandMap(?int $branchId = null): array
    {
        return StockMovement::query()
            ->selectRaw('product_id, SUM(quantity) as qty')
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->groupBy('product_id')
            ->pluck('qty', 'product_id')
            ->map(fn ($qty) => (int) $qty)
            ->all();
    }

    public function record(
        int $branchId,
        Product $product,
        int $quantity,
        string $type,
        User $user,
        ?ProductUnit $unit = null,
        ?Model $reference = null,
        ?string $reason = null,
        ?float $unitCost = null,
    ): StockMovement {
        return StockMovement::query()->create([
            'branch_id' => $branchId,
            'product_id' => $product->id,
            'product_unit_id' => $unit?->id,
            'type' => $type,
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'reason' => $reason,
            'user_id' => $user->id,
        ]);
    }

    public function assertQuantity(Product $product, int $branchId, int $quantity): void
    {
        $onHand = $this->onHand($product->id, $branchId);

        if ($onHand < $quantity) {
            throw ValidationException::withMessages([
                'stock' => "Not enough stock for {$product->name}. Available: {$onHand}.",
            ]);
        }
    }

    /**
     * @param  list<string>  $imeis
     * @return list<ProductUnit>
     */
    public function receiveImeis(
        Product $product,
        int $branchId,
        array $imeis,
        float $cost,
        User $user,
        ?Model $reference = null,
        ?int $supplierId = null,
        ?Carbon $purchasedAt = null,
    ): array {
        if (! $product->tracksImei()) {
            throw ValidationException::withMessages([
                'product' => "{$product->name} is tracked by quantity, not IMEI.",
            ]);
        }

        $units = [];

        foreach ($imeis as $raw) {
            $imei = normalize_imei((string) $raw);

            if (strlen($imei) !== 15) {
                throw ValidationException::withMessages([
                    'imeis' => "IMEI {$raw} must be 15 digits.",
                ]);
            }

            if (ProductUnit::query()->where('imei', $imei)->exists()) {
                throw ValidationException::withMessages([
                    'imeis' => "IMEI {$imei} is already in the system.",
                ]);
            }

            $unit = ProductUnit::query()->create([
                'product_id' => $product->id,
                'branch_id' => $branchId,
                'supplier_id' => $supplierId,
                'imei' => $imei,
                'status' => 'in_stock',
                'cost_price' => $cost,
                'purchased_at' => $purchasedAt ?? now(),
            ]);

            $this->record($branchId, $product, 1, 'purchase', $user, $unit, $reference, null, $cost);
            $units[] = $unit;
        }

        return $units;
    }

    public function receiveQuantity(
        Product $product,
        int $branchId,
        int $quantity,
        float $cost,
        User $user,
        ?Model $reference = null,
    ): void {
        if ($product->tracksImei()) {
            throw ValidationException::withMessages([
                'product' => "{$product->name} requires an IMEI for each unit.",
            ]);
        }

        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be at least 1.']);
        }

        $this->record($branchId, $product, $quantity, 'purchase', $user, null, $reference, null, $cost);
    }

    public function returnQuantity(Product $product, int $branchId, int $quantity, User $user, Model $reference, float $unitCost): void
    {
        if ($product->tracksImei()) {
            throw ValidationException::withMessages([
                'lines' => "{$product->name} is returned by IMEI.",
            ]);
        }

        if ($quantity < 1) {
            throw ValidationException::withMessages(['lines' => 'Enter a quantity to return.']);
        }

        $this->assertQuantity($product, $branchId, $quantity);
        $this->record($branchId, $product, -$quantity, 'purchase_return', $user, null, $reference, 'Returned to supplier', $unitCost);
    }

    public function returnUnit(ProductUnit $unit, int $branchId, User $user, Model $reference): void
    {
        if ($unit->status !== 'in_stock' || (int) $unit->branch_id !== $branchId) {
            throw ValidationException::withMessages([
                'lines' => "IMEI {$unit->imei} is not in stock at this shop.",
            ]);
        }

        $unit->update(['status' => 'returned_supplier']);
        $this->record(
            $branchId,
            $unit->product,
            -1,
            'purchase_return',
            $user,
            $unit,
            $reference,
            'Returned to supplier',
            (float) $unit->cost_price,
        );
    }

    public function adjustQuantity(Product $product, int $branchId, int $signedQty, string $reason, User $user): void
    {
        if ($product->tracksImei()) {
            throw ValidationException::withMessages([
                'product' => 'Adjust IMEI phones from the unit list, one handset at a time.',
            ]);
        }

        if ($signedQty === 0) {
            throw ValidationException::withMessages(['quantity' => 'Enter a quantity other than zero.']);
        }

        if ($signedQty < 0) {
            $this->assertQuantity($product, $branchId, abs($signedQty));
        }

        $this->record($branchId, $product, $signedQty, 'adjustment', $user, null, null, $reason);
    }

    public function sellUnit(ProductUnit $unit, int $branchId, User $user, Model $reference, ?Carbon $soldAt = null): void
    {
        if ($unit->status !== 'in_stock' || (int) $unit->branch_id !== $branchId) {
            throw ValidationException::withMessages([
                'imei' => "IMEI {$unit->imei} is not available to sell at this branch.",
            ]);
        }

        $unit->update([
            'status' => 'sold',
            'sold_at' => $soldAt ?? now(),
            'sale_item_id' => $reference->getKey(),
        ]);

        $this->record(
            $branchId,
            $unit->product,
            -1,
            'sale',
            $user,
            $unit,
            $reference,
            null,
            (float) $unit->cost_price,
        );
    }

    public function sellQuantity(Product $product, int $branchId, int $quantity, User $user, Model $reference): void
    {
        $this->assertQuantity($product, $branchId, $quantity);
        $this->record($branchId, $product, -$quantity, 'sale', $user, null, $reference, null, (float) $product->cost_price);
    }
}
