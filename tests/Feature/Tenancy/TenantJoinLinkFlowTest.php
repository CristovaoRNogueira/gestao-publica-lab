<?php

namespace Tests\Feature\Tenancy;

use App\Models\User;
use App\Modules\Tenancy\Enums\PermissionSlug;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\TenantJoinLink;
use App\Modules\Tenancy\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TenantJoinLinkFlowTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $adminUser;
    private Role $adminRole;
    private Role $targetRole;
    private OrganizationUnit $unit;
    private Membership $adminMembership;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'JoinLink Test Tenant', 'slug' => 'join-link-tenant', 'is_active' => true]);

        $this->adminRole = Role::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Admin Role',
            'slug' => 'admin-role',
        ]);
        $perm1 = Permission::firstOrCreate(['name' => 'memberships.manage', 'slug' => 'memberships.manage']);
        $perm2 = Permission::firstOrCreate(['name' => 'organization.scope.global', 'slug' => 'organization.scope.global']);
        $this->adminRole->permissions()->attach([$perm1->id, $perm2->id]);

        $this->targetRole = Role::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Target Role',
            'slug' => 'target-role',
        ]);

        $this->unit = OrganizationUnit::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Unit',
            'type' => 'departamento',
            'slug' => 'unit'
        ]);

        $this->adminUser = User::factory()->create();
        $this->adminMembership = Membership::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->adminUser->id,
            'status' => Membership::STATUS_ACTIVE,
        ]);
        $this->adminMembership->roles()->attach($this->adminRole->id);
    }

    public function test_admin_can_create_join_link(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->post('/join-links', [
                'role_id' => $this->targetRole->id,
                'organization_unit_id' => $this->unit->id,
                'expires_at' => now()->addDays(7)->toDateTimeString(),
            ]);

        $response->assertRedirect();

        $flash = session('flash');
        $this->assertIsArray($flash);
        $this->assertArrayHasKey('join_link_url', $flash);
        $this->assertStringContainsString('/join/', $flash['join_link_url']);
        $this->assertArrayHasKey('success', $flash);
        $this->assertNotEmpty($flash['success']);

        $this->assertDatabaseHas('tenant_join_links', [
            'tenant_id' => $this->tenant->id,
            'role_id' => $this->targetRole->id,
            'status' => TenantJoinLink::STATUS_ACTIVE,
        ]);
    }

    public function test_admin_can_revoke_join_link(): void
    {
        $link = TenantJoinLink::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role_id' => $this->targetRole->id,
            'created_by_user_id' => $this->adminUser->id,
            'status' => TenantJoinLink::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->patch("/join-links/{$link->id}/revoke");

        $response->assertRedirect();
        $this->assertDatabaseHas('tenant_join_links', [
            'id' => $link->id,
            'status' => TenantJoinLink::STATUS_REVOKED,
        ]);
    }

    public function test_public_user_can_view_valid_join_link(): void
    {
        $token = Str::random(32);
        $link = TenantJoinLink::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role_id' => $this->targetRole->id,
            'organization_unit_id' => $this->unit->id,
            'created_by_user_id' => $this->adminUser->id,
            'token_hash' => hash('sha256', $token),
        ]);

        $response = $this->get("/join/{$token}");
        $response->assertStatus(200);
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('JoinLink/PublicJoin')
            ->where('tenant_name', $this->tenant->name)
        );
    }

    public function test_public_user_sees_invalid_page_for_revoked_link(): void
    {
        $token = Str::random(32);
        $link = TenantJoinLink::factory()->revoked()->create([
            'tenant_id' => $this->tenant->id,
            'role_id' => $this->targetRole->id,
            'created_by_user_id' => $this->adminUser->id,
            'token_hash' => hash('sha256', $token),
        ]);

        $response = $this->get("/join/{$token}");
        $response->assertStatus(200);
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('JoinLink/Invalid')
        );
    }

    public function test_unauthenticated_user_can_submit_join_link_and_creates_account(): void
    {
        $token = Str::random(32);
        $link = TenantJoinLink::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role_id' => $this->targetRole->id,
            'organization_unit_id' => $this->unit->id,
            'created_by_user_id' => $this->adminUser->id,
            'token_hash' => hash('sha256', $token),
        ]);

        $response = $this->post("/join/{$token}", [
            'name' => 'New User',
            'email' => 'new@user.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect('/pending-approval');

        $user = User::where('email', 'new@user.com')->first();
        $this->assertNotNull($user);

        $this->assertDatabaseHas('memberships', [
            'tenant_id' => $this->tenant->id,
            'user_id' => $user->id,
            'status' => Membership::STATUS_PENDING,
        ]);
    }

    public function test_existing_email_returns_error_for_unauthenticated_user(): void
    {
        $token = Str::random(32);
        $link = TenantJoinLink::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role_id' => $this->targetRole->id,
            'created_by_user_id' => $this->adminUser->id,
            'token_hash' => hash('sha256', $token),
        ]);

        $existingUser = User::factory()->create();

        $response = $this->post("/join/{$token}", [
            'name' => 'Existing User',
            'email' => $existingUser->email,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('memberships', [
            'user_id' => $existingUser->id,
        ]);
    }

    public function test_authenticated_user_can_join_and_gets_pending_membership(): void
    {
        $token = Str::random(32);
        $link = TenantJoinLink::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role_id' => $this->targetRole->id,
            'created_by_user_id' => $this->adminUser->id,
            'token_hash' => hash('sha256', $token),
        ]);

        $authUser = User::factory()->create();

        $response = $this->actingAs($authUser)->post("/join/{$token}");

        $response->assertRedirect('/pending-approval');

        $this->assertDatabaseHas('memberships', [
            'tenant_id' => $this->tenant->id,
            'user_id' => $authUser->id,
            'status' => Membership::STATUS_PENDING,
        ]);
    }

    public function test_authenticated_user_with_active_membership_is_blocked(): void
    {
        $token = Str::random(32);
        $link = TenantJoinLink::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role_id' => $this->targetRole->id,
            'created_by_user_id' => $this->adminUser->id,
            'token_hash' => hash('sha256', $token),
        ]);

        $authUser = User::factory()->create();
        Membership::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $authUser->id,
            'status' => Membership::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($authUser)->post("/join/{$token}");

        $response->assertRedirect('/dashboard');
        // Because exception is caught and redirected to dashboard
    }
}
