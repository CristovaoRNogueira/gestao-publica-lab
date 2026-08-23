<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Operations\Models\Process;
use App\Modules\Operations\Models\Action;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessControllerTest extends TestCase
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

    public function test_process_can_be_created_and_tramitado()
    {
        $tenant = Tenant::create(['name' => 'Tenant 1', 'slug' => 'tenant-1', 'is_active' => true]);
        $user = User::factory()->create();
        $unitA = OrganizationUnit::create(['tenant_id' => $tenant->id, 'type' => 'dept', 'name' => 'A', 'slug' => 'a']);
        $unitB = OrganizationUnit::create(['tenant_id' => $tenant->id, 'type' => 'dept', 'name' => 'B', 'slug' => 'b']);

        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unitA->id,
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Role 1', 'slug' => 'role-1']);
        $role->permissions()->attach(Permission::whereIn('slug', [
            'processes.create', 'processes.tramitar', 'processes.view'
        ])->get());
        $membership->roles()->attach($role);

        $action = Action::create([
            'tenant_id' => $tenant->id,
            'organization_unit_id' => $unitA->id,
            'title' => 'Ação Base',
            'priority' => 'low',
            'status' => 'open'
        ]);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->post(route('processes.store'), [
                'action_id' => $action->id,
                'subject' => 'Processo de Teste',
                'origin_unit_id' => $unitA->id,
                'current_unit_id' => $unitA->id,
            ]);

        $response->assertRedirect();
        $process = Process::first();
        $this->assertEquals($unitA->id, $process->current_unit_id);

        // Agora tramitar para Unidade B
        $tramitarResponse = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->post(route('processes.tramitar', $process), [
                'destination_unit_id' => $unitB->id,
                'observation' => 'Encaminhado para analise',
            ]);

        $tramitarResponse->assertRedirect();

        $process->refresh();
        $this->assertEquals($unitB->id, $process->current_unit_id);
        $this->assertEquals('in_progress', $process->status);

        $this->assertDatabaseHas('process_histories', [
            'process_id' => $process->id,
            'action_type' => 'transferred',
            'destination_unit_id' => $unitB->id,
        ]);
    }

    public function test_cannot_tramitar_process_to_unit_in_different_tenant()
    {
        $tenant1 = Tenant::create(['name' => 'Tenant 1', 'slug' => 't1']);
        $tenant2 = Tenant::create(['name' => 'Tenant 2', 'slug' => 't2']);

        $unit1 = OrganizationUnit::create(['tenant_id' => $tenant1->id, 'name' => 'Unit 1', 'slug' => 'u1', 'type' => 'Secretaria']);
        $unit2 = OrganizationUnit::create(['tenant_id' => $tenant2->id, 'name' => 'Unit 2', 'slug' => 'u2', 'type' => 'Secretaria']);

        $user = User::factory()->create();
        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant1->id,
            'status' => 'active',
            'organization_unit_id' => $unit1->id,
        ]);
        $role = Role::create(['tenant_id' => $tenant1->id, 'name' => 'Admin', 'slug' => 'admin']);
        $role->permissions()->attach(Permission::all());
        $membership->roles()->attach($role);

        $process = Process::create([
            'tenant_id' => $tenant1->id,
            'protocol' => 'TEST-123',
            'subject' => 'Subject',
            'origin_unit_id' => $unit1->id,
            'current_unit_id' => $unit1->id,
            'status' => 'open'
        ]);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant1->id])
            ->post(route('processes.tramitar', $process), [
                'destination_unit_id' => $unit2->id, // Another tenant's unit
                'observation' => 'Should fail',
            ]);

        $response->assertStatus(403);
    }
}
