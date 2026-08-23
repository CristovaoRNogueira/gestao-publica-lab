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

    public function test_global_admin_can_upload_logo(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $tenant = Tenant::create(['name' => 'Logo Tenant', 'slug' => 'logo-tenant', 'is_active' => true]);
        $user = User::factory()->create();

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Global Admin', 'slug' => 'global-admin']);
        $permissionId = Permission::where('slug', PermissionSlug::ORGANIZATION_SCOPE_GLOBAL->value)->value('id');
        $role->permissions()->sync([$permissionId]);

        $user->memberships()->create([
            'tenant_id' => $tenant->id,
            'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE,
        ])->roles()->attach($role->id);

        $file = \Illuminate\Http\Testing\File::create('logo.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->post('/settings/organization/logo', [
                'logo' => $file,
            ]);

        $response->assertRedirect('/settings/organization');
        $tenant->refresh();

        $this->assertNotNull($tenant->logo_path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($tenant->logo_path);
    }

    public function test_invalid_logo_upload_is_rejected(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $tenant = Tenant::create(['name' => 'Logo Tenant', 'slug' => 'logo-tenant-invalid', 'is_active' => true]);
        $user = User::factory()->create();

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Global Admin', 'slug' => 'global-admin']);
        $permissionId = Permission::where('slug', PermissionSlug::ORGANIZATION_SCOPE_GLOBAL->value)->value('id');
        $role->permissions()->sync([$permissionId]);

        $user->memberships()->create([
            'tenant_id' => $tenant->id,
            'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE,
        ])->roles()->attach($role->id);

        $file = \Illuminate\Http\Testing\File::create('document.pdf', 100, 'application/pdf');

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->post('/settings/organization/logo', [
                'logo' => $file,
            ]);

        $response->assertSessionHasErrors('logo');
    }

    public function test_large_logo_is_rejected(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $tenant = Tenant::create(['name' => 'Logo Tenant', 'slug' => 'logo-tenant-large', 'is_active' => true]);
        $user = User::factory()->create();

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Global Admin', 'slug' => 'global-admin']);
        $permissionId = Permission::where('slug', PermissionSlug::ORGANIZATION_SCOPE_GLOBAL->value)->value('id');
        $role->permissions()->sync([$permissionId]);

        $user->memberships()->create([
            'tenant_id' => $tenant->id,
            'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE,
        ])->roles()->attach($role->id);

        // Max is 2048 KB (2MB). We create a 3MB file.
        $file = \Illuminate\Http\Testing\File::create('logo.jpg', 3000, 'image/jpeg');

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->post('/settings/organization/logo', [
                'logo' => $file,
            ]);

        $response->assertSessionHasErrors('logo');
    }

    public function test_replacing_logo_deletes_old_file(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $tenant = Tenant::create(['name' => 'Logo Tenant', 'slug' => 'logo-tenant-replace', 'is_active' => true, 'logo_path' => 'old_logo.jpg']);
        \Illuminate\Support\Facades\Storage::disk('public')->put('old_logo.jpg', 'content');

        $user = User::factory()->create();
        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Global Admin', 'slug' => 'global-admin']);
        $permissionId = Permission::where('slug', PermissionSlug::ORGANIZATION_SCOPE_GLOBAL->value)->value('id');
        $role->permissions()->sync([$permissionId]);

        $user->memberships()->create([
            'tenant_id' => $tenant->id,
            'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE,
        ])->roles()->attach($role->id);

        $file = \Illuminate\Http\Testing\File::create('new_logo.jpg', 100, 'image/jpeg');

        $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->post('/settings/organization/logo', [
                'logo' => $file,
            ]);

        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing('old_logo.jpg');
        $tenant->refresh();
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($tenant->logo_path);
    }

    public function test_global_admin_can_remove_logo(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $tenant = Tenant::create(['name' => 'Logo Tenant', 'slug' => 'logo-tenant-remove', 'is_active' => true, 'logo_path' => 'old_logo.jpg']);
        \Illuminate\Support\Facades\Storage::disk('public')->put('old_logo.jpg', 'content');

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
            ->delete('/settings/organization/logo');

        $response->assertRedirect('/settings/organization');
        $tenant->refresh();
        $this->assertNull($tenant->logo_path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing('old_logo.jpg');
    }

    public function test_user_without_permission_cannot_update_logo(): void
    {
        $tenant = Tenant::create(['name' => 'Logo Tenant', 'slug' => 'logo-tenant-no-perm', 'is_active' => true]);
        $user = User::factory()->create();

        $user->memberships()->create([
            'tenant_id' => $tenant->id,
            'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE,
        ]);

        $file = \Illuminate\Http\Testing\File::create('logo.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenant->id])
            ->post('/settings/organization/logo', [
                'logo' => $file,
            ]);

        $response->assertForbidden();
    }
}

