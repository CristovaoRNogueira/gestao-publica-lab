<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Operations\Models\Action;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Sincronizar permissões
        $this->artisan('tenants:sync-admin-capabilities');
        foreach (\App\Modules\Tenancy\Enums\PermissionSlug::cases() as $case) {
            Permission::firstOrCreate(
                ['slug' => $case->value],
                ['name' => $case->label(), 'description' => $case->description()]
            );
        }
    }

    public function test_user_can_create_action_in_their_unit()
    {
        $tenant = Tenant::create(['name' => 'Tenant 1', 'slug' => 'tenant-1', 'is_active' => true]);
        $user = User::factory()->create();
        $unit = OrganizationUnit::create(['tenant_id' => $tenant->id, 'type' => 'departamento', 'name' => 'Unit 1', 'slug' => 'unit-1', 'is_active' => true]);

        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unit->id,
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Role 1', 'slug' => 'role-1']);
        $role->permissions()->attach(Permission::where('slug', 'actions.create')->first());
        $membership->roles()->attach($role);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->post(route('actions.store'), [
                'title' => 'Nova Ação',
                'organization_unit_id' => $unit->id,
                'priority' => 'medium',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('actions', [
            'title' => 'Nova Ação',
            'organization_unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
        ]);
    }

    public function test_cross_tenant_access_is_blocked()
    {
        $tenant1 = Tenant::create(['name' => 'Tenant 1', 'slug' => 'tenant-1', 'is_active' => true]);
        $tenant2 = Tenant::create(['name' => 'Tenant 2', 'slug' => 'tenant-2', 'is_active' => true]);

        $user = User::factory()->create();
        $unit1 = OrganizationUnit::create(['tenant_id' => $tenant1->id, 'type' => 'departamento', 'name' => 'Unit 1', 'slug' => 'unit-1', 'is_active' => true]);

        Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant1->id,
            'status' => 'active',
            'organization_unit_id' => $unit1->id,
        ]);

        $unit2 = OrganizationUnit::create(['tenant_id' => $tenant2->id, 'type' => 'departamento', 'name' => 'Unit 2', 'slug' => 'unit-2', 'is_active' => true]);
        $action = Action::create([
            'tenant_id' => $tenant2->id,
            'organization_unit_id' => $unit2->id,
            'title' => 'Ação do Tenant 2',
            'priority' => 'low',
            'status' => 'open'
        ]);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant1->id])
            ->get(route('actions.show', $action));

        // It should either 404 from model binding or 403 from policy
        $response->assertStatus(403);
    }

    public function test_user_can_update_action_status()
    {
        $tenant = Tenant::create(['name' => 'Tenant 1', 'slug' => 'tenant-1', 'is_active' => true]);
        $user = User::factory()->create();
        $unit = OrganizationUnit::create(['tenant_id' => $tenant->id, 'type' => 'departamento', 'name' => 'Unit 1', 'slug' => 'unit-1', 'is_active' => true]);

        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unit->id,
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Role 1', 'slug' => 'role-1']);
        $role->permissions()->attach(Permission::where('slug', 'actions.update')->first());
        $membership->roles()->attach($role);

        $action = Action::create([
            'tenant_id' => $tenant->id,
            'organization_unit_id' => $unit->id,
            'title' => 'Nova Ação',
            'priority' => 'low',
            'status' => 'open'
        ]);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->patch(route('actions.status', $action), [
                'status' => 'in_progress',
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('actions', [
            'id' => $action->id,
            'status' => 'in_progress',
            'completed_at' => null,
        ]);

        $this->assertDatabaseHas('action_histories', [
            'action_id' => $action->id,
            'action_type' => 'status_changed',
            'description' => 'Status alterado: Pendente → Em Andamento'
        ]);
    }

    public function test_status_update_to_completed_sets_completed_at()
    {
        $tenant = Tenant::create(['name' => 'Tenant 1', 'slug' => 'tenant-1', 'is_active' => true]);
        $user = User::factory()->create();
        $unit = OrganizationUnit::create(['tenant_id' => $tenant->id, 'type' => 'departamento', 'name' => 'Unit 1', 'slug' => 'unit-1', 'is_active' => true]);

        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unit->id,
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Role 1', 'slug' => 'role-1']);
        $role->permissions()->attach(Permission::where('slug', 'actions.update')->first());
        $membership->roles()->attach($role);

        $action = Action::create([
            'tenant_id' => $tenant->id,
            'organization_unit_id' => $unit->id,
            'title' => 'Nova Ação',
            'priority' => 'low',
            'status' => 'in_progress'
        ]);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->patch(route('actions.status', $action), [
                'status' => 'completed',
            ]);

        $response->assertRedirect();

        $action->refresh();
        $this->assertEquals('completed', $action->status);
        $this->assertNotNull($action->completed_at);
    }
}
