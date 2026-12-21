<?php

namespace Tests\Feature;

use App\Models\ProductUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopListsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_lists_show_search_filters_and_stock_figures(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        $manager = User::query()->where('email', 'manager@zentopos.test')->first();

        $this->actingAs($owner)
            ->get(route('activity.index', ['q' => 'sale']))
            ->assertOk()
            ->assertSee('Search activity')
            ->assertSee('(Owner)');

        $this->actingAs($owner)
            ->get(route('profit.index'))
            ->assertOk()
            ->assertSee('Revenue');

        $this->actingAs($owner)
            ->get(route('dealers.index'))
            ->assertOk()
            ->assertSee('Delete');

        $this->actingAs($manager)
            ->get(route('cash.index', ['period' => 'week', 'q' => 'open']))
            ->assertOk()
            ->assertSee('Weekly');

        $this->actingAs($owner)
            ->get(route('weekly.index', ['category' => \App\Models\Category::query()->where('name', 'Accessories')->value('id')]))
            ->assertOk()
            ->assertSee('Monday')
            ->assertSee('All categories')
            ->assertSee('Receipt')
            ->assertSee('Week total');

        $this->actingAs($owner)
            ->get(route('transfers.index'))
            ->assertOk()
            ->assertSee('Stock transfer')
            ->assertSee('Add product');

        $this->actingAs($owner)
            ->get(route('reports.sales'))
            ->assertOk()
            ->assertSee('All categories');

        $this->actingAs($owner)
            ->get(route('reports.inventory', ['category' => 1]))
            ->assertOk()
            ->assertSee('Category');

        $imei = ProductUnit::query()->value('imei');
        $this->actingAs($manager)
            ->get(route('customers.index', ['q' => $imei]))
            ->assertOk()
            ->assertSee('Customer Name')
            ->assertSee('IMEI')
            ->assertSee('Balance Owed')
            ->assertSee('customers-table', false);

        $this->actingAs($owner)
            ->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Stock Value (Cost)')
            ->assertSee('Stock Value (Retail)')
            ->assertSee('Out of Stock')
            ->assertSee('Total Stocked')
            ->assertSee('Remaining Stock')
            ->assertSee('Started with')
            ->assertSee('Stock History')
            ->assertSee('Record Movement')
            ->assertDontSee('>Purchases</a>', false);

        $this->actingAs($owner)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Manage your product catalog')
            ->assertSee('Profit')
            ->assertSee('Stock')
            ->assertSee('Status')
            ->assertSee('Actions')
            ->assertSee('Category')
            ->assertSee('Open')
            ->assertSee('Add Product')
            ->assertDontSee('Label')
            ->assertSee('Trash')
            ->assertSee('Template')
            ->assertSee('Delete')
            ->assertDontSee('On hand');
    }
}
