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

class ActionOccurrenceTest extends TestCase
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

    public function test_can_create_action_with_multiple_occurrences()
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

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Role 1', 'slug' => 'role-1']);
        $role->permissions()->attach(Permission::where('slug', 'actions.create')->first());
        $membership->roles()->attach($role);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->post(route('actions.store'), [
                'title' => 'Ação Agendada',
                'organization_unit_id' => $unit->id,
                'priority' => 'high',
                'occurrences' => [
                    [
                        'start_at' => '2026-08-25T09:00',
                        'end_at' => '2026-08-25T10:30',
                        'all_day' => false,
                    ],
                    [
                        'start_at' => '2026-08-28T00:00',
                        'all_day' => true,
                    ]
                ]
            ]);

        $response->assertRedirect();
        
        $action = Action::where('title', 'Ação Agendada')->first();
        $this->assertNotNull($action);
        
        $this->assertCount(2, $action->occurrences);
        
        $this->assertDatabaseHas('action_occurrences', [
            'action_id' => $action->id,
            'start_at' => '2026-08-25 12:00:00',
            'end_at' => '2026-08-25 13:30:00',
            'all_day' => false,
        ]);

        $this->assertDatabaseHas('action_occurrences', [
            'action_id' => $action->id,
            'start_at' => '2026-08-28 03:00:00',
            'end_at' => null,
            'all_day' => true,
        ]);
    }

    public function test_can_update_action_occurrences()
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

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Role 1', 'slug' => 'role-1']);
        $role->permissions()->attach(Permission::where('slug', 'actions.update')->first());
        $membership->roles()->attach($role);

        $action = Action::create([
            'tenant_id' => $tenant->id,
            'organization_unit_id' => $unit->id,
            'title' => 'Ação Agendada',
            'priority' => 'low',
            'status' => 'open'
        ]);

        $action->occurrences()->create([
            'start_at' => '2026-08-20 08:00:00',
            'end_at' => '2026-08-20 12:00:00',
        ]);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->put(route('actions.update', $action), [
                'title' => 'Ação Atualizada',
                'organization_unit_id' => $unit->id,
                'priority' => 'high',
                'status' => 'in_progress',
                'occurrences' => [
                    [
                        'start_at' => '2026-09-01T14:00',
                        'end_at' => '2026-09-01T16:00',
                        'all_day' => false,
                    ]
                ]
            ]);

        $response->assertRedirect();
        
        $action->refresh();
        $this->assertEquals('Ação Atualizada', $action->title);
        $this->assertCount(1, $action->occurrences);
        $this->assertDatabaseMissing('action_occurrences', [
            'start_at' => '2026-08-20 08:00:00'
        ]);
        $this->assertDatabaseHas('action_occurrences', [
            'start_at' => '2026-09-01 17:00:00'
        ]);
    }

    public function test_occurrence_date_validation()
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

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Role 1', 'slug' => 'role-1']);
        $role->permissions()->attach(Permission::where('slug', 'actions.create')->first());
        $membership->roles()->attach($role);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->post(route('actions.store'), [
                'title' => 'Ação Invalida',
                'organization_unit_id' => $unit->id,
                'priority' => 'high',
                'occurrences' => [
                    [
                        'start_at' => '2026-08-25T10:30',
                        'end_at' => '2026-08-25T09:00', // end_at before start_at
                        'all_day' => false,
                    ]
                ]
            ]);

        $response->assertSessionHasErrors(['occurrences.0.end_at']);
    }
}
