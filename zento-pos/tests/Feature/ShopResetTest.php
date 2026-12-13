<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_the_owner_can_empty_sample_records_and_keep_their_sign_in(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();

        $this->actingAs($owner)
            ->from(route('settings.edit'))
            ->post(route('settings.empty'), ['confirm' => 'EMPTY'])
            ->assertRedirect(route('dashboard'));

        $this->assertSame(0, Product::query()->count());
        $this->assertSame(0, Branch::query()->count());
        $this->assertNull(User::query()->where('email', 'cashier@zentopos.test')->first());
        $this->assertNotNull(User::query()->where('email', 'owner@zentopos.test')->first());
        $this->assertSame('1 Baron Phones', setting('business_name'));
    }

    public function test_emptying_requires_the_confirm_word(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();

        $this->actingAs($owner)
            ->from(route('settings.edit'))
            ->post(route('settings.empty'), ['confirm' => 'no'])
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHasErrors('confirm');

        $this->assertGreaterThan(0, Product::query()->count());
    }

    public function test_a_manager_cannot_empty_the_shop(): void
    {
        $manager = User::query()->where('email', 'manager@zentopos.test')->first();

        $this->actingAs($manager)
            ->post(route('settings.empty'), ['confirm' => 'EMPTY'])
            ->assertForbidden();

        $this->assertGreaterThan(0, Product::query()->count());
    }
}
