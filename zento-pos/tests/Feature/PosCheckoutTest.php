<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_cashier_cannot_open_settings(): void
    {
        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();

        $this->actingAs($cashier)->get(route('settings.edit'))->assertForbidden();
    }

    public function test_owner_can_open_the_dashboard(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();

        $this->actingAs($owner)->get(route('dashboard'))->assertOk();
    }

    public function test_an_imei_cannot_be_sold_twice(): void
    {
        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();
        $product = Product::query()->where('sku', 'PHN-A15')->first();
        $unit = ProductUnit::query()
            ->where('product_id', $product->id)
            ->where('branch_id', $cashier->branch_id)
            ->where('status', 'in_stock')
            ->first();

        $payload = [
            'items_json' => json_encode([[
                'product_id' => $product->id,
                'product_unit_id' => $unit->id,
                'qty' => 1,
                'unit_price' => 2200,
                'discount' => 0,
            ]]),
            'payment_method' => 'cash',
            'tendered' => 2200,
        ];

        $this->actingAs($cashier)->post(route('pos.checkout'), $payload)->assertRedirect();
        $this->assertSame('sold', $unit->fresh()->status);

        $this->actingAs($cashier)->post(route('pos.checkout'), $payload)->assertSessionHasErrors();
        $this->assertSame(1, \App\Models\SaleItem::query()->where('product_unit_id', $unit->id)->count());
    }

    public function test_quantity_stock_cannot_be_oversold(): void
    {
        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();
        $product = Product::query()->where('sku', 'ACC-CABLE')->first();

        $this->actingAs($cashier)->post(route('pos.checkout'), [
            'items_json' => json_encode([[
                'product_id' => $product->id,
                'qty' => 10000,
                'unit_price' => 35,
                'discount' => 0,
            ]]),
            'payment_method' => 'cash',
            'tendered' => 350000,
        ])->assertSessionHasErrors();
    }

    public function test_checkout_can_finish_on_the_terminal_with_a_receipt(): void
    {
        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();
        $product = Product::query()->where('sku', 'ACC-CABLE')->first();

        $response = $this->actingAs($cashier)->postJson(route('pos.checkout'), [
            'items_json' => json_encode([[
                'product_id' => $product->id,
                'qty' => 1,
                'unit_price' => 35,
                'discount' => 0,
            ]]),
            'payment_method' => 'cash',
            'tendered' => 50,
        ]);

        $response->assertOk();
        $response->assertJsonStructure(['receipt_no', 'html']);
        $html = $response->json('html');
        $this->assertStringContainsString($response->json('receipt_no'), $html);
        $this->assertStringContainsString('USB-C Cable', $html);
        $this->assertStringContainsString('CASH', $html);
        $this->assertStringContainsString('Walk-in Customer', $html);
    }
}
