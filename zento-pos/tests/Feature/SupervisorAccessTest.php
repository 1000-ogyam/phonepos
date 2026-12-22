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

    public function test_owner_can_assign_supervisor_and_the_role_runs_one_shop(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        $manager = User::query()->where('email', 'manager@zentopos.test')->first();
        $role = Role::query()->where('slug', 'supervisor')->first();
        $branch = Branch::query()->where('code', 'ACC')->first();

        $this->assertNotNull($role);

        $this->actingAs($owner)->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Supervisor');

        $this->actingAs($owner)->post(route('staff.store'), [
            'name' => 'Efua Supervisor',
            'email' => 'supervisor@zentopos.test',
            'phone' => '0244000099',
            'role_id' => $role->id,
            'branch_id' => $branch->id,
            'password' => 'password',
            'password_confirmation' => 'password',
            'is_active' => 1,
            '_modal' => 'staff-create',
        ])->assertRedirect(route('staff.index'));

        $supervisor = User::query()->where('email', 'supervisor@zentopos.test')->first();
        $this->assertNotNull($supervisor);
        $this->assertTrue($supervisor->isSupervisor());
        $this->assertSame($branch->id, $supervisor->branch_id);

        $this->actingAs($supervisor)->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Record Movement');
        $this->actingAs($supervisor)->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Add customer');
        $this->actingAs($supervisor)->get(route('reports.index'))->assertOk();
        $this->actingAs($supervisor)->get(route('cash.index'))->assertOk();
        $this->actingAs($supervisor)->get(route('staff.index'))->assertForbidden();
        $this->actingAs($supervisor)->get(route('settings.edit'))->assertForbidden();

        $this->actingAs($manager)->post(route('staff.store'), [
            'name' => 'Should stay cashier only',
            'email' => 'blocked-supervisor@zentopos.test',
            'role_id' => $role->id,
            'branch_id' => $branch->id,
            'password' => 'password',
            'password_confirmation' => 'password',
            'is_active' => 1,
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'blocked-supervisor@zentopos.test']);
    }
}
