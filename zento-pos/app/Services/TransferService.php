<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Transfer;
use App\Models\TransferItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferService
{
    public function __construct(
        private StockService $stock,
        private ActivityLogger $activity,
    ) {}

    public function create(User $user, int $fromBranchId, int $toBranchId, array $lines, ?string $notes = null): Transfer
    {
        if ($fromBranchId === $toBranchId) {
            throw ValidationException::withMessages(['to_branch_id' => 'Choose a different destination branch.']);
        }

        return DB::transaction(function () use ($user, $fromBranchId, $toBranchId, $lines, $notes) {
            if ($lines === []) {
                throw ValidationException::withMessages(['lines' => 'Add at least one product to transfer.']);
            }

            $transfer = Transfer::query()->create([
                'reference' => $this->nextReference(),
                'from_branch_id' => $fromBranchId,
                'to_branch_id' => $toBranchId,
                'status' => 'pending',
                'notes' => $notes,
                'created_by' => $user->id,
            ]);

            foreach ($lines as $line) {
                $product = Product::query()->find($line['product_id'] ?? null);

                if (! $product) {
                    throw ValidationException::withMessages(['lines' => 'A selected product no longer exists.']);
                }

                if ($product->tracksImei()) {
                    $unit = ProductUnit::query()->lockForUpdate()->find($line['product_unit_id'] ?? null);

                    if (! $unit || (int) $unit->product_id !== (int) $product->id || $unit->status !== 'in_stock' || (int) $unit->branch_id !== $fromBranchId) {
                        throw ValidationException::withMessages(['lines' => "IMEI for {$product->name} is not in stock at the source branch."]);
                    }

                    $busy = TransferItem::query()
                        ->where('product_unit_id', $unit->id)
                        ->whereHas('transfer', fn ($query) => $query->whereIn('status', ['pending', 'in_transit']))
                        ->exists();

                    if ($busy) {
                        throw ValidationException::withMessages(['lines' => "IMEI {$unit->imei} is already on another transfer."]);
                    }

                    TransferItem::query()->create([
                        'transfer_id' => $transfer->id,
                        'product_id' => $product->id,
                        'product_unit_id' => $unit->id,
                        'quantity' => 1,
                    ]);
                } else {
                    $qty = (int) ($line['quantity'] ?? 0);

                    if ($qty < 1) {
                        throw ValidationException::withMessages(['lines' => "Enter a quantity for {$product->name}."]);
                    }

                    $this->stock->assertQuantity($product, $fromBranchId, $qty);

                    TransferItem::query()->create([
                        'transfer_id' => $transfer->id,
                        'product_id' => $product->id,
                        'quantity' => $qty,
                    ]);
                }
            }

            $this->activity->log('transfer.created', "Transfer {$transfer->reference} created", $transfer, [], $user, $fromBranchId);

            return $transfer->load('items.product', 'items.unit', 'fromBranch', 'toBranch');
        });
    }

    public function send(User $user, int $fromBranchId, int $toBranchId, array $lines, ?string $notes = null): Transfer
    {
        return DB::transaction(function () use ($user, $fromBranchId, $toBranchId, $lines, $notes) {
            $transfer = $this->create($user, $fromBranchId, $toBranchId, $lines, $notes);
            $this->dispatch($transfer, $user);

            return $this->receive($transfer, $user, true);
        });
    }

    public function dispatch(Transfer $transfer, User $user): Transfer
    {
        return DB::transaction(function () use ($transfer, $user) {
            $transfer = Transfer::query()->whereKey($transfer->id)->lockForUpdate()->firstOrFail();

            if ($transfer->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Only a pending transfer can be sent.']);
            }

            $transfer->load('items.product', 'items.unit');

            foreach ($transfer->items as $item) {
                if ($item->unit) {
                    $unit = ProductUnit::query()->whereKey($item->product_unit_id)->lockForUpdate()->first();

                    if (! $unit || $unit->status !== 'in_stock' || (int) $unit->branch_id !== (int) $transfer->from_branch_id) {
                        throw ValidationException::withMessages(['status' => "IMEI {$item->unit->imei} is no longer available."]);
                    }

                    $unit->update(['status' => 'transferred']);
                    $this->stock->record($transfer->from_branch_id, $item->product, -1, 'transfer_out', $user, $unit, $transfer);
                } else {
                    $this->stock->assertQuantity($item->product, $transfer->from_branch_id, $item->quantity);
                    $this->stock->record($transfer->from_branch_id, $item->product, -$item->quantity, 'transfer_out', $user, null, $transfer);
                }
            }

            $transfer->update([
                'status' => 'in_transit',
                'dispatched_by' => $user->id,
                'dispatched_at' => now(),
            ]);

            $this->activity->log('transfer.dispatched', "Transfer {$transfer->reference} is in transit", $transfer, [], $user, $transfer->from_branch_id);

            return $transfer;
        });
    }

    public function receive(Transfer $transfer, User $user, bool $force = false): Transfer
    {
        return DB::transaction(function () use ($transfer, $user, $force) {
            $transfer = Transfer::query()->whereKey($transfer->id)->lockForUpdate()->firstOrFail();

            if ($transfer->status !== 'in_transit') {
                throw ValidationException::withMessages(['status' => 'Only an in-transit transfer can be received.']);
            }

            $branchId = \App\Support\BranchContext::id();

            if (! $force && $branchId && (int) $branchId !== (int) $transfer->to_branch_id && ! $user->isOwner()) {
                throw ValidationException::withMessages(['status' => 'Switch to the destination branch to receive this transfer.']);
            }

            $transfer->load('items.product', 'items.unit');

            foreach ($transfer->items as $item) {
                if ($item->unit) {
                    $unit = ProductUnit::query()->whereKey($item->product_unit_id)->lockForUpdate()->first();
                    $unit->update([
                        'status' => 'in_stock',
                        'branch_id' => $transfer->to_branch_id,
                    ]);
                    $this->stock->record($transfer->to_branch_id, $item->product, 1, 'transfer_in', $user, $unit, $transfer);
                } else {
                    $this->stock->record($transfer->to_branch_id, $item->product, $item->quantity, 'transfer_in', $user, null, $transfer);
                }
            }

            $transfer->update([
                'status' => 'received',
                'received_by' => $user->id,
                'received_at' => now(),
            ]);

            $this->activity->log('transfer.received', "Transfer {$transfer->reference} received", $transfer, [], $user, $transfer->to_branch_id);

            return $transfer;
        });
    }

    private function nextReference(): string
    {
        $last = Transfer::query()->lockForUpdate()->orderByDesc('id')->value('reference');
        $next = $last ? ((int) substr($last, 4)) + 1 : 1;

        return 'TRF-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
