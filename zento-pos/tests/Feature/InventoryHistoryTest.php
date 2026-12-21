<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_a_shop_sees_its_own_stock_movements(): void
    {
        $manager = User::query()->where('email', 'manager@zentopos.test')->first();
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();

        $this->actingAs($manager)
            ->get(route('inventory.movements'))
            ->assertOk()
            ->assertSee('Stock movements')
            ->assertSee('USB-C Cable')
            ->assertSee('Stock in')
            ->assertDontSee('Kumasi Central');

        $this->actingAs($owner)
            ->get(route('inventory.movements', ['type' => 'purchase', 'q' => 'USB-C']))
            ->assertOk()
            ->assertSee('Kumasi Central');

        $this->actingAs($manager)
            ->get(route('inventory.movements', ['type' => 'sale', 'q' => 'USB-C Cable']))
            ->assertOk()
            ->assertSee('Sale')
            ->assertSee('USB-C Cable');
    }

    public function test_stock_in_creates_a_receipt_that_can_be_opened(): void
    {
        $manager = User::query()->where('email', 'manager@zentopos.test')->first();
        $product = Product::query()->where('sku', 'ACC-CABLE')->first();

        $this->actingAs($manager)->post(route('inventory.stock-in.store'), [
            'purchased_on' => now()->toDateString(),
            'new_supplier' => 'Tema Wholesale',
            'lines' => [[
                'product_id' => $product->id,
                'quantity' => 4,
                'unit_cost' => 12,
            ]],
        ])->assertRedirect(route('inventory.index'));

        $purchase = Purchase::query()->where('reference', 'PO-0001')->first();
        $this->assertNotNull($purchase);

        $this->actingAs($manager)
            ->get(route('inventory.purchases'))
            ->assertOk()
            ->assertSee('PO-0001')
            ->assertSee('Tema Wholesale');

        $purchasesPage = $this->actingAs($manager)->get(route('inventory.purchases'))->getContent();
        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote(route('inventory.purchases'), '/').'"[^>]*aria-current="page"/',
            $purchasesPage
        );
        $this->assertDoesNotMatchRegularExpression(
            '/href="'.preg_quote(route('inventory.index'), '/').'"[^>]*aria-current="page"/',
            $purchasesPage
        );

        $this->actingAs($manager)
            ->get(route('inventory.purchases.show', $purchase))
            ->assertOk()
            ->assertSee('USB-C Cable')
            ->assertSee('GH₵ 48.00');

        $kumasi = User::query()->where('email', 'kumasi@zentopos.test')->first();
        $this->actingAs($kumasi)
            ->get(route('inventory.purchases.show', $purchase))
            ->assertNotFound();
    }

    public function test_product_page_lists_recent_movements(): void
    {
        $manager = User::query()->where('email', 'manager@zentopos.test')->first();
        $product = Product::query()->where('sku', 'ACC-CABLE')->first();

        $this->actingAs($manager)
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Recent movements')
            ->assertSee('Full history');
    }
}
