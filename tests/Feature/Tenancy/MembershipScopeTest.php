<?php

namespace Tests\Feature\Tenancy;

use App\Models\User;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Modules\Tenancy\Enums\PermissionSlug;

class MembershipScopeTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private OrganizationUnit $rootUnit;
    private OrganizationUnit $childUnit;
    private OrganizationUnit $otherUnit;

    private Role $globalAdminRole;
    private Role $localManagerRole;
    private Role $rolesManagerRole;

    private User $globalAdminUser;
    private User $localManagerUser;
    private User $rolesManagerUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Scope Tenant', 'slug' => 'scope-tenant', 'is_active' => true]);

        $this->rootUnit = OrganizationUnit::create(['tenant_id' => $this->tenant->id, 'name' => 'Root Unit', 'slug' => 'root-unit', 'type' => 'secretariat']);
        $this->childUnit = OrganizationUnit::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Child Unit',
            'slug' => 'child-unit',
            'type' => 'department',
            'parent_id' => $this->rootUnit->id,
        ]);
        $this->otherUnit = OrganizationUnit::create(['tenant_id' => $this->tenant->id, 'name' => 'Other Unit', 'slug' => 'other-unit', 'type' => 'secretariat']);

        $pGlobal = \App\Modules\Tenancy\Models\Permission::firstOrCreate(['slug' => PermissionSlug::ORGANIZATION_SCOPE_GLOBAL->value], ['name' => 'Org Scope']);
        $pMem = \App\Modules\Tenancy\Models\Permission::firstOrCreate(['slug' => PermissionSlug::MEMBERSHIPS_MANAGE->value], ['name' => 'Mem Manage']);
        $pRoles = \App\Modules\Tenancy\Models\Permission::firstOrCreate(['slug' => PermissionSlug::MEMBERSHIPS_ROLES_MANAGE->value], ['name' => 'Roles Manage']);

        $this->globalAdminRole = Role::create(['tenant_id' => $this->tenant->id, 'name' => 'Global Admin', 'slug' => 'global-admin']);
        $this->globalAdminRole->permissions()->attach([$pGlobal->id, $pMem->id, $pRoles->id]);

        $this->localManagerRole = Role::create(['tenant_id' => $this->tenant->id, 'name' => 'Local Manager', 'slug' => 'local-manager']);
        $this->localManagerRole->permissions()->attach([$pMem->id]);

        $this->rolesManagerRole = Role::create(['tenant_id' => $this->tenant->id, 'name' => 'Roles Manager', 'slug' => 'roles-manager']);
        $this->rolesManagerRole->permissions()->attach([$pRoles->id]);

        $this->globalAdminUser = User::factory()->create();
        $globalMembership = Membership::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->globalAdminUser->id,
            'status' => Membership::STATUS_ACTIVE,
            'organization_unit_id' => null, // Global
        ]);
        $globalMembership->roles()->attach($this->globalAdminRole->id);

        $this->localManagerUser = User::factory()->create();
        $localMembership = Membership::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->localManagerUser->id,
            'status' => Membership::STATUS_ACTIVE,
            'organization_unit_id' => $this->rootUnit->id,
        ]);
        $localMembership->roles()->attach($this->localManagerRole->id);

        $this->rolesManagerUser = User::factory()->create();
        $rolesMembership = Membership::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->rolesManagerUser->id,
            'status' => Membership::STATUS_ACTIVE,
            'organization_unit_id' => $this->rootUnit->id,
        ]);
        $rolesMembership->roles()->attach($this->rolesManagerRole->id);

        // Algumas memberships para testar
        Membership::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => User::factory()->create()->id,
            'status' => Membership::STATUS_ACTIVE,
            'organization_unit_id' => $this->childUnit->id, // Descendente, localManager pode ver
        ]);

        Membership::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => User::factory()->create()->id,
            'status' => Membership::STATUS_ACTIVE,
            'organization_unit_id' => $this->otherUnit->id, // Fora do escopo, localManager NÃO pode ver
        ]);
    }

    public function test_global_admin_sees_all_memberships()
    {
        $response = $this->actingAs($this->globalAdminUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->get('/memberships');

        $response->assertStatus(200);

        $response->assertInertia(fn ($page) => $page
            ->component('Membership/Index')
            ->has('memberships', 5) // globalAdmin, localManager, rolesManager, + 2 factories = 5
        );
    }

    public function test_local_manager_sees_only_in_scope_memberships()
    {
        $response = $this->actingAs($this->localManagerUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->get('/memberships');

        $response->assertStatus(200);

        $response->assertInertia(fn ($page) => $page
            ->component('Membership/Index')
            ->has('memberships', 3) // localManager, rolesManager, and childUnit member = 3
        );
    }

    public function test_user_with_only_roles_manage_can_access_but_not_execute_lifecycle()
    {
        $response = $this->actingAs($this->rolesManagerUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->get('/memberships');

        $response->assertStatus(200); // Pode visualizar

        $target = Membership::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => User::factory()->create()->id,
            'organization_unit_id' => $this->childUnit->id,
            'status' => Membership::STATUS_PENDING
        ]);

        $approveResponse = $this->actingAs($this->rolesManagerUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->patch("/memberships/{$target->id}/approve");

        $approveResponse->assertStatus(403); // Não pode aprovar
    }

    public function test_local_manager_cannot_approve_out_of_scope_pending()
    {
        $target = Membership::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => User::factory()->create()->id,
            'organization_unit_id' => $this->otherUnit->id,
            'status' => Membership::STATUS_PENDING
        ]);

        $response = $this->actingAs($this->localManagerUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->patch("/memberships/{$target->id}/approve");

        $response->assertStatus(403);
    }

    public function test_local_manager_can_approve_in_scope_pending()
    {
        $target = Membership::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => User::factory()->create()->id,
            'organization_unit_id' => $this->childUnit->id,
            'status' => Membership::STATUS_PENDING
        ]);

        $response = $this->actingAs($this->localManagerUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->patch("/memberships/{$target->id}/approve");

        $response->assertRedirect();

        $this->assertEquals(Membership::STATUS_ACTIVE, $target->fresh()->status);
    }

    public function test_other_tenant_not_visible()
    {
        $otherTenant = Tenant::create(['name' => 'Other Tenant', 'slug' => 'other-tenant', 'is_active' => true]);
        Membership::create([
            'tenant_id' => $otherTenant->id,
            'user_id' => User::factory()->create()->id,
            'status' => Membership::STATUS_ACTIVE,
            'organization_unit_id' => null, // Global
        ]);

        $response = $this->actingAs($this->globalAdminUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->get('/memberships');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Membership/Index')
            ->has('memberships', 5) // Não incluiu o do outro tenant
        );
    }
}
