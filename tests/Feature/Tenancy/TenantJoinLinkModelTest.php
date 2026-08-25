<?php

namespace Tests\Feature\Tenancy;

use App\Models\User;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\TenantJoinLink;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TenantJoinLinkModelTest extends TestCase
{
    use RefreshDatabase;

    private function createTenant(): Tenant
    {
        return Tenant::create(['name' => 'Test Tenant', 'slug' => 'test-tenant-' . Str::random(5)]);
    }

    private function createRole(Tenant $tenant): Role
    {
        return Role::create(['name' => 'Test Role', 'slug' => 'test-role-' . Str::random(5), 'tenant_id' => $tenant->id]);
    }

    private function createUnit(Tenant $tenant): OrganizationUnit
    {
        return OrganizationUnit::create(['name' => 'Test Unit', 'tenant_id' => $tenant->id, 'type' => 'department', 'slug' => 'test-unit-' . Str::random(5)]);
    }

    public function test_it_creates_a_join_link_successfully()
    {
        $tenant = $this->createTenant();
        $role = $this->createRole($tenant);
        $user = User::factory()->create();

        $link = TenantJoinLink::factory()->create([
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'created_by_user_id' => $user->id,
        ]);

        $this->assertDatabaseHas('tenant_join_links', [
            'id' => $link->id,
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->assertTrue($link->isActive());
    }

    public function test_it_cascades_delete_on_tenant_deletion()
    {
        $tenant = $this->createTenant();
        $role = $this->createRole($tenant);
        $user = User::factory()->create();

        $link = TenantJoinLink::factory()->create([
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'created_by_user_id' => $user->id,
        ]);

        $this->assertDatabaseHas('tenant_join_links', ['id' => $link->id]);

        $tenant->delete();

        $this->assertDatabaseMissing('tenant_join_links', ['id' => $link->id]);
    }

    public function test_it_restricts_delete_on_role_deletion()
    {
        $tenant = $this->createTenant();
        $role = $this->createRole($tenant);
        $user = User::factory()->create();

        $link = TenantJoinLink::factory()->create([
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'created_by_user_id' => $user->id,
        ]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/foreign key/i');

        $role->delete();
    }

    public function test_it_restricts_delete_on_user_deletion()
    {
        $tenant = $this->createTenant();
        $role = $this->createRole($tenant);
        $user = User::factory()->create();

        $link = TenantJoinLink::factory()->create([
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'created_by_user_id' => $user->id,
        ]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/foreign key/i');

        $user->delete();
    }

    public function test_it_restricts_delete_on_organization_unit_deletion()
    {
        $tenant = $this->createTenant();
        $role = $this->createRole($tenant);
        $unit = $this->createUnit($tenant);
        $user = User::factory()->create();

        $link = TenantJoinLink::factory()->withUnit($unit->id)->create([
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'created_by_user_id' => $user->id,
        ]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/foreign key/i');

        $unit->delete();
    }

    public function test_is_active_check()
    {
        $tenant = $this->createTenant();
        $role = $this->createRole($tenant);
        $user = User::factory()->create();

        $activeLink = TenantJoinLink::factory()->create([
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'created_by_user_id' => $user->id,
        ]);

        $revokedLink = TenantJoinLink::factory()->revoked()->create([
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'created_by_user_id' => $user->id,
        ]);

        $expiredLink = TenantJoinLink::factory()->expired()->create([
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'created_by_user_id' => $user->id,
        ]);

        $this->assertTrue($activeLink->isActive());
        $this->assertFalse($revokedLink->isActive());
        $this->assertFalse($expiredLink->isActive());
    }

    public function test_token_hash_must_be_unique()
    {
        $tenant = $this->createTenant();
        $role = $this->createRole($tenant);
        $user = User::factory()->create();

        $hash = hash('sha256', 'fixed-token');

        TenantJoinLink::factory()->create([
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'created_by_user_id' => $user->id,
            'token_hash' => $hash,
        ]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/unique constraint/i');

        TenantJoinLink::factory()->create([
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'created_by_user_id' => $user->id,
            'token_hash' => $hash,
        ]);
    }
}
