<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InsightAskTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_a_sales_question_is_answered_from_the_shop_records(): void
    {
        $manager = User::query()->where('email', 'manager@zentopos.test')->first();

        $this->actingAs($manager)
            ->get(route('insights.index', ['q' => 'total sales for the week']))
            ->assertOk()
            ->assertSee('For this week, at this shop, you made')
            ->assertSee('GH₵')
            ->assertSee('in sales');
    }

    public function test_a_product_question_names_what_was_sold(): void
    {
        $manager = User::query()->where('email', 'manager@zentopos.test')->first();

        $this->actingAs($manager)
            ->get(route('insights.index', ['q' => 'products sold today']))
            ->assertOk()
            ->assertSee('today');
    }

    public function test_an_unknown_question_explains_what_can_be_asked(): void
    {
        $manager = User::query()->where('email', 'manager@zentopos.test')->first();

        $this->actingAs($manager)
            ->get(route('insights.index', ['q' => 'what is the weather']))
            ->assertOk()
            ->assertSee('I can answer from what this shop has recorded');
    }
}
