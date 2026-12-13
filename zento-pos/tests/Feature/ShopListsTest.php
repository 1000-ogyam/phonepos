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
            ->get(route('weekly.index', ['day' => 'monday', 'q' => 'cable']))
            ->assertOk()
            ->assertSee('Monday')
            ->assertSee('Whole week');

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
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Stock value (cost)')
            ->assertSee('Stock value (retail)')
            ->assertSee('Out of stock')
            ->assertSee('Total stock');

        $this->actingAs($owner)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Profit')
            ->assertSee('Actions')
            ->assertSee('Category')
            ->assertSee('Delete');
    }
}
