<?php

namespace App\Services;

use App\Models\Dealer;
use App\Models\DealerPayment;
use App\Models\DealerSupply;
use App\Models\DealerSupplyItem;
use App\Models\ProductUnit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DealerService
{
    public function __construct(
        private StockService $stock,
        private ActivityLogger $activity,
    ) {}

    /**
     * @param  list<array{product_unit_id: int, agreed_price: float}>  $lines
     */
    public function supply(Dealer $dealer, User $user, array $lines, ?string $notes = null): DealerSupply
    {
        return DB::transaction(function () use ($dealer, $user, $lines, $notes) {
            if ($lines === []) {
                throw ValidationException::withMessages(['units' => 'Select at least one phone to supply.']);
            }

            $branchId = (int) $dealer->branch_id;

            $supply = DealerSupply::query()->create([
                'dealer_id' => $dealer->id,
                'branch_id' => $branchId,
                'user_id' => $user->id,
                'notes' => $notes,
                'supplied_at' => now(),
            ]);

            foreach ($lines as $line) {
                $unit = ProductUnit::query()->with('product')->lockForUpdate()->find($line['product_unit_id'] ?? null);
                $price = round((float) ($line['agreed_price'] ?? 0), 2);

                if (! $unit || ! $unit->product?->tracksImei()) {
                    throw ValidationException::withMessages(['units' => 'Each supplied line must be an in-stock phone.']);
                }

                if ($unit->status !== 'in_stock' || (int) $unit->branch_id !== $branchId) {
                    throw ValidationException::withMessages(['units' => "IMEI {$unit->imei} is not available at this dealer's branch."]);
                }

                if ($price < 0) {
                    throw ValidationException::withMessages(['units' => 'Agreed price cannot be negative.']);
                }

                $unit->update([
                    'status' => 'with_dealer',
                    'dealer_id' => $dealer->id,
                ]);

                $item = DealerSupplyItem::query()->create([
                    'dealer_supply_id' => $supply->id,
                    'product_unit_id' => $unit->id,
                    'product_id' => $unit->product_id,
                    'agreed_price' => $price,
                    'status' => 'with_dealer',
                ]);

                $this->stock->record($branchId, $unit->product, -1, 'dealer_supply', $user, $unit, $item, null, (float) $unit->cost_price);
            }

            $this->activity->log(
                'dealer.supply',
                "Supplied ".count($lines)." phone(s) to {$dealer->name}",
                $dealer,
                [],
                $user,
                $branchId,
            );

            return $supply->load('items.unit', 'items.product');
        });
    }

    public function returnItem(DealerSupplyItem $item, User $user): void
    {
        DB::transaction(function () use ($item, $user) {
            $item = DealerSupplyItem::query()->with(['unit.product', 'supply.dealer'])->lockForUpdate()->findOrFail($item->id);

            if ($item->status !== 'with_dealer' || ! $item->unit || $item->unit->status !== 'with_dealer') {
                throw ValidationException::withMessages(['item' => 'That phone is not currently with the dealer.']);
            }

            $branchId = (int) $item->supply->branch_id;

            $item->unit->update([
                'status' => 'in_stock',
                'dealer_id' => null,
                'branch_id' => $branchId,
            ]);

            $item->update([
                'status' => 'returned',
                'returned_at' => now(),
            ]);

            $this->stock->record($branchId, $item->unit->product, 1, 'dealer_return', $user, $item->unit, $item);

            $this->activity->log(
                'dealer.return',
                "IMEI {$item->unit->imei} returned from {$item->supply->dealer->name}",
                $item->supply->dealer,
                [],
                $user,
                $branchId,
            );
        });
    }

    public function takePayment(Dealer $dealer, User $user, float $amount, string $method, ?string $note = null): DealerPayment
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Enter a payment amount.']);
        }

        $payment = DealerPayment::query()->create([
            'dealer_id' => $dealer->id,
            'branch_id' => $dealer->branch_id,
            'user_id' => $user->id,
            'amount' => $amount,
            'method' => $method,
            'note' => $note,
            'paid_at' => now(),
        ]);

        $this->activity->log(
            'dealer.payment',
            "Received ".money($amount)." from dealer {$dealer->name}",
            $dealer,
            [],
            $user,
            $dealer->branch_id,
        );

        return $payment;
    }
}
