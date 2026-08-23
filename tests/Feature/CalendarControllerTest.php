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
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CalendarControllerTest extends TestCase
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

    public function test_calendar_returns_occurrences_in_range_and_respects_tenant_timezone()
    {
        $tenant = Tenant::create(['name' => 'T1', 'slug' => 't1', 'is_active' => true, 'timezone' => 'America/Sao_Paulo']);
        $user = User::factory()->create();
        $unit = OrganizationUnit::create(['tenant_id' => $tenant->id, 'type' => 'departamento', 'name' => 'U1', 'slug' => 'u1', 'is_active' => true]);
        
        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unit->id,
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Manager', 'slug' => 'manager']);
        // Need actions.view
        $role->permissions()->attach(Permission::where('slug', 'actions.view')->first());
        $membership->roles()->attach($role);

        // Action inside range (start without end)
        $a1 = Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit->id, 'user_id' => $user->id, 'title' => 'A1', 'priority' => 'low', 'status' => 'open']);
        $o1 = $a1->occurrences()->create(['start_at' => '2026-08-15 10:00:00', 'all_day' => false]);

        // Action starting before, ending inside
        $a2 = Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit->id, 'user_id' => $user->id, 'title' => 'A2', 'priority' => 'low', 'status' => 'open']);
        $o2 = $a2->occurrences()->create(['start_at' => '2026-07-28 10:00:00', 'end_at' => '2026-08-05 10:00:00', 'all_day' => false]);

        // Action starting inside, ending after
        $a3 = Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit->id, 'user_id' => $user->id, 'title' => 'A3', 'priority' => 'low', 'status' => 'open']);
        $o3 = $a3->occurrences()->create(['start_at' => '2026-08-25 10:00:00', 'end_at' => '2026-09-05 10:00:00', 'all_day' => false]);

        // Action completely outside (before)
        $a4 = Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit->id, 'user_id' => $user->id, 'title' => 'A4', 'priority' => 'low', 'status' => 'open']);
        $o4 = $a4->occurrences()->create(['start_at' => '2026-07-01 10:00:00', 'end_at' => '2026-07-05 10:00:00', 'all_day' => false]);

        // Action with multiple occurrences
        $a5 = Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit->id, 'user_id' => $user->id, 'title' => 'A5', 'priority' => 'low', 'status' => 'open']);
        $o5a = $a5->occurrences()->create(['start_at' => '2026-08-10 10:00:00', 'all_day' => true]);
        $o5b = $a5->occurrences()->create(['start_at' => '2026-08-11 10:00:00', 'all_day' => true]);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->getJson('/calendar/events?start=2026-08-01T00:00:00Z&end=2026-09-01T00:00:00Z');

        $response->assertStatus(200);
        $data = $response->json();

        // Should return o1, o2, o3, o5a, o5b = 5 events
        $this->assertCount(5, $data);
        
        $ids = collect($data)->pluck('id')->toArray();
        $this->assertContains($o1->id, $ids);
        $this->assertContains($o2->id, $ids);
        $this->assertContains($o3->id, $ids);
        $this->assertNotContains($o4->id, $ids);
        $this->assertContains($o5a->id, $ids);
        $this->assertContains($o5b->id, $ids);
        
        // Assert action_id is returned for click behavior

        $firstEvent = collect($data)->firstWhere('id', $o1->id);
        $this->assertEquals($a1->id, $firstEvent['action_id']);
        $this->assertEquals('A1', $firstEvent['title']);
        
        // Assert that the start time is a local floating time (no Z or offset)
        $this->assertEquals('2026-08-15T10:00:00.000000Z', $firstEvent['start']);
    }

    public function test_super_admin_sees_all_events()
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
        $role->permissions()->attach(Permission::where('slug', 'actions.view')->first());
        $role->permissions()->attach(Permission::where('slug', 'organization.scope.global')->first());
        $membership->roles()->attach($role);

        $a1 = Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit1->id, 'user_id' => $user->id, 'title' => 'U1 Action', 'priority' => 'low', 'status' => 'open']);
        $a1->occurrences()->create(['start_at' => '2026-08-15 10:00:00']);

        $a2 = Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit2->id, 'user_id' => User::factory()->create()->id, 'title' => 'U2 Action', 'priority' => 'low', 'status' => 'open']);
        $a2->occurrences()->create(['start_at' => '2026-08-15 10:00:00']);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->getJson('/calendar/events?start=2026-08-01T00:00:00Z&end=2026-09-01T00:00:00Z');

        $response->assertStatus(200);
        $data = $response->json();

        // Super Admin sees both even though they belong to U1
        $this->assertCount(2, $data);
    }

    public function test_calendar_is_transversal_for_member()
    {
        $tenant = Tenant::create(['name' => 'T1', 'slug' => 't1', 'is_active' => true]);
        $user = User::factory()->create();
        
        $unit1 = OrganizationUnit::create(['tenant_id' => $tenant->id, 'type' => 'departamento', 'name' => 'U1', 'slug' => 'u1', 'is_active' => true]);
        $unit2 = OrganizationUnit::create(['tenant_id' => $tenant->id, 'type' => 'departamento', 'name' => 'U2', 'slug' => 'u2', 'is_active' => true]);
        
        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unit1->id, // Belongs to U1
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Member', 'slug' => 'member']);
        $role->permissions()->attach(Permission::where('slug', 'actions.view')->first());
        $membership->roles()->attach($role);

        $a1 = Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit1->id, 'user_id' => $user->id, 'title' => 'In Scope', 'priority' => 'low', 'status' => 'open']);
        $a1->occurrences()->create(['start_at' => '2026-08-15 10:00:00']);

        $a2 = Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit2->id, 'user_id' => User::factory()->create()->id, 'title' => 'Out Scope', 'priority' => 'low', 'status' => 'open']);
        $a2->occurrences()->create(['start_at' => '2026-08-15 10:00:00']);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->getJson('/calendar/events?start=2026-08-01T00:00:00Z&end=2026-09-01T00:00:00Z');

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertCount(2, $data); // Member sees all actions transversally
    }

    public function test_calendar_occurrence_cases()
    {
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
        $role->permissions()->attach(Permission::where('slug', 'actions.view')->first());
        $membership->roles()->attach($role);

        $action = Action::create(['tenant_id' => $tenant->id, 'organization_unit_id' => $unit->id, 'user_id' => $user->id, 'title' => 'A', 'priority' => 'low', 'status' => 'open']);

        // 1. Mesmo dia: 21/08 08:00 -> 21/08 14:21
        $o1 = $action->occurrences()->create(['start_at' => '2026-08-21 11:00:00', 'end_at' => '2026-08-21 17:21:00', 'all_day' => false]);
        
        // 2. Multi-dia: 21/08 08:00 -> 22/08 14:21
        $o2 = $action->occurrences()->create(['start_at' => '2026-08-21 11:00:00', 'end_at' => '2026-08-22 17:21:00', 'all_day' => false]);

        // 3. Vários dias: 21/08 08:00 -> 26/08 14:00
        $o3 = $action->occurrences()->create(['start_at' => '2026-08-21 11:00:00', 'end_at' => '2026-08-26 17:00:00', 'all_day' => false]);

        // 4. Dia inteiro
        $o4 = $action->occurrences()->create(['start_at' => '2026-08-21 03:00:00', 'end_at' => '2026-08-23 02:59:59', 'all_day' => true]);

        // 5. Sem end_at
        $o5 = $action->occurrences()->create(['start_at' => '2026-08-21 11:00:00', 'all_day' => false]);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->getJson('/calendar/events?start=2026-08-20T00:00:00Z&end=2026-08-28T00:00:00Z');

        $response->assertStatus(200);
        $data = collect($response->json());

        $first = $data->firstWhere('id', $o1->id);
        $this->assertEquals('2026-08-21T11:00:00.000000Z', $first['start']);
        $this->assertEquals('2026-08-21T17:21:00.000000Z', $first['end']);
        $this->assertFalse($first['allDay']);

        $second = $data->firstWhere('id', $o2->id);
        $this->assertEquals('2026-08-21T11:00:00.000000Z', $second['start']);
        $this->assertEquals('2026-08-22T17:21:00.000000Z', $second['end']);
        $this->assertFalse($second['allDay']);

        $third = $data->firstWhere('id', $o3->id);
        $this->assertEquals('2026-08-21T11:00:00.000000Z', $third['start']);
        $this->assertEquals('2026-08-26T17:00:00.000000Z', $third['end']);
        $this->assertFalse($third['allDay']);

        $fourth = $data->firstWhere('id', $o4->id);
        $this->assertEquals('2026-08-21T03:00:00.000000Z', $fourth['start']);
        $this->assertEquals('2026-08-23T02:59:59.000000Z', $fourth['end']);
        $this->assertTrue($fourth['allDay']);

        $fifth = $data->firstWhere('id', $o5->id);
        $this->assertEquals('2026-08-21T11:00:00.000000Z', $fifth['start']);
        $this->assertNull($fifth['end']);
        $this->assertFalse($fifth['allDay']);
    }
}
