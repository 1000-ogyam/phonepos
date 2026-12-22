<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupervisorAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_owner_can_assign_supervisor_and_the_role_sells_like_a_cashier(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        $role = Role::query()->where('slug', 'supervisor')->first();
        $branch = Branch::query()->where('code', 'ACC')->first();

        $this->assertNotNull($role);

        $this->actingAs($owner)->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Supervisor');

        $this->actingAs($owner)->followingRedirects()->post(route('staff.store'), [
            'name' => 'Efua Supervisor',
            'email' => 'supervisor@zentopos.test',
            'phone' => '0244000099',
            'role_id' => $role->id,
            'branch_id' => $branch->id,
            'password' => 'password',
            'password_confirmation' => 'password',
            'is_active' => 1,
            '_modal' => 'staff-create',
        ])->assertOk();

        $supervisor = User::query()->where('email', 'supervisor@zentopos.test')->first();
        $this->assertNotNull($supervisor);
        $this->assertTrue($supervisor->isSupervisor());
        $this->assertSame($branch->id, $supervisor->branch_id);

        $this->actingAs($supervisor)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Open POS')
            ->assertSee('My Sales')
            ->assertDontSee('Inventory');
        $this->actingAs($supervisor)->get(route('pos.index'))->assertOk();
        $this->actingAs($supervisor)->get(route('sales.index'))->assertOk()->assertSee('My Sales');
        $this->actingAs($supervisor)->get(route('inventory.index'))->assertForbidden();
        $this->actingAs($supervisor)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($supervisor)->get(route('cash.index'))->assertForbidden();
        $this->actingAs($supervisor)->get(route('staff.index'))->assertForbidden();
        $this->actingAs($supervisor)->get(route('settings.edit'))->assertForbidden();
    }
}
