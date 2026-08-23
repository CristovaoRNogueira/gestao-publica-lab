<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Operations\Models\Action;
use App\Modules\Operations\Models\Process;
use App\Modules\Operations\Models\ActionAttachment;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperationsFeatureTest extends TestCase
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

    public function test_upload_and_download_attachments_with_cross_tenant_block()
    {
        Storage::fake('local');

        $tenant1 = Tenant::create(['name' => 'T1', 'slug' => 't1', 'is_active' => true]);
        $tenant2 = Tenant::create(['name' => 'T2', 'slug' => 't2', 'is_active' => true]);

        $user = User::factory()->create();
        $unit1 = OrganizationUnit::create(['tenant_id' => $tenant1->id, 'type' => 'dept', 'name' => 'U1', 'slug' => 'u1']);

        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant1->id,
            'status' => 'active',
            'organization_unit_id' => $unit1->id,
        ]);
        $role = Role::create(['tenant_id' => $tenant1->id, 'name' => 'R1', 'slug' => 'r1']);
        $role->permissions()->attach(Permission::whereIn('slug', ['actions.view', 'actions.update'])->get());
        $membership->roles()->attach($role);

        $action = Action::create([
            'tenant_id' => $tenant1->id,
            'organization_unit_id' => $unit1->id,
            'title' => 'Minha Ação',
            'priority' => 'medium',
            'status' => 'open'
        ]);

        $file = UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf');

        // Test Upload
        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant1->id])
            ->post(route('actions.attachments.store', $action), [
                'file' => $file,
                'description' => 'Documento de teste'
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('action_attachments', [
            'action_id' => $action->id,
            'original_name' => 'documento.pdf',
        ]);

        $attachment = ActionAttachment::first();
        Storage::disk('local')->assertExists($attachment->file_path);

        // Test Download Authorized
        $downloadResponse = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant1->id])
            ->get(route('actions.attachments.download', [$action, $attachment]));

        $downloadResponse->assertSuccessful();

        // Test View Authorized
        $viewResponse = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant1->id])
            ->get(route('actions.attachments.view', [$action, $attachment]));

        $viewResponse->assertSuccessful();

        // Test Cross-Tenant Block
        $user2 = User::factory()->create();
        $unit2 = OrganizationUnit::create(['tenant_id' => $tenant2->id, 'type' => 'dept', 'name' => 'U2', 'slug' => 'u2']);
        $membership2 = Membership::create([
            'user_id' => $user2->id,
            'tenant_id' => $tenant2->id,
            'status' => 'active',
            'organization_unit_id' => $unit2->id,
        ]);
        $role2 = Role::create(['tenant_id' => $tenant2->id, 'name' => 'R2', 'slug' => 'r2']);
        $role2->permissions()->attach(Permission::whereIn('slug', ['actions.view', 'actions.update'])->get());
        $membership2->roles()->attach($role2);

        $crossTenantResponse = $this->actingAs($user2)
            ->withSession(['tenant_id' => $tenant2->id])
            ->get(route('actions.attachments.download', [$action, $attachment]));

        $crossTenantResponse->assertStatus(403);

        $crossTenantViewResponse = $this->actingAs($user2)
            ->withSession(['tenant_id' => $tenant2->id])
            ->get(route('actions.attachments.view', [$action, $attachment]));

        $crossTenantViewResponse->assertStatus(403);
    }

    public function test_transversal_visibility_without_update_permission()
    {
        $tenant = Tenant::create(['name' => 'T1', 'slug' => 't1', 'is_active' => true]);
        $user = User::factory()->create();
        $unit1 = OrganizationUnit::create(['tenant_id' => $tenant->id, 'type' => 'dept', 'name' => 'U1', 'slug' => 'u1']);

        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unit1->id,
        ]);

        // Tem VIEW mas não tem UPDATE
        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Viewer', 'slug' => 'viewer']);
        $role->permissions()->attach(Permission::whereIn('slug', ['actions.view'])->get());
        $membership->roles()->attach($role);

        $action = Action::create([
            'tenant_id' => $tenant->id,
            'organization_unit_id' => $unit1->id,
            'title' => 'Ação Importante',
            'priority' => 'low',
            'status' => 'open'
        ]);

        // VIEW deve funcionar
        $this->actingAs($user)->withSession(['tenant_id' => $tenant->id])
            ->get(route('actions.show', $action))
            ->assertSuccessful();

        // UPDATE deve ser barrado 403
        $this->actingAs($user)->withSession(['tenant_id' => $tenant->id])
            ->put(route('actions.update', $action), [
                'title' => 'Ação Editada',
                'status' => 'in_progress',
                'priority' => 'medium',
                'organization_unit_id' => $unit1->id,
            ])
            ->assertStatus(403);
    }

    public function test_dashboard_metrics_and_transversal_admin()
    {
        $tenant = Tenant::create(['name' => 'T1', 'slug' => 't1', 'is_active' => true]);
        $user = User::factory()->create();
        $unit = OrganizationUnit::create(['tenant_id' => $tenant->id, 'type' => 'dept', 'name' => 'U1', 'slug' => 'u1']);

        $membership = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'organization_unit_id' => $unit->id,
        ]);

        // Dá VIEW ANY para poder ver dashboard de admin (transversal)
        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Admin', 'slug' => 'admin']);
        $role->permissions()->attach(Permission::whereIn('slug', ['actions.view', 'processes.view', 'organization.scope.global'])->get());
        $membership->roles()->attach($role);

        // Criar uma ação atrasada e outra concluida para contar no Dashboard
        Action::create([
            'tenant_id' => $tenant->id,
            'organization_unit_id' => $unit->id,
            'user_id' => $user->id,
            'title' => 'Atrasada',
            'priority' => 'high',
            'status' => 'open',
            'due_date' => now()->subDays(2),
        ]);

        Action::create([
            'tenant_id' => $tenant->id,
            'organization_unit_id' => $unit->id,
            'user_id' => $user->id,
            'title' => 'Concluída',
            'priority' => 'low',
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $response = $this->actingAs($user)->withSession(['tenant_id' => $tenant->id])
            ->get(route('dashboard'));

        $response->assertSuccessful();
        $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->component('Dashboard')
            ->has('stats.user')
            ->has('stats.admin')
            ->where('stats.user.atrasadas', 1)
            ->where('stats.user.concluidas', 1)
            ->where('stats.admin.pendentes', 1)
            ->where('stats.admin.concluidas', 1)
        );
    }
}
