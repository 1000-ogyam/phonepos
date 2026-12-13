<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuideTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_a_cashier_can_open_the_guide(): void
    {
        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();

        $this->actingAs($cashier)
            ->get(route('guide'))
            ->assertOk()
            ->assertSee('Sell from the terminal')
            ->assertSee('Complete sale');
    }

    public function test_a_guest_cannot_open_the_guide(): void
    {
        $this->get(route('guide'))->assertRedirect();
    }
}
