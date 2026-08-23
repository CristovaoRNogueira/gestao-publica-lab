<?php

namespace Tests\Feature\Tenancy;

use App\Models\User;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\Permission;
use App\Modules\Tenancy\Enums\PermissionSlug;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PermissionCatalogSeeder::class);
    }

    public function test_global_admin_can_access_organization_settings_page(): void
    {
        $tenant = Tenant::create(['name' => 'Settings Tenant', 'slug' => 'settings-tenant-1', 'is_active' => true]);
        $user = User::factory()->create();
        
        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Global Admin', 'slug' => 'global-admin']);
        $permissionId = Permission::where('slug', PermissionSlug::ORGANIZATION_SCOPE_GLOBAL->value)->value('id');
        $role->permissions()->sync([$permissionId]);
        
        $user->memberships()->create([
            'tenant_id' => $tenant->id,
            'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE,
        ])->roles()->attach($role->id);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->get('/settings/organization');

        $response->assertOk();
    }

    public function test_user_without_global_admin_cannot_access_organization_settings(): void
    {
        $tenant = Tenant::create(['name' => 'Settings Tenant', 'slug' => 'settings-tenant-2', 'is_active' => true]);
        $user = User::factory()->create();
        
        $user->memberships()->create([
            'tenant_id' => $tenant->id,
            'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->get('/settings/organization');

        $response->assertForbidden();
    }

    public function test_global_admin_can_update_organization_name_and_timezone(): void
    {
        $tenant = Tenant::create([
            'name' => 'Old Name',
            'slug' => 'settings-tenant-3',
            'is_active' => true,
            'timezone' => 'America/Sao_Paulo'
        ]);
        
        $user = User::factory()->create();
        
        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Global Admin', 'slug' => 'global-admin']);
        $permissionId = Permission::where('slug', PermissionSlug::ORGANIZATION_SCOPE_GLOBAL->value)->value('id');
        $role->permissions()->sync([$permissionId]);
        
        $user->memberships()->create([
            'tenant_id' => $tenant->id,
            'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE,
        ])->roles()->attach($role->id);

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->patch('/settings/organization', [
                'name' => 'New Name',
                'timezone' => 'America/New_York',
            ]);

        $response->assertRedirect('/settings/organization');
        $response->assertSessionHasNoErrors();
        
        $tenant->refresh();
        $this->assertEquals('New Name', $tenant->name);
        $this->assertEquals('America/New_York', $tenant->timezone);
    }
}

