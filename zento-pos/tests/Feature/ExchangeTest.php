<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Dealer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ExchangeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_products_export_and_import_with_different_columns(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();

        $export = $this->actingAs($owner)->get(route('products.export'));
        $export->assertOk();
        $csv = $export->streamedContent();
        $this->assertStringContainsString('SKU', $csv);
        $this->assertStringContainsString('PHN-A15', $csv);

        $this->actingAs($cashier)->get(route('products.index'))->assertOk()->assertSee('Export')->assertDontSee('Import products');
        $this->actingAs($cashier)->post(route('products.import'), [
            'file' => UploadedFile::fake()->create('stock.csv', 20, 'text/csv'),
        ])->assertForbidden();

        $different = UploadedFile::fake()->createWithContent('stock.csv', "Thing,Code,Retail,Buy\nProbe Handset,IMP-PROBE,2500,2000\n");
        $map = $this->actingAs($owner)->post(route('products.import'), ['file' => $different]);
        $map->assertRedirect();
        $token = basename(parse_url($map->headers->get('Location'), PHP_URL_PATH));
        $this->keepSession($map)->actingAs($owner)->get(route('products.import.map', $token))
            ->assertOk()
            ->assertSee('Match the columns')
            ->assertSee('Thing');

        $this->keepSession($map)->actingAs($owner)->post(route('products.import.commit', $token), [
            'map' => ['name', 'sku', 'selling_price', 'cost_price'],
        ])->assertRedirect(route('products.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'sku' => 'IMP-PROBE',
            'name' => 'Probe Handset',
            'track_type' => 'quantity',
        ]);

        $matched = UploadedFile::fake()->createWithContent('stock.csv', "Name,SKU,Selling price,Cost price\nGalaxy A15,PHN-A15,2300,1800\n");
        $this->actingAs($owner)->post(route('products.import'), ['file' => $matched])
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $phone = Product::query()->where('sku', 'PHN-A15')->first();
        $this->assertSame('2300.00', $phone->selling_price);
        $this->assertSame('imei', $phone->track_type);
    }

    public function test_branch_lists_import_only_for_the_selected_shop(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        $manager = User::query()->where('email', 'manager@zentopos.test')->first();
        $accra = Branch::query()->where('code', 'ACC')->first();

        $customers = UploadedFile::fake()->createWithContent('people.csv', "Name,Phone Number\nKojo Mensah,0244111222\n");
        $this->actingAs($owner)->from(route('customers.index'))->post(route('customers.import'), ['file' => $customers])
            ->assertRedirect(route('customers.index'))
            ->assertSessionHasErrors('branch');
        $this->assertDatabaseMissing('customers', ['name' => 'Kojo Mensah']);

        $this->actingAs($manager)->get(route('customers.index'))->assertOk()->assertSee('Export')->assertSee('Import');
        $this->actingAs($manager)->get(route('expenses.index'))->assertOk()->assertSee('Export')->assertSee('Import');
        $this->actingAs($manager)->get(route('dealers.index'))->assertOk()->assertSee('Export')->assertSee('Import');

        $this->actingAs($manager)->post(route('customers.import'), [
            'file' => UploadedFile::fake()->createWithContent('people.csv', "Name,Phone Number\nKojo Mensah,0244111222\n"),
        ])->assertRedirect(route('customers.index'));
        $this->assertTrue(Customer::query()->where('name', 'Kojo Mensah')->where('branch_id', $accra->id)->exists());

        $this->actingAs($manager)->post(route('expenses.import'), [
            'file' => UploadedFile::fake()->createWithContent('costs.csv', "Category,Amount,Date\nAirtime,12.50,13/12/2026\n"),
        ])->assertRedirect(route('expenses.index'));
        $this->assertTrue(Expense::query()->where('branch_id', $accra->id)->where('amount', 12.50)->exists());

        $dealers = UploadedFile::fake()->createWithContent('shops.csv', "Dealer;Rank\nAuntie Akua;1\n");
        $map = $this->actingAs($manager)->post(route('dealers.import'), ['file' => $dealers]);
        $token = basename(parse_url($map->headers->get('Location'), PHP_URL_PATH));
        $this->keepSession($map)->actingAs($manager)->get(route('dealers.import.map', $token))->assertOk()->assertSee('Rank');
        $this->keepSession($map)->actingAs($manager)->post(route('dealers.import.commit', $token), [
            'map' => ['name', ''],
        ])->assertRedirect(route('dealers.index'));
        $this->assertTrue(Dealer::query()->where('name', 'Auntie Akua')->where('branch_id', $accra->id)->exists());
    }

    public function test_inventory_import_adds_stock_for_the_selected_shop(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        $manager = User::query()->where('email', 'manager@zentopos.test')->first();
        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();
        $cable = Product::query()->where('sku', 'ACC-CABLE')->first();
        $stock = app(StockService::class);
        $before = $stock->onHand($cable->id, $manager->branch_id);

        $this->actingAs($cashier)->get(route('inventory.index'))->assertOk()->assertSee('Export')->assertDontSee('Import');
        $this->actingAs($cashier)->post(route('inventory.import'), [
            'file' => UploadedFile::fake()->createWithContent('stock.csv', "SKU,Quantity\nACC-CABLE,4\n"),
        ])->assertForbidden();

        $this->actingAs($owner)->from(route('inventory.index'))->post(route('inventory.import'), [
            'file' => UploadedFile::fake()->createWithContent('stock.csv', "SKU,Quantity\nACC-CABLE,4\n"),
        ])->assertRedirect(route('inventory.index'))->assertSessionHasErrors('branch');
        $this->assertSame($before, $stock->onHand($cable->id, $manager->branch_id));

        $this->actingAs($manager)->post(route('inventory.import'), [
            'file' => UploadedFile::fake()->createWithContent('stock.csv', "SKU,Quantity,Supplier\nACC-CABLE,4,Tema Wholesale\n"),
        ])->assertRedirect(route('inventory.index'))->assertSessionHas('success');
        $this->assertSame($before + 4, $stock->onHand($cable->id, $manager->branch_id));

        $different = UploadedFile::fake()->createWithContent('stock.csv', "Thing,Count\nUSB-C Cable,2\n");
        $map = $this->actingAs($manager)->post(route('inventory.import'), ['file' => $different]);
        $map->assertRedirect();
        $token = basename(parse_url($map->headers->get('Location'), PHP_URL_PATH));
        $this->keepSession($map)->actingAs($manager)->get(route('inventory.import.map', $token))
            ->assertOk()
            ->assertSee('Thing');
        $this->keepSession($map)->actingAs($manager)->post(route('inventory.import.commit', $token), [
            'map' => ['product', 'quantity'],
        ])->assertRedirect(route('inventory.index'));
        $this->assertSame($before + 6, $stock->onHand($cable->id, $manager->branch_id));

        $this->actingAs($manager)->post(route('inventory.import'), [
            'file' => UploadedFile::fake()->createWithContent('phones.csv', "SKU,IMEIs\nPHN-A15,359111111111111\n"),
        ])->assertRedirect(route('inventory.index'))->assertSessionHas('success');
        $this->assertTrue(ProductUnit::query()->where('imei', '359111111111111')->where('branch_id', $manager->branch_id)->where('status', 'in_stock')->exists());
    }

    private function keepSession($response): static
    {
        $cookie = $response->getCookie(config('session.cookie'));
        if ($cookie) {
            $this->withCookie($cookie->getName(), $cookie->getValue());
        }

        return $this;
    }
}
