<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\Permission;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Operations\Models\Action;
use App\Modules\Operations\Models\Process;

class OperationsScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (\App\Modules\Tenancy\Enums\PermissionSlug::cases() as $case) {
            Permission::firstOrCreate(
                ['slug' => $case->value],
                ['name' => $case->label(), 'description' => $case->description()]
            );
        }
    }

    public function test_user_can_view_own_unit_actions_but_not_siblings()
    {
        $owner = User::factory()->create();
        $tenant = app(\App\Modules\Tenancy\Services\CreateTenantService::class)->execute($owner, ['name' => 'Test Tenant']);

        $parentUnit = OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'Parent', 'slug' => 'parent', 'type' => 'department']);
        $unitA = OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'Unit A', 'slug' => 'unit-a', 'parent_id' => $parentUnit->id, 'type' => 'department']);
        $unitB = OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'Unit B', 'slug' => 'unit-b', 'parent_id' => $parentUnit->id, 'type' => 'department']);
        $childA = OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'Child A', 'slug' => 'child-a', 'parent_id' => $unitA->id, 'type' => 'department']);

        $user = User::factory()->create();
        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unitA->id,
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Unit Manager', 'slug' => 'unit-manager']);
        $role->permissions()->attach(Permission::whereIn('slug', ['actions.view', 'organization_units.update'])->get());
        $membership->roles()->attach($role);

        // Actions
        $actionUnitA = Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unitA->id, 'title' => 'A', 'priority' => 'low', 'status' => 'open']);
        $actionChildA = Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $childA->id, 'title' => 'Child A', 'priority' => 'low', 'status' => 'open']);
        $actionUnitB = Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unitB->id, 'title' => 'B', 'priority' => 'low', 'status' => 'open']);

        $response = $this->actingAs($user)->withSession(['tenant_id' => $tenant->id])->get('/actions');

        $response->assertSuccessful();
        $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->component('Operations/Actions/Index')
            ->has('actions.data', 2) // Should see Unit A and Child A, but not Unit B
        );
    }

    public function test_user_cannot_create_action_in_sibling_unit()
    {
        $owner = User::factory()->create();
        $tenant = app(\App\Modules\Tenancy\Services\CreateTenantService::class)->execute($owner, ['name' => 'Test Tenant']);

        $parentUnit = OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'Parent', 'slug' => 'parent2', 'type' => 'department']);
        $unitA = OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'Unit A', 'slug' => 'unit-a2', 'parent_id' => $parentUnit->id, 'type' => 'department']);
        $unitB = OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'Unit B', 'slug' => 'unit-b2', 'parent_id' => $parentUnit->id, 'type' => 'department']);

        $user = User::factory()->create();
        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unitA->id,
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Manager', 'slug' => 'manager']);
        $role->permissions()->attach(Permission::whereIn('slug', ['actions.view', 'actions.create'])->get());
        $membership->roles()->attach($role);

        $response = $this->actingAs($user)->withSession(['tenant_id' => $tenant->id])->post('/actions', [
            'title' => 'Test Action',
            'organization_unit_id' => $unitB->id,
            'priority' => 'low',
        ]);

        $response->assertStatus(403);
    }

    public function test_regular_member_sees_only_own_actions_not_unit_actions()
    {
        $owner = User::factory()->create();
        $tenant = app(\App\Modules\Tenancy\Services\CreateTenantService::class)->execute($owner, ['name' => 'Test Tenant']);

        $unit = OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'Unit', 'slug' => 'unit-transversal', 'type' => 'department']);

        $user = User::factory()->create();
        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unit->id,
        ]);

        // Only actions.view — no update = regular member, not manager
        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Viewer', 'slug' => 'viewer-transversal']);
        $role->permissions()->attach(Permission::where('slug', 'actions.view')->first());
        $membership->roles()->attach($role);

        // Action where user is responsible
        Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit->id, 'user_id' => $user->id, 'title' => 'My Action', 'priority' => 'low', 'status' => 'open']);
        // Action in the same unit but NOT belonging to user
        Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit->id, 'title' => 'Other Action', 'priority' => 'low', 'status' => 'open']);

        $response = $this->actingAs($user)->withSession(['tenant_id' => $tenant->id])->get('/actions');

        $response->assertSuccessful();
        $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->component('Operations/Actions/Index')
            ->has('actions.data', 1) // Only sees own action, not all unit actions
        );
    }

    public function test_regular_member_can_see_unit_actions_when_requested()
    {
        $owner = User::factory()->create();
        $tenant = app(\App\Modules\Tenancy\Services\CreateTenantService::class)->execute($owner, ['name' => 'Test Tenant']);

        $unit = OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'Unit', 'slug' => 'unit-transversal2', 'type' => 'department']);

        $user = User::factory()->create();
        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unit->id,
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Viewer', 'slug' => 'viewer-transversal2']);
        $role->permissions()->attach(Permission::where('slug', 'actions.view')->first());
        $membership->roles()->attach($role);

        Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit->id, 'user_id' => $user->id, 'title' => 'My Action', 'priority' => 'low', 'status' => 'open']);
        Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit->id, 'title' => 'Other Action', 'priority' => 'low', 'status' => 'open']);

        $response = $this->actingAs($user)->withSession(['tenant_id' => $tenant->id])->get('/actions?perspective=unit_actions');

        $response->assertSuccessful();
        $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->component('Operations/Actions/Index')
            ->has('actions.data', 2) // Sees both actions because they requested unit_actions perspective
        );
    }

    public function test_manager_can_see_transversal_actions()
    {
        $owner = User::factory()->create();
        $tenant = app(\App\Modules\Tenancy\Services\CreateTenantService::class)->execute($owner, ['name' => 'Test Tenant']);

        $unitA = OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'Unit A', 'slug' => 'unit-a', 'type' => 'department']);
        $unitB = OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'Unit B', 'slug' => 'unit-b', 'type' => 'department']);

        $user = User::factory()->create();
        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unitA->id,
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Manager', 'slug' => 'manager']);
        $role->permissions()->attach(Permission::whereIn('slug', ['actions.view', 'organization_units.update'])->get());
        $membership->roles()->attach($role);

        // Action in Unit B where manager is participant
        $action = Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unitB->id, 'title' => 'Transversal Action', 'priority' => 'low', 'status' => 'open']);
        $action->participants()->attach($user->id);

        $response = $this->actingAs($user)->withSession(['tenant_id' => $tenant->id])->get('/actions?perspective=transversal');

        $response->assertSuccessful();
        $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->component('Operations/Actions/Index')
            ->has('actions.data', 1) // Sees the transversal action
        );
    }

    public function test_filters_status_and_overdue_correctly_on_index()
    {
        $owner = User::factory()->create();
        $tenant = app(\App\Modules\Tenancy\Services\CreateTenantService::class)->execute($owner, ['name' => 'Test Tenant']);

        $unit = OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'Unit', 'slug' => 'unit-filters', 'type' => 'department']);

        $user = User::factory()->create();
        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unit->id,
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Manager', 'slug' => 'manager-filters']);
        $role->permissions()->attach(Permission::whereIn('slug', ['actions.view', 'organization_units.update'])->get());
        $membership->roles()->attach($role);

        // Actions
        Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit->id, 'title' => 'Pending', 'priority' => 'low', 'status' => 'open']);
        Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit->id, 'title' => 'In Progress', 'priority' => 'low', 'status' => 'in_progress']);
        Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit->id, 'title' => 'Completed', 'priority' => 'low', 'status' => 'completed']);

        // Overdue Action
        Action::create([
            'tenant_id' => $tenant->id,
            'organization_unit_id' => $unit->id,
            'title' => 'Overdue',
            'priority' => 'low',
            'status' => 'open',
            'due_date' => now()->subDays(2)
        ]);

        // Test status=open (should see 2: Pending and Overdue)
        $response = $this->actingAs($user)->withSession(['tenant_id' => $tenant->id])->get('/actions?status=open');
        $response->assertInertia(fn ($page) => $page->has('actions.data', 2));

        // Test status=in_progress (should see 1)
        $response = $this->actingAs($user)->withSession(['tenant_id' => $tenant->id])->get('/actions?status=in_progress');
        $response->assertInertia(fn ($page) => $page->has('actions.data', 1));

        // Test overdue=1 (should see 1)
        $response = $this->actingAs($user)->withSession(['tenant_id' => $tenant->id])->get('/actions?overdue=1');
        $response->assertInertia(fn ($page) => $page->has('actions.data', 1));
    }

    public function test_member_can_create_action_in_allowed_unit()
    {
        $owner = User::factory()->create();
        $tenant = app(\App\Modules\Tenancy\Services\CreateTenantService::class)->execute($owner, ['name' => 'Test Tenant']);

        $unitA = OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'Unit A', 'slug' => 'unit-a-create', 'type' => 'department']);
        $unitB = OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'Unit B', 'slug' => 'unit-b-create', 'type' => 'department']);

        $user = User::factory()->create();
        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unitA->id,
        ]);

        // Member with create permission
        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Member Create', 'slug' => 'member-create']);
        $role->permissions()->attach(Permission::whereIn('slug', ['actions.view', 'actions.create'])->get());
        $membership->roles()->attach($role);

        // 1. Can open create form
        $response = $this->actingAs($user)->withSession(['tenant_id' => $tenant->id])->get('/actions/create');
        $response->assertSuccessful();

        // 2. Can create in their unit (Unit A)
        $response = $this->actingAs($user)->withSession(['tenant_id' => $tenant->id])->post('/actions', [
            'title' => 'Test Action',
            'organization_unit_id' => $unitA->id,
            'priority' => 'low',
        ]);
        $response->assertRedirect('/actions/' . Action::first()->id);
        $this->assertDatabaseHas('actions', ['title' => 'Test Action', 'organization_unit_id' => $unitA->id]);

        // 3. Cannot create in another unit (Unit B)
        $response = $this->actingAs($user)->withSession(['tenant_id' => $tenant->id])->post('/actions', [
            'title' => 'Test Action B',
            'organization_unit_id' => $unitB->id,
            'priority' => 'low',
        ]);
        $response->assertForbidden();

        // 4. User without actions.create cannot open create form
        $userWithoutCreate = User::factory()->create();
        $membershipWithoutCreate = Membership::create([
            'user_id' => $userWithoutCreate->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unitA->id,
        ]);
        $roleWithoutCreate = Role::create(['tenant_id' => $tenant->id, 'name' => 'Member View', 'slug' => 'member-view']);
        $roleWithoutCreate->permissions()->attach(Permission::whereIn('slug', ['actions.view'])->get());
        $membershipWithoutCreate->roles()->attach($roleWithoutCreate);

        $response = $this->actingAs($userWithoutCreate)->withSession(['tenant_id' => $tenant->id])->get('/actions/create');
        $response->assertForbidden();
    }
}
