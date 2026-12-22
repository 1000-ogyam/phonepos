<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountantAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_owner_can_assign_accountant_and_the_role_keeps_the_books(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        $manager = User::query()->where('email', 'manager@zentopos.test')->first();
        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();
        $role = Role::query()->where('slug', 'accountant')->first();
        $branch = Branch::query()->where('code', 'ACC')->first();

        $this->assertNotNull($role);

        $this->actingAs($owner)->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Supervisor')
            ->assertSee('Accountant');

        $this->actingAs($owner)->followingRedirects()->post(route('staff.store'), [
            'name' => 'Efua Accountant',
            'email' => 'accountant@zentopos.test',
            'phone' => '0244000088',
            'role_id' => $role->id,
            'branch_id' => $branch->id,
            'password' => 'password',
            'password_confirmation' => 'password',
            'is_active' => 1,
            '_modal' => 'staff-create',
        ])->assertOk();

        $accountant = User::query()->where('email', 'accountant@zentopos.test')->first();
        $this->assertNotNull($accountant);
        $this->assertTrue($accountant->isAccountant());
        $this->assertSame($branch->id, $accountant->branch_id);

        $this->actingAs($accountant)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Open POS')
            ->assertSee('My Sales')
            ->assertDontSee('Inventory')
            ->assertDontSee('title="Staff"', false);
        $this->actingAs($accountant)->get(route('pos.index'))->assertOk();
        $this->actingAs($accountant)->get(route('sales.index'))->assertOk()->assertSee('My Sales');
        $this->actingAs($accountant)->get(route('expenses.index'))->assertForbidden();
        $this->actingAs($accountant)->get(route('cash.index'))->assertForbidden();
        $this->actingAs($accountant)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($accountant)->get(route('profit.index'))->assertForbidden();
        $this->actingAs($accountant)->get(route('inventory.purchases'))->assertForbidden();
        $this->actingAs($accountant)->get(route('staff.index'))->assertForbidden();
        $this->actingAs($accountant)->get(route('settings.edit'))->assertForbidden();
        $this->actingAs($accountant)->post(route('inventory.stock-in.store'), [])->assertForbidden();

        $this->actingAs($manager)->post(route('staff.store'), [
            'name' => 'Should stay cashier only',
            'email' => 'blocked-accountant@zentopos.test',
            'role_id' => $role->id,
            'branch_id' => $branch->id,
            'password' => 'password',
            'password_confirmation' => 'password',
            'is_active' => 1,
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'blocked-accountant@zentopos.test']);

        $this->actingAs($cashier)->get(route('sales.index'))->assertOk()->assertSee('My Sales');
    }

    public function test_staff_page_restores_a_missing_supervisor_role(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        Role::query()->where('slug', 'supervisor')->delete();

        $this->actingAs($owner)->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Supervisor');

        $this->assertDatabaseHas('roles', ['slug' => 'supervisor', 'name' => 'Supervisor']);
    }
}
