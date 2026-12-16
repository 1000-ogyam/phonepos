<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(
        private StockService $stock,
        private ActivityLogger $activity,
    ) {}

    public function receive(User $user, int $branchId, array $data): Purchase
    {
        return DB::transaction(function () use ($user, $branchId, $data) {
            $supplierId = $data['supplier_id'] ?? null;

            if (! empty($data['new_supplier'])) {
                $supplierId = Supplier::query()->create([
                    'name' => trim((string) $data['new_supplier']),
                ])->id;
            }

            $purchasedOn = Carbon::parse($data['purchased_on'])->toDateString();
            $purchase = Purchase::query()->create([
                'branch_id' => $branchId,
                'supplier_id' => $supplierId ?: null,
                'user_id' => $user->id,
                'reference' => $this->nextReference(Purchase::class, 'PO-'),
                'purchased_on' => $purchasedOn,
                'total' => 0,
                'notes' => $data['notes'] ?? null,
            ]);

            $total = 0;

            foreach ($data['lines'] as $line) {
                $product = Product::query()->findOrFail($line['product_id']);
                $qty = (int) $line['quantity'];
                $cost = round((float) $line['unit_cost'], 2);
                $lineTotal = round($cost * $qty, 2);

                PurchaseItem::query()->create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'total' => $lineTotal,
                ]);

                if ($product->tracksImei()) {
                    $imeis = preg_split('/[\s,]+/', (string) ($line['imeis'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];

                    if (count($imeis) !== $qty) {
                        throw ValidationException::withMessages([
                            'lines' => "Enter exactly {$qty} IMEI(s) for {$product->name}.",
                        ]);
                    }

                    $this->stock->receiveImeis(
                        $product,
                        $branchId,
                        $imeis,
                        $cost,
                        $user,
                        $purchase,
                        $supplierId ? (int) $supplierId : null,
                        $purchase->purchased_on,
                    );
                } else {
                    $this->stock->receiveQuantity($product, $branchId, $qty, $cost, $user, $purchase);
                }

                $product->update(['cost_price' => $cost]);
                $total += $lineTotal;
            }

            $purchase->update(['total' => round($total, 2)]);
            $this->activity->log(
                'stock.in',
                "Stock in {$purchase->reference} for ".money($purchase->total),
                $purchase,
                [],
                $user,
                $branchId,
            );

            return $purchase->fresh(['supplier', 'items.product']);
        });
    }

    /**
     * @param  list<array{purchase_item_id: int, quantity?: int, unit_ids?: list<int>}>  $lines
     */
    public function returnToSupplier(User $user, Purchase $purchase, array $lines, string $returnedOn, ?string $notes = null): PurchaseReturn
    {
        return DB::transaction(function () use ($user, $purchase, $lines, $returnedOn, $notes) {
            if (! $purchase->supplier_id) {
                throw ValidationException::withMessages([
                    'supplier' => 'This purchase has no supplier, so it cannot be returned to one.',
                ]);
            }

            $purchase->load('items.product');
            $return = PurchaseReturn::query()->create([
                'purchase_id' => $purchase->id,
                'supplier_id' => $purchase->supplier_id,
                'branch_id' => $purchase->branch_id,
                'user_id' => $user->id,
                'reference' => $this->nextReference(PurchaseReturn::class, 'PR-'),
                'returned_on' => Carbon::parse($returnedOn)->toDateString(),
                'total' => 0,
                'notes' => $notes,
            ]);

            $total = 0;
            $count = 0;

            foreach ($lines as $line) {
                $item = $purchase->items->firstWhere('id', (int) ($line['purchase_item_id'] ?? 0));

                if (! $item || ! $item->product) {
                    throw ValidationException::withMessages(['lines' => 'One of the lines is not on this purchase.']);
                }

                $product = $item->product;
                $already = (int) PurchaseReturnItem::query()->where('purchase_item_id', $item->id)->sum('quantity');
                $remaining = (int) $item->quantity - $already;
                $cost = round((float) $item->unit_cost, 2);

                if ($product->tracksImei()) {
                    $unitIds = array_values(array_unique(array_map('intval', $line['unit_ids'] ?? [])));

                    if ($unitIds === []) {
                        continue;
                    }

                    if (count($unitIds) > $remaining) {
                        throw ValidationException::withMessages([
                            'lines' => "Only {$remaining} of {$product->name} can still be returned from this purchase.",
                        ]);
                    }

                    foreach ($unitIds as $unitId) {
                        $unit = ProductUnit::query()->lockForUpdate()->find($unitId);
                        $belongs = $unit && StockMovement::query()
                            ->where('reference_type', $purchase->getMorphClass())
                            ->where('reference_id', $purchase->id)
                            ->where('product_unit_id', $unit->id)
                            ->where('type', 'purchase')
                            ->exists();

                        if (! $unit || ! $belongs || (int) $unit->product_id !== (int) $product->id) {
                            throw ValidationException::withMessages([
                                'lines' => 'Choose a handset that came in on this purchase.',
                            ]);
                        }

                        $this->stock->returnUnit($unit, (int) $purchase->branch_id, $user, $return);
                        PurchaseReturnItem::query()->create([
                            'purchase_return_id' => $return->id,
                            'purchase_item_id' => $item->id,
                            'product_id' => $product->id,
                            'product_unit_id' => $unit->id,
                            'quantity' => 1,
                            'unit_cost' => $cost,
                            'total' => $cost,
                        ]);
                        $total += $cost;
                        $count++;
                    }

                    continue;
                }

                $qty = (int) ($line['quantity'] ?? 0);

                if ($qty < 1) {
                    continue;
                }

                if ($qty > $remaining) {
                    throw ValidationException::withMessages([
                        'lines' => "Only {$remaining} of {$product->name} can still be returned from this purchase.",
                    ]);
                }

                $this->stock->returnQuantity($product, (int) $purchase->branch_id, $qty, $user, $return, $cost);
                $lineTotal = round($cost * $qty, 2);
                PurchaseReturnItem::query()->create([
                    'purchase_return_id' => $return->id,
                    'purchase_item_id' => $item->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'total' => $lineTotal,
                ]);
                $total += $lineTotal;
                $count += $qty;
            }

            if ($count < 1) {
                throw ValidationException::withMessages(['lines' => 'Choose at least one item to return.']);
            }

            $return->update(['total' => round($total, 2)]);
            $this->activity->log(
                'purchase.returned',
                "Returned {$return->reference} to {$purchase->supplier?->name} for ".money($return->total),
                $return,
                [],
                $user,
                (int) $purchase->branch_id,
            );

            return $return->fresh(['items.product', 'supplier']);
        });
    }

    public function pay(Supplier $supplier, User $user, int $branchId, float $amount, string $method, string $paidOn, ?string $reference = null, ?string $notes = null): SupplierPayment
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Enter a payment amount.']);
        }

        $payment = SupplierPayment::query()->create([
            'supplier_id' => $supplier->id,
            'branch_id' => $branchId,
            'user_id' => $user->id,
            'method' => $method,
            'amount' => round($amount, 2),
            'reference' => $reference,
            'paid_on' => Carbon::parse($paidOn)->toDateString(),
            'notes' => $notes,
        ]);

        $this->activity->log(
            'supplier.paid',
            "Paid {$supplier->name} ".money($payment->amount),
            $supplier,
            [],
            $user,
            $branchId,
        );

        return $payment;
    }

    private function nextReference(string $model, string $prefix): string
    {
        $last = $model::query()->lockForUpdate()->orderByDesc('id')->value('reference');
        $next = $last ? ((int) substr((string) $last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
