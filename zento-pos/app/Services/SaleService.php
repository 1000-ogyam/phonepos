<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(
        private StockService $stock,
        private ActivityLogger $activity,
    ) {}

    public function ensureSaleColumns(): void
    {
        if (! Schema::hasColumn('sale_items', 'list_price')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->decimal('list_price', 12, 2)->nullable()->after('quantity');
            });
        }
    }

    public function checkout(User $user, int $branchId, array $data): Sale
    {
        $this->ensureSaleColumns();
        $clientRef = trim((string) ($data['client_ref'] ?? ''));
        $data['client_ref'] = $clientRef !== '' ? $clientRef : null;

        if ($data['client_ref']) {
            $existing = $this->findClientSale($data['client_ref']);

            if ($existing) {
                return $existing;
            }
        }

        try {
            return DB::transaction(function () use ($user, $branchId, $data) {
                if ($data['client_ref']) {
                    $existing = Sale::query()->where('client_ref', $data['client_ref'])->lockForUpdate()->first();

                    if ($existing) {
                        return $existing->load(['items.product', 'payments', 'customer', 'user', 'branch']);
                    }
                }

                $items = $data['items'] ?? [];

            if ($items === []) {
                throw ValidationException::withMessages(['items' => 'Add at least one item before checkout.']);
            }

            $soldAt = $this->soldAt($user, $data);
            $productIds = collect($items)->pluck('product_id')->filter()->unique()->all();
            $products = Product::query()->whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

            $lines = [];
            $seenUnits = [];

            foreach ($items as $index => $item) {
                $product = $products->get((int) ($item['product_id'] ?? 0));

                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages(['items' => 'One of the products is no longer available.']);
                }

                $qty = (int) ($item['qty'] ?? 0);
                $unitPrice = round((float) ($item['unit_price'] ?? 0), 2);
                $discount = round((float) ($item['discount'] ?? 0), 2);

                if ($qty < 1 || $unitPrice < 0 || $discount < 0) {
                    throw ValidationException::withMessages(['items' => 'Check quantities, prices, and discounts.']);
                }

                $gross = round($unitPrice * $qty, 2);

                if ($discount > $gross) {
                    throw ValidationException::withMessages(['items' => "Discount is higher than the line total for {$product->name}."]);
                }

                $unit = null;

                if ($product->tracksImei()) {
                    if ($qty !== 1) {
                        throw ValidationException::withMessages(['items' => "{$product->name} must be sold as a single IMEI."]);
                    }

                    $unitId = (int) ($item['product_unit_id'] ?? 0);
                    $unit = ProductUnit::query()->whereKey($unitId)->lockForUpdate()->first();

                    if (! $unit || (int) $unit->product_id !== (int) $product->id) {
                        throw ValidationException::withMessages(['imei' => "Select the IMEI for {$product->name}."]);
                    }

                    if (isset($seenUnits[$unit->id])) {
                        throw ValidationException::withMessages(['imei' => "IMEI {$unit->imei} is in the cart twice."]);
                    }

                    $seenUnits[$unit->id] = true;
                    $cost = (float) $unit->cost_price;
                } else {
                    $this->stock->assertQuantity($product, $branchId, $qty);
                    $cost = (float) $product->cost_price;
                }

                $lines[] = [
                    'product' => $product,
                    'unit' => $unit,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'discount' => $discount,
                    'cost' => $cost,
                    'total' => round($gross - $discount, 2),
                ];
            }

            $subtotal = round(collect($lines)->sum('total'), 2);
            $orderDiscount = round((float) ($data['order_discount'] ?? 0), 2);

            if ($orderDiscount < 0 || $orderDiscount > $subtotal) {
                throw ValidationException::withMessages(['order_discount' => 'Order discount cannot exceed the subtotal.']);
            }

            $taxable = round($subtotal - $orderDiscount, 2);
            $rate = tax_rate();
            $tax = round($taxable * ($rate / 100), 2);
            $total = round($taxable + $tax, 2);

            $customer = null;

            if (! empty($data['customer_id'])) {
                $customer = Customer::query()->find($data['customer_id']);

                if (! $customer) {
                    throw ValidationException::withMessages(['customer_id' => 'Choose a valid customer.']);
                }
            }

            [$payments, $tendered, $change] = $this->paymentsFor($data, $total, $customer);

            $amountPaid = round(collect($payments)->sum('amount'), 2);

            $sale = Sale::query()->create([
                'branch_id' => $branchId,
                'customer_id' => $customer?->id,
                'user_id' => $user->id,
                'receipt_no' => $this->nextReceiptNumber($soldAt),
                'client_ref' => $data['client_ref'],
                'subtotal' => $subtotal,
                'discount' => $orderDiscount,
                'tax' => $tax,
                'total' => $total,
                'amount_paid' => $amountPaid,
                'tendered' => $tendered,
                'change_due' => $change,
                'payment_method' => $data['payment_method'],
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
                'sold_at' => $soldAt,
            ]);

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];
                /** @var ProductUnit|null $unit */
                $unit = $line['unit'];

                $saleItem = SaleItem::query()->create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'product_unit_id' => $unit?->id,
                    'description' => trim($product->name.' '.($product->model ?? '')),
                    'imei' => $unit?->imei,
                    'quantity' => $line['qty'],
                    'list_price' => (float) $product->selling_price,
                    'unit_price' => $line['unit_price'],
                    'discount' => $line['discount'],
                    'cost_price' => $line['cost'],
                    'total' => $line['total'],
                ]);

                if ($unit) {
                    $this->stock->sellUnit($unit, $branchId, $user, $saleItem, $soldAt);
                } else {
                    $this->stock->sellQuantity($product, $branchId, $line['qty'], $user, $saleItem);
                }
            }

            foreach ($payments as $payment) {
                if ($payment['amount'] <= 0) {
                    continue;
                }

                Payment::query()->create([
                    'sale_id' => $sale->id,
                    'customer_id' => $customer?->id,
                    'branch_id' => $branchId,
                    'user_id' => $user->id,
                    'method' => $payment['method'],
                    'amount' => $payment['amount'],
                    'reference' => $payment['reference'] ?? null,
                    'paid_at' => $soldAt,
                ]);
            }

            $this->activity->log(
                'sale.created',
                "Sale {$sale->receipt_no} for ".money($sale->total),
                $sale,
                ['total' => $sale->total, 'method' => $sale->payment_method],
                $user,
                $branchId,
            );

            $this->logTillChanges($sale->load('items'), $user, $branchId);

            return $sale->load(['items.product', 'payments', 'customer', 'user', 'branch']);
            });
        } catch (UniqueConstraintViolationException $exception) {
            if ($data['client_ref']) {
                $existing = $this->findClientSale($data['client_ref']);

                if ($existing) {
                    return $existing;
                }
            }

            throw $exception;
        }
    }

    private function findClientSale(string $clientRef): ?Sale
    {
        return Sale::query()
            ->where('client_ref', $clientRef)
            ->first()
            ?->load(['items.product', 'payments', 'customer', 'user', 'branch']);
    }

    public function update(Sale $sale, User $user, array $data): Sale
    {
        abort_unless($user->isOwner(), 403);
        $this->ensureSaleColumns();

        return DB::transaction(function () use ($sale, $user, $data) {
            $sale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            $sale->load(['items.product', 'items.unit', 'payments', 'customer']);

            $before = $this->saleSnapshot($sale);
            $kept = [];

            foreach ($data['items'] ?? [] as $row) {
                if (! empty($row['remove'])) {
                    continue;
                }

                $item = $sale->items->firstWhere('id', (int) ($row['id'] ?? 0));

                if (! $item) {
                    throw ValidationException::withMessages(['items' => 'One of the sale lines is no longer on this receipt.']);
                }

                $kept[] = $item->id;
                $qty = (int) ($row['quantity'] ?? 0);
                $unitPrice = round((float) ($row['unit_price'] ?? 0), 2);
                $discount = round((float) ($row['discount'] ?? 0), 2);

                if ($qty < 1 || $unitPrice < 0 || $discount < 0) {
                    throw ValidationException::withMessages(['items' => 'Check quantities, prices, and discounts.']);
                }

                if ($item->product_unit_id && $qty !== 1) {
                    throw ValidationException::withMessages(['items' => "{$item->description} stays as one IMEI."]);
                }

                $gross = round($unitPrice * $qty, 2);

                if ($discount > $gross) {
                    throw ValidationException::withMessages(['items' => "Discount is higher than the line total for {$item->description}."]);
                }

                if (! $item->product_unit_id && $qty !== (int) $item->quantity) {
                    $this->adjustSoldQuantity($item, $qty, $user, $sale);
                }

                $item->update([
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'discount' => $discount,
                    'total' => round($gross - $discount, 2),
                    'list_price' => $item->list_price ?? $item->catalogPrice(),
                ]);
            }

            foreach ($sale->items as $item) {
                if (! in_array($item->id, $kept, true)) {
                    $this->restockSaleItem($item, $user, $sale);
                    $item->delete();
                }
            }

            $sale->load('items');

            if ($sale->items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Keep at least one item on the sale.']);
            }

            $subtotal = round((float) $sale->items->sum('total'), 2);
            $orderDiscount = round((float) ($data['order_discount'] ?? 0), 2);

            if ($orderDiscount < 0 || $orderDiscount > $subtotal) {
                throw ValidationException::withMessages(['order_discount' => 'Order discount cannot exceed the subtotal.']);
            }

            $taxable = round($subtotal - $orderDiscount, 2);
            $tax = round($taxable * (tax_rate() / 100), 2);
            $total = round($taxable + $tax, 2);
            $customer = null;

            if (! empty($data['customer_id'])) {
                $customer = Customer::query()->find($data['customer_id']);

                if (! $customer || ($customer->branch_id && (int) $customer->branch_id !== (int) $sale->branch_id)) {
                    throw ValidationException::withMessages(['customer_id' => 'Choose a customer from this shop.']);
                }
            }

            $soldAt = Carbon::parse($data['sold_at'])->timezone(config('zento.timezone', 'Africa/Accra'));
            [$payments, $tendered, $change] = $this->paymentsFor($data, $total, $customer);
            $amountPaid = round(collect($payments)->sum('amount'), 2);

            $sale->payments()->delete();

            foreach ($payments as $payment) {
                if ($payment['amount'] <= 0) {
                    continue;
                }

                Payment::query()->create([
                    'sale_id' => $sale->id,
                    'customer_id' => $customer?->id,
                    'branch_id' => $sale->branch_id,
                    'user_id' => $user->id,
                    'method' => $payment['method'],
                    'amount' => $payment['amount'],
                    'reference' => $payment['reference'] ?? null,
                    'paid_at' => $soldAt,
                ]);
            }

            $sale->update([
                'customer_id' => $customer?->id,
                'subtotal' => $subtotal,
                'discount' => $orderDiscount,
                'tax' => $tax,
                'total' => $total,
                'amount_paid' => $amountPaid,
                'tendered' => $tendered,
                'change_due' => $change,
                'payment_method' => $data['payment_method'],
                'notes' => $data['notes'] ?? null,
                'sold_at' => $soldAt,
            ]);

            foreach ($sale->items as $item) {
                if ($item->unit) {
                    $item->unit->update(['sold_at' => $soldAt]);
                }
            }

            $sale->load(['items.product', 'items.unit', 'payments', 'customer', 'user', 'branch']);
            $after = $this->saleSnapshot($sale);

            $this->activity->log(
                'sale.updated',
                $user->name.' edited sale '.$sale->receipt_no.' from '.money($before['total']).' to '.money($after['total']),
                $sale,
                ['before' => $before, 'after' => $after],
                $user,
                $sale->branch_id,
            );

            $this->logEditedPrices($sale, $user, $before, $after);

            return $sale;
        });
    }

    private function soldAt(User $user, array $data): Carbon
    {
        $zone = config('zento.timezone', 'Africa/Accra');
        $now = now($zone);

        if (! $user->isOwner()) {
            if (empty($data['sold_at'])) {
                return $now;
            }

            $given = Carbon::parse($data['sold_at'])->timezone($zone);

            return $given->isSameDay($now) ? $given : $now;
        }

        return empty($data['sold_at']) ? $now : Carbon::parse($data['sold_at']);
    }

    public function receiveCustomerPayment(Customer $customer, User $user, int $branchId, float $amount, string $method, ?string $reference = null): Payment
    {
        return DB::transaction(function () use ($customer, $user, $branchId, $amount, $method, $reference) {
            $balance = $customer->outstandingBalance();

            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Enter a payment amount.']);
            }

            if ($amount - $balance > 0.009) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment is higher than the outstanding balance of '.money($balance).'.',
                ]);
            }

            $payment = Payment::query()->create([
                'customer_id' => $customer->id,
                'branch_id' => $branchId,
                'user_id' => $user->id,
                'method' => $method,
                'amount' => $amount,
                'reference' => $reference,
                'paid_at' => now(),
            ]);

            $this->activity->log(
                'customer.payment',
                "Received ".money($amount)." from {$customer->name}",
                $customer,
                [],
                $user,
                $branchId,
            );

            return $payment;
        });
    }

    /**
     * @return array{0: list<array{method: string, amount: float, reference: ?string}>, 1: ?float, 2: float}
     */
    private function paymentsFor(array $data, float $total, ?Customer $customer): array
    {
        $method = $data['payment_method'] ?? 'cash';
        $allowed = payment_methods();

        if ($method !== 'split' && ! in_array($method, $allowed, true)) {
            throw ValidationException::withMessages(['payment_method' => 'That payment method is turned off in settings.']);
        }

        if ($method === 'split') {
            $rows = collect($data['payments'] ?? [])
                ->filter(fn ($row) => (float) ($row['amount'] ?? 0) > 0)
                ->map(function ($row) use ($allowed) {
                    $rowMethod = $row['method'] ?? '';

                    if (! in_array($rowMethod, $allowed, true)) {
                        throw ValidationException::withMessages(['payments' => 'Split payments can only use enabled methods.']);
                    }

                    return [
                        'method' => $rowMethod,
                        'amount' => round((float) $row['amount'], 2),
                        'reference' => $row['reference'] ?? null,
                    ];
                })
                ->values();

            if ($rows->count() < 2) {
                throw ValidationException::withMessages(['payments' => 'A split payment needs at least two amounts.']);
            }

            $sum = round((float) $rows->sum('amount'), 2);

            if ($sum - $total > 0.009) {
                throw ValidationException::withMessages(['payments' => 'Split payments are higher than the total.']);
            }

            if ($total - $sum > 0.009 && ! $customer) {
                throw ValidationException::withMessages(['payments' => 'Split payments must equal the total unless a customer is taking the balance.']);
            }

            return [$rows->all(), null, 0.0];
        }

        $tendered = isset($data['tendered']) && $data['tendered'] !== '' && $data['tendered'] !== null
            ? round((float) $data['tendered'], 2)
            : $total;

        if ($method !== 'cash') {
            $tendered = $total;
        }

        if ($tendered < 0) {
            throw ValidationException::withMessages(['tendered' => 'Amount received cannot be negative.']);
        }

        $change = 0.0;
        $paid = $tendered;

        if ($tendered + 0.009 >= $total) {
            $paid = $total;
            $change = $method === 'cash' ? round($tendered - $total, 2) : 0.0;
        } elseif (! $customer) {
            throw ValidationException::withMessages([
                'tendered' => 'Amount received is less than the total. Choose a customer to leave a balance.',
            ]);
        }

        return [[
            [
                'method' => $method,
                'amount' => round($paid, 2),
                'reference' => $data['reference'] ?? null,
            ],
        ], $method === 'cash' ? $tendered : null, $change];
    }

    private function logTillChanges(Sale $sale, User $user, int $branchId): void
    {
        foreach ($sale->items as $item) {
            $catalog = $item->catalogPrice();
            $sold = (float) $item->unit_price;
            $discount = (float) $item->discount;

            if (abs($catalog - $sold) > 0.009) {
                $this->activity->log(
                    'sale.price_changed',
                    $user->name.' sold '.$item->description.' at '.money($sold).' instead of '.money($catalog).' on '.$sale->receipt_no,
                    $sale,
                    [
                        'item_id' => $item->id,
                        'description' => $item->description,
                        'list_price' => $catalog,
                        'unit_price' => $sold,
                    ],
                    $user,
                    $branchId,
                );
            }

            if ($discount > 0.009) {
                $this->activity->log(
                    'sale.discount',
                    $user->name.' discounted '.$item->description.' by '.money($discount).' on '.$sale->receipt_no,
                    $sale,
                    [
                        'item_id' => $item->id,
                        'description' => $item->description,
                        'discount' => $discount,
                    ],
                    $user,
                    $branchId,
                );
            }
        }

        if ((float) $sale->discount > 0.009) {
            $this->activity->log(
                'sale.discount',
                $user->name.' gave an order discount of '.money($sale->discount).' on '.$sale->receipt_no,
                $sale,
                ['discount' => (float) $sale->discount],
                $user,
                $branchId,
            );
        }
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function logEditedPrices(Sale $sale, User $user, array $before, array $after): void
    {
        $beforeItems = collect($before['items'] ?? [])->keyBy('id');

        foreach ($after['items'] ?? [] as $item) {
            $old = $beforeItems->get($item['id']);

            if (! $old) {
                continue;
            }

            if (abs((float) $old['unit_price'] - (float) $item['unit_price']) > 0.009) {
                $this->activity->log(
                    'sale.price_changed',
                    $user->name.' changed '.$item['description'].' on '.$sale->receipt_no.' from '.money($old['unit_price']).' to '.money($item['unit_price']),
                    $sale,
                    ['item_id' => $item['id'], 'from' => $old['unit_price'], 'to' => $item['unit_price']],
                    $user,
                    $sale->branch_id,
                );
            }

            if (abs((float) $old['discount'] - (float) $item['discount']) > 0.009) {
                $this->activity->log(
                    'sale.discount',
                    $user->name.' changed the discount on '.$item['description'].' for '.$sale->receipt_no.' from '.money($old['discount']).' to '.money($item['discount']),
                    $sale,
                    ['item_id' => $item['id'], 'from' => $old['discount'], 'to' => $item['discount']],
                    $user,
                    $sale->branch_id,
                );
            }
        }

        if (abs((float) ($before['discount'] ?? 0) - (float) ($after['discount'] ?? 0)) > 0.009) {
            $this->activity->log(
                'sale.discount',
                $user->name.' changed the order discount on '.$sale->receipt_no.' from '.money($before['discount'] ?? 0).' to '.money($after['discount'] ?? 0),
                $sale,
                ['from' => $before['discount'] ?? 0, 'to' => $after['discount'] ?? 0],
                $user,
                $sale->branch_id,
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function saleSnapshot(Sale $sale): array
    {
        return [
            'sold_at' => optional($sale->sold_at)?->toDateTimeString(),
            'customer' => $sale->customer?->name,
            'discount' => (float) $sale->discount,
            'total' => (float) $sale->total,
            'payment_method' => $sale->payment_method,
            'items' => $sale->items->map(fn (SaleItem $item) => [
                'id' => $item->id,
                'description' => $item->description,
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'discount' => (float) $item->discount,
                'total' => (float) $item->total,
            ])->values()->all(),
        ];
    }

    private function adjustSoldQuantity(SaleItem $item, int $quantity, User $user, Sale $sale): void
    {
        $product = $item->product;

        if (! $product) {
            throw ValidationException::withMessages(['items' => 'A product on this sale is missing.']);
        }

        $delta = $quantity - (int) $item->quantity;

        if ($delta > 0) {
            $this->stock->sellQuantity($product, (int) $sale->branch_id, $delta, $user, $item);

            return;
        }

        $this->stock->record(
            (int) $sale->branch_id,
            $product,
            abs($delta),
            'return',
            $user,
            null,
            $item,
            'Sale '.$sale->receipt_no.' edited',
            (float) $item->cost_price,
        );
    }

    private function restockSaleItem(SaleItem $item, User $user, Sale $sale): void
    {
        $product = $item->product;

        if (! $product) {
            throw ValidationException::withMessages(['items' => 'A product on this sale is missing.']);
        }

        if ($item->product_unit_id) {
            $unit = $item->unit;

            if (! $unit || $unit->status !== 'sold' || (int) $unit->sale_item_id !== (int) $item->id) {
                throw ValidationException::withMessages(['items' => "IMEI {$item->imei} cannot go back to stock from this sale."]);
            }

            $unit->update([
                'status' => 'in_stock',
                'sold_at' => null,
                'sale_item_id' => null,
            ]);
            $this->stock->record(
                (int) $sale->branch_id,
                $product,
                1,
                'return',
                $user,
                $unit,
                $item,
                'Removed from sale '.$sale->receipt_no,
                (float) $item->cost_price,
            );

            return;
        }

        $this->stock->record(
            (int) $sale->branch_id,
            $product,
            (int) $item->quantity,
            'return',
            $user,
            null,
            $item,
            'Removed from sale '.$sale->receipt_no,
            (float) $item->cost_price,
        );
    }

    private function nextReceiptNumber(Carbon $soldAt): string
    {
        $prefix = 'RCP-'.$soldAt->format('Ymd').'-';
        $last = Sale::query()
            ->where('receipt_no', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('receipt_no');

        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
