<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_products_page_uses_the_catalog_labels_and_category_actions(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        $phones = Category::query()->where('name', 'Phones')->first();

        $this->actingAs($owner)
            ->get(route('products.index', ['category' => $phones->id]))
            ->assertOk()
            ->assertSee('Phones (')
            ->assertSee('Export Phones')
            ->assertSee('Import to Phones')
            ->assertSee('Search by name or SKU')
            ->assertSee('Stock')
            ->assertSee('Open')
            ->assertDontSee('On hand')
            ->assertDontSee('Label');

        $this->actingAs($owner)
            ->get(route('products.template'))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_the_owner_can_set_accessory_stock_from_the_product_form(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        $accra = Branch::query()->where('code', 'ACC')->first();
        $kumasi = Branch::query()->where('code', 'KMS')->first();
        $product = Product::query()->where('sku', 'ACC-CABLE')->first();
        $stock = app(StockService::class);
        $beforeAccra = $stock->onHand($product->id, $accra->id);
        $beforeKumasi = $stock->onHand($product->id, $kumasi->id);

        $this->actingAs($owner)
            ->withSession(['branch_id' => $accra->id])
            ->get(route('products.index', ['q' => 'ACC-CABLE']))
            ->assertOk()
            ->assertSee('Accra Main');

        $this->actingAs($owner)
            ->withSession(['branch_id' => $accra->id])
            ->put(route('products.update', $product), [
                'name' => $product->name,
                'model' => $product->model,
                'category_id' => $product->category_id,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'cost_price' => $product->cost_price,
                'selling_price' => $product->selling_price,
                'reorder_level' => $product->reorder_level,
                'track_type' => $product->track_type,
                'is_active' => 1,
                'stock' => [$accra->id => $beforeAccra + 3],
                '_modal' => 'product-'.$product->id,
                '_record' => $product->id,
            ])
            ->assertRedirect();

        $this->assertSame($beforeAccra + 3, $stock->onHand($product->id, $accra->id));
        $this->assertSame($beforeKumasi, $stock->onHand($product->id, $kumasi->id));

        $phone = Product::query()->where('sku', 'PHN-A15')->first();
        $phoneBefore = $stock->onHand($phone->id, $accra->id);

        $this->actingAs($owner)
            ->withSession(['branch_id' => $accra->id])
            ->put(route('products.update', $phone), [
                'name' => $phone->name,
                'model' => $phone->model,
                'category_id' => $phone->category_id,
                'sku' => $phone->sku,
                'barcode' => $phone->barcode,
                'cost_price' => $phone->cost_price,
                'selling_price' => $phone->selling_price,
                'reorder_level' => $phone->reorder_level,
                'track_type' => $phone->track_type,
                'is_active' => 1,
                'stock' => [$accra->id => $phoneBefore + 5],
            ])
            ->assertRedirect();

        $this->assertSame($phoneBefore, $stock->onHand($phone->id, $accra->id));
    }

    public function test_a_deleted_product_goes_to_trash_and_can_be_restored(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        $category = Category::query()->where('name', 'Accessories')->first();
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Spare Pouch',
            'sku' => 'ACC-POUCH',
            'cost_price' => 5,
            'selling_price' => 12,
            'reorder_level' => 1,
            'track_type' => 'quantity',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        $this->assertSoftDeleted($product);

        $this->actingAs($owner)
            ->get(route('products.trash'))
            ->assertOk()
            ->assertSee('Spare Pouch')
            ->assertSee('Restore');

        $this->actingAs($owner)
            ->post(route('products.restore', $product->id))
            ->assertRedirect(route('products.trash'));

        $this->assertDatabaseHas('products', [
            'sku' => 'ACC-POUCH',
            'deleted_at' => null,
        ]);
    }
}
