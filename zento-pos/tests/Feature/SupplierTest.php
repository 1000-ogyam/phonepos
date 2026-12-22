<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_a_cashier_cannot_open_suppliers(): void
    {
        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();

        $this->actingAs($cashier)->get(route('suppliers.index'))->assertForbidden();
        $this->actingAs($cashier)->post(route('suppliers.store'), ['name' => 'Nope'])->assertForbidden();
    }

    public function test_a_purchase_adds_stock_and_a_return_takes_it_back(): void
    {
        $ownerShop = User::query()->where('email', 'owner@zentopos.test')->first();
        $product = Product::query()->where('sku', 'ACC-CABLE')->first();
        $before = app(StockService::class)->onHand($product->id, \App\Models\Branch::query()->where('code', 'ACC')->value('id'));

        $this->actingAs($ownerShop)->withSession(['branch_id' => \App\Models\Branch::query()->where('code', 'ACC')->value('id')])->post(route('suppliers.store'), [
            'name' => 'Tema Wholesale',
            'phone' => '0244000099',
            'is_active' => '1',
        ])->assertRedirect();

        $supplier = Supplier::query()->where('name', 'Tema Wholesale')->first();
        $this->assertNotNull($supplier);
        $this->assertNull($supplier->added_on);

        $this->actingAs($ownerShop)->withSession(['branch_id' => \App\Models\Branch::query()->where('code', 'ACC')->value('id')])->put(route('suppliers.update', $supplier), [
            'name' => 'Tema Wholesale',
            'added_on' => '2026-12-01',
            'phone' => '0244000099',
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertSame('2026-12-01', $supplier->fresh()->added_on->toDateString());
        $this->actingAs($ownerShop)->withSession(['branch_id' => \App\Models\Branch::query()->where('code', 'ACC')->value('id')])->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('01 Dec 2026')
            ->assertDontSee('New purchase');

        $this->actingAs($ownerShop)->withSession(['branch_id' => \App\Models\Branch::query()->where('code', 'ACC')->value('id')])->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'quantity' => 4,
                'unit_cost' => 10,
            ]],
        ])->assertRedirect();

        $purchase = Purchase::query()->where('supplier_id', $supplier->id)->first();
        $this->assertNotNull($purchase);
        $this->assertSame(40.0, (float) $purchase->total);
        $this->assertSame($before + 4, app(StockService::class)->onHand($product->id, \App\Models\Branch::query()->where('code', 'ACC')->value('id')));

        $this->actingAs($ownerShop)->withSession(['branch_id' => \App\Models\Branch::query()->where('code', 'ACC')->value('id')])->post(route('suppliers.payments.store', $supplier), [
            'amount' => 15,
            'method' => 'cash',
            'paid_on' => now()->toDateString(),
        ])->assertRedirect();

        $item = $purchase->items()->first();
        $this->actingAs($ownerShop)->withSession(['branch_id' => \App\Models\Branch::query()->where('code', 'ACC')->value('id')])->post(route('purchases.returns.store', $purchase), [
            'returned_on' => now()->toDateString(),
            'lines' => [
                $item->id => ['quantity' => 2],
            ],
        ])->assertRedirect();

        $this->assertSame($before + 2, app(StockService::class)->onHand($product->id, \App\Models\Branch::query()->where('code', 'ACC')->value('id')));

        $listed = Supplier::query()->withLedger()->find($supplier->id);
        $this->assertSame(40.0, $listed->purchasedTotal());
        $this->assertSame(20.0, $listed->returnedTotal());
        $this->assertSame(15.0, $listed->paidTotal());
        $this->assertSame(5.0, $listed->balance());

        $this->actingAs($ownerShop)->withSession(['branch_id' => \App\Models\Branch::query()->where('code', 'ACC')->value('id')])->post(route('purchases.returns.store', $purchase), [
            'returned_on' => now()->toDateString(),
            'lines' => [
                $item->id => ['quantity' => 3],
            ],
        ])->assertSessionHasErrors('lines');
    }

    public function test_a_sold_handset_cannot_be_returned_to_the_supplier(): void
    {
        $ownerShop = User::query()->where('email', 'owner@zentopos.test')->first();
        $product = Product::query()->where('sku', 'PHN-A15')->first();
        $supplier = Supplier::query()->where('name', 'Ring Road Wholesale')->first();
        $imei = '359000000000019';

        $this->actingAs($ownerShop)->withSession(['branch_id' => \App\Models\Branch::query()->where('code', 'ACC')->value('id')])->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_cost' => 1800,
                'imeis' => $imei,
            ]],
        ])->assertRedirect();

        $unit = ProductUnit::query()->where('imei', $imei)->first();
        $this->assertSame('in_stock', $unit->status);

        $purchase = Purchase::query()->where('reference', 'PO-0001')->first();
        $item = $purchase->items()->first();
        $onHand = app(StockService::class)->onHand($product->id, \App\Models\Branch::query()->where('code', 'ACC')->value('id'));

        $this->actingAs($ownerShop)->withSession(['branch_id' => \App\Models\Branch::query()->where('code', 'ACC')->value('id')])->post(route('purchases.returns.store', $purchase), [
            'returned_on' => now()->toDateString(),
            'lines' => [
                $item->id => ['units' => [$unit->id]],
            ],
        ])->assertRedirect();

        $this->assertSame('returned_supplier', $unit->fresh()->status);
        $this->assertSame($onHand - 1, app(StockService::class)->onHand($product->id, \App\Models\Branch::query()->where('code', 'ACC')->value('id')));

        $this->actingAs($ownerShop)->withSession(['branch_id' => \App\Models\Branch::query()->where('code', 'ACC')->value('id')])->post(route('pos.checkout'), [
            'items_json' => json_encode([[
                'product_id' => $product->id,
                'product_unit_id' => $unit->id,
                'qty' => 1,
                'unit_price' => 2200,
                'discount' => 0,
            ]]),
            'payment_method' => 'cash',
            'tendered' => 2200,
        ])->assertSessionHasErrors();
    }

    public function test_an_unused_supplier_can_be_deleted_and_a_used_one_cannot(): void
    {
        $ownerShop = User::query()->where('email', 'owner@zentopos.test')->first();

        $this->actingAs($ownerShop)->withSession(['branch_id' => \App\Models\Branch::query()->where('code', 'ACC')->value('id')])->post(route('suppliers.store'), [
            'name' => 'Spare Wholesale',
            'is_active' => '1',
        ])->assertRedirect();

        $spare = Supplier::query()->where('name', 'Spare Wholesale')->first();
        $this->actingAs($ownerShop)->withSession(['branch_id' => \App\Models\Branch::query()->where('code', 'ACC')->value('id')])->delete(route('suppliers.destroy', $spare))->assertRedirect(route('suppliers.index'));
        $this->assertNull($spare->fresh());

        $used = Supplier::query()->where('name', 'Ring Road Wholesale')->first();
        $this->actingAs($ownerShop)->withSession(['branch_id' => \App\Models\Branch::query()->where('code', 'ACC')->value('id')])->delete(route('suppliers.destroy', $used))->assertRedirect();
        $this->assertNotNull($used->fresh());
    }
}
