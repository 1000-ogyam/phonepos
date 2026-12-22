<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleCorrectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_a_till_price_and_discount_change_is_kept_for_the_owner(): void
    {
        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        $product = Product::query()->where('sku', 'ACC-CABLE')->first();

        $this->actingAs($cashier)->post(route('pos.checkout'), [
            'items_json' => json_encode([[
                'product_id' => $product->id,
                'qty' => 1,
                'unit_price' => 30,
                'discount' => 2,
            ]]),
            'payment_method' => 'cash',
            'tendered' => 28,
            'order_discount' => 1,
            'client_ref' => 'price-change-1',
        ])->assertRedirect();

        $sale = Sale::query()->where('client_ref', 'price-change-1')->first();
        $this->assertNotNull($sale);
        $this->assertSame('35.00', $sale->items()->first()->list_price);
        $this->assertTrue(ActivityLog::query()->where('action', 'sale.price_changed')->where('subject_id', $sale->id)->exists());
        $this->assertTrue(ActivityLog::query()->where('action', 'sale.discount')->where('subject_id', $sale->id)->exists());

        $this->actingAs($owner)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee('Price and discount on this sale')
            ->assertSee('sold at')
            ->assertSee('Edit sale');

        $this->actingAs($owner)->get(route('activity.index', ['q' => $sale->receipt_no]))
            ->assertOk()
            ->assertSee('instead of')
            ->assertSee('discounted');
    }

    public function test_the_owner_can_edit_a_sale_and_stock_follows_the_quantity(): void
    {
        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        $product = Product::query()->where('sku', 'ACC-CABLE')->first();
        $stock = app(StockService::class);
        $before = $stock->onHand($product->id, $cashier->branch_id);

        $this->actingAs($cashier)->post(route('pos.checkout'), [
            'items_json' => json_encode([[
                'product_id' => $product->id,
                'qty' => 2,
                'unit_price' => 35,
                'discount' => 0,
            ]]),
            'payment_method' => 'cash',
            'tendered' => 70,
            'client_ref' => 'edit-sale-1',
        ])->assertRedirect();

        $sale = Sale::query()->where('client_ref', 'edit-sale-1')->first();
        $item = $sale->items()->first();
        $this->assertSame($before - 2, $stock->onHand($product->id, $cashier->branch_id));

        $this->actingAs($owner)->get(route('sales.edit', $sale))->assertOk()->assertSee('Save sale');

        $this->actingAs($owner)->put(route('sales.update', $sale), [
            'sold_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'customer_id' => null,
            'notes' => 'Corrected by owner',
            'order_discount' => 0,
            'payment_method' => 'cash',
            'tendered' => 40,
            'items' => [[
                'id' => $item->id,
                'quantity' => 1,
                'unit_price' => 32,
                'discount' => 0,
            ]],
        ])->assertRedirect(route('sales.show', $sale));

        $sale->refresh();
        $item->refresh();

        $this->assertSame(1, (int) $item->quantity);
        $this->assertSame('32.00', $item->unit_price);
        $this->assertSame('32.00', $sale->total);
        $this->assertSame('Corrected by owner', $sale->notes);
        $this->assertTrue($sale->sold_at->timezone('Africa/Accra')->isSameDay(now('Africa/Accra')->subDay()));
        $this->assertSame($before - 1, $stock->onHand($product->id, $cashier->branch_id));
        $this->assertTrue(ActivityLog::query()->where('action', 'sale.updated')->where('subject_id', $sale->id)->exists());
    }
}
