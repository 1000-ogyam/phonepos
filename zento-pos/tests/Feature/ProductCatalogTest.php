<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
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
