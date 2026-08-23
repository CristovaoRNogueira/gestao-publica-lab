<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Operations\Models\Action;
use App\Modules\Operations\Models\ActionOccurrence;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Inertia\Testing\AssertableInertia as Assert;

class ActionOccurrenceDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('tenants:sync-admin-capabilities');
        foreach (\App\Modules\Tenancy\Enums\PermissionSlug::cases() as $case) {
            Permission::firstOrCreate(
                ['slug' => $case->value],
                ['name' => $case->label(), 'description' => $case->description()]
            );
        }
    }

    public function test_dashboard_identifies_today_activity_by_occurrence_not_due_date()
    {
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 8, 21, 20, 0, 0, 'UTC'));
        $tenant = Tenant::create(['name' => 'T1', 'slug' => 't1', 'is_active' => true]);
        $user = User::factory()->create();
        $unit = OrganizationUnit::create(['tenant_id' => $tenant->id, 'type' => 'departamento', 'name' => 'U1', 'slug' => 'u1', 'is_active' => true]);

        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unit->id,
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Manager', 'slug' => 'manager']);
        $role->permissions()->attach(Permission::where('slug', 'organization-units.update')->first());
        $membership->roles()->attach($role);

        $action = Action::create([
            'tenant_id' => $tenant->id,
            'organization_unit_id' => $unit->id,
            'user_id' => $user->id,
            'title' => 'Visita às Escolas',
            'priority' => 'low',
            'status' => 'open',
            'due_date' => now()->addDays(7)->format('Y-m-d')
        ]);
        
        $action->occurrences()->create([
            'start_at' => now()->setHour(14)->setMinute(0)->format('Y-m-d H:i:s'),
            'all_day' => false,
        ]);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->get('/dashboard');

        $response->assertStatus(200);

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('stats.user_lists.hoje', 1)
            ->where('stats.user_lists.hoje.0.id', $action->id)
        );
    }

    public function test_dashboard_next_activity_uses_next_future_occurrence()
    {
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 8, 21, 20, 0, 0, 'UTC'));
        $tenant = Tenant::create(['name' => 'T1', 'slug' => 't1', 'is_active' => true]);
        $user = User::factory()->create();
        $unit = OrganizationUnit::create(['tenant_id' => $tenant->id, 'type' => 'departamento', 'name' => 'U1', 'slug' => 'u1', 'is_active' => true]);

        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unit->id,
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Manager', 'slug' => 'manager']);
        $role->permissions()->attach(Permission::where('slug', 'organization-units.update')->first());
        $membership->roles()->attach($role);

        $action = Action::create([
            'tenant_id' => $tenant->id,
            'organization_unit_id' => $unit->id,
            'user_id' => $user->id,
            'title' => 'Visita Futura',
            'priority' => 'low',
            'status' => 'open',
            'due_date' => now()->addDays(14)->format('Y-m-d')
        ]);
        
        $action->occurrences()->create([
            'start_at' => now()->addDays(1)->setHour(14)->setMinute(0)->format('Y-m-d H:i:s'),
            'all_day' => false,
        ]);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->get('/dashboard');

        $response->assertStatus(200);

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('stats.user_lists.proximas_atividades', 1)
            ->where('stats.user_lists.proximas_atividades.0.id', $action->id)
        );
    }

    public function test_super_admin_dashboard_sees_global_kpis()
    {
        $tenant = Tenant::create(['name' => 'T1', 'slug' => 't1', 'is_active' => true]);
        $user = User::factory()->create();
        $unit1 = OrganizationUnit::create(['tenant_id' => $tenant->id, 'type' => 'departamento', 'name' => 'U1', 'slug' => 'u1', 'is_active' => true]);
        $unit2 = OrganizationUnit::create(['tenant_id' => $tenant->id, 'type' => 'departamento', 'name' => 'U2', 'slug' => 'u2', 'is_active' => true]);

        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unit1->id,
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Global Admin', 'slug' => 'global-admin']);
        $role->permissions()->attach(Permission::where('slug', 'organization.scope.global')->first());
        $membership->roles()->attach($role);

        // 1 pending in U1
        Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit1->id, 'user_id' => $user->id, 'title' => 'A1', 'priority' => 'low', 'status' => 'open']);
        // 1 in progress in U2
        Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit2->id, 'user_id' => $user->id, 'title' => 'A2', 'priority' => 'low', 'status' => 'in_progress']);
        // 1 completed in U1
        Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit1->id, 'user_id' => $user->id, 'title' => 'A3', 'priority' => 'low', 'status' => 'completed']);
        // 1 overdue in U2 (status not completed)
        Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit2->id, 'user_id' => $user->id, 'title' => 'A4', 'priority' => 'low', 'status' => 'open', 'due_date' => now()->subDays(2)->format('Y-m-d')]);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->get('/dashboard');

        $response->assertStatus(200);

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('stats.admin.pendentes', 2) // A1 and A4
            ->where('stats.admin.andamento', 1) // A2
            ->where('stats.admin.concluidas', 1) // A3
            ->where('stats.admin.atrasadas', 1) // A4
        );
    }
}
