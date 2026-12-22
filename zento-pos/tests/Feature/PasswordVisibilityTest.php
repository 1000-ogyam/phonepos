<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_password_fields_include_a_show_control(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Show password', false);

        $owner = User::query()->where('email', 'owner@zentopos.test')->first();

        $this->actingAs($owner)->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Show password', false);

        $this->actingAs($owner)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Show password', false);

        $this->actingAs($owner)->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('Show password', false);
    }
}
