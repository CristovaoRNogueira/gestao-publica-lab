<?php

namespace Tests\Feature\Tenancy;

use App\Models\User;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\TenantInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use App\Modules\Tenancy\Notifications\TenantInvitationNotification;
use Tests\TestCase;
use App\Modules\Tenancy\Enums\PermissionSlug;
use Illuminate\Support\Str;

class TenantInvitationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PermissionCatalogSeeder::class);
    }

    private function createAdmin(Tenant $tenant): User
    {
        $admin = User::factory()->create();
        $membership = Membership::create(['user_id' => $admin->id, 'tenant_id' => $tenant->id, 'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE]);
        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Admin', 'slug' => 'admin']);
        // Sync permissions manually for the test
        $permissions = \App\Modules\Tenancy\Models\Permission::whereIn('slug', [
            PermissionSlug::INVITATIONS_VIEW->value,
            PermissionSlug::INVITATIONS_MANAGE->value,
            PermissionSlug::ORGANIZATION_SCOPE_GLOBAL->value
        ])->pluck('id');
        $role->permissions()->sync($permissions);
        $membership->roles()->sync([$role->id]);

        return $admin;
    }

    public function test_authorized_tenant_admin_can_create_invitation()
    {
        Notification::fake();
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't1', 'is_active' => true]);
        $admin = $this->createAdmin($tenant);
        $role = Role::create(['name' => 'Test', 'slug' => 'test-role', 'tenant_id' => $tenant->id]);

        $this->actingAs($admin);
        session(['tenant_id' => $tenant->id]);

        $response = $this->post('/invitations', [
            'email' => 'TEST@example.com',
            'role_id' => $role->id,
        ]);

        $response->assertRedirect('/invitations');
        $response->assertSessionHas('success', 'Convite enviado com sucesso.');

        $this->assertDatabaseHas('tenant_invitations', [
            'tenant_id' => $tenant->id,
            'email' => 'test@example.com',
            'status' => 'pending',
        ]);

        Notification::assertSentTo(
            new \Illuminate\Notifications\AnonymousNotifiable,
            TenantInvitationNotification::class,
            function ($notification, $channels, $notifiable) {
                return $notifiable->routes['mail'] === 'test@example.com';
            }
        );
    }

    public function test_unauthorized_tenant_user_cannot_create_invitation()
    {
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't2', 'is_active' => true]);
        $user = User::factory()->create();
        Membership::create(['user_id' => $user->id, 'tenant_id' => $tenant->id, 'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE]);
        $role = Role::create(['name' => 'Test', 'slug' => 'test-role2', 'tenant_id' => $tenant->id]);

        $this->actingAs($user);
        session(['tenant_id' => $tenant->id]);

        $this->post('/invitations', [
            'email' => 'test@example.com',
            'role_id' => $role->id,
        ])->assertForbidden();
    }

    public function test_guest_cannot_create_invitation()
    {
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't3', 'is_active' => true]);
        $role = Role::create(['name' => 'Test', 'slug' => 'test-role3', 'tenant_id' => $tenant->id]);

        session(['tenant_id' => $tenant->id]);

        $this->post('/invitations', [
            'email' => 'test@example.com',
            'role_id' => $role->id,
        ])->assertRedirect('/login');
    }

    public function test_foreign_tenant_role_cannot_be_invited()
    {
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't4', 'is_active' => true]);
        $admin = $this->createAdmin($tenant);

        $otherTenant = Tenant::create(['name' => 'Test', 'slug' => 't5', 'is_active' => true]);
        $foreignRole = Role::create(['name' => 'Test', 'slug' => 'test-role4', 'tenant_id' => $otherTenant->id]);

        $this->actingAs($admin);
        session(['tenant_id' => $tenant->id]);

        $this->post('/invitations', [
            'email' => 'test@example.com',
            'role_id' => $foreignRole->id,
        ])->assertInvalid(['role_id']);
    }

    public function test_authorized_tenant_admin_cannot_invite_active_member()
    {
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't101', 'is_active' => true]);
        $admin = $this->createAdmin($tenant);
        $role = Role::create(['name' => 'Test', 'slug' => 'test-role101', 'tenant_id' => $tenant->id]);

        $user = User::factory()->create(['email' => 'USER@EXAMPLE.COM']);
        Membership::create(['user_id' => $user->id, 'tenant_id' => $tenant->id, 'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE]);

        $this->actingAs($admin);
        session(['tenant_id' => $tenant->id]);

        $this->post('/invitations', [
            'email' => 'user@example.com', // Different casing
            'role_id' => $role->id,
        ])->assertSessionHasErrors(['email']);
    }

    public function test_pending_duplicate_invitation_is_rejected()
    {
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't100', 'is_active' => true]);
        $admin = $this->createAdmin($tenant);
        $role = Role::create(['name' => 'Test', 'slug' => 'test-role100', 'tenant_id' => $tenant->id]);

        TenantInvitation::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'test@example.com',
            'status' => 'pending',
            'role_id' => $role->id,
        ]);

        $this->actingAs($admin);
        session(['tenant_id' => $tenant->id]);

        $this->post('/invitations', [
            'email' => 'TEST@example.com',
            'role_id' => $role->id,
        ])->assertSessionHasErrors();
    }

    public function test_resend_invalidates_old_token_and_renews_expiration()
    {
        Notification::fake();
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't7', 'is_active' => true]);
        $admin = $this->createAdmin($tenant);

        $invitation = TenantInvitation::factory()->create([
            'tenant_id' => $tenant->id,
            'status' => 'pending',
            'expires_at' => now()->subDay(),
        ]);
        $oldHash = $invitation->token_hash;

        $this->actingAs($admin);
        session(['tenant_id' => $tenant->id]);

        $this->post("/invitations/{$invitation->id}/resend")->assertRedirect();

        $invitation->refresh();

        $this->assertNotEquals($oldHash, $invitation->token_hash);
        $this->assertTrue($invitation->expires_at->isFuture());

        Notification::assertSentTo(
            new \Illuminate\Notifications\AnonymousNotifiable,
            TenantInvitationNotification::class
        );
    }

    public function test_public_guest_can_view_valid_invitation_for_new_user()
    {
        $token = Str::random(32);
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't8', 'is_active' => true]);
        $invitation = TenantInvitation::factory()->create([
            'tenant_id' => $tenant->id,
            'token_hash' => hash('sha256', $token),
            'status' => 'pending',
            'email' => 'new-guest@example.com',
        ]);

        $this->get("/invites/{$token}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Invites/Accept')
                ->where('isValid', true)
                ->where('tenantName', $invitation->tenant->name)
                ->where('isAuthenticated', false)
                ->where('userExists', false)
            );
    }

    public function test_public_guest_can_view_valid_invitation_for_existing_user()
    {
        User::factory()->create(['email' => 'existing-guest@example.com']);
        $token = Str::random(32);
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't8b', 'is_active' => true]);
        $invitation = TenantInvitation::factory()->create([
            'tenant_id' => $tenant->id,
            'token_hash' => hash('sha256', $token),
            'status' => 'pending',
            'email' => 'existing-guest@example.com',
        ]);

        $this->get("/invites/{$token}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Invites/Accept')
                ->where('isValid', true)
                ->where('tenantName', $invitation->tenant->name)
                ->where('isAuthenticated', false)
                ->where('userExists', true)
            );
    }

    public function test_invalid_token_is_rejected_generically()
    {
        $this->get("/invites/invalid_token")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Invites/Accept')
                ->where('isValid', false)
            );
    }

    public function test_expired_invitation_is_rejected()
    {
        $token = Str::random(32);
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't9', 'is_active' => true]);
        TenantInvitation::factory()->create([
            'tenant_id' => $tenant->id,
            'token_hash' => hash('sha256', $token),
            'status' => 'pending',
            'expires_at' => now()->subHour(),
        ]);

        $this->get("/invites/{$token}")
            ->assertInertia(fn ($page) => $page->where('isValid', false));
    }

    public function test_revoked_invitation_is_rejected()
    {
        $token = Str::random(32);
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't10', 'is_active' => true]);
        TenantInvitation::factory()->create([
            'tenant_id' => $tenant->id,
            'token_hash' => hash('sha256', $token),
            'status' => 'revoked',
        ]);

        $this->get("/invites/{$token}")
            ->assertInertia(fn ($page) => $page->where('isValid', false));
    }

    public function test_guest_cannot_accept()
    {
        $token = Str::random(32);
        $this->post("/invites/{$token}")->assertRedirect('/login');
    }

    public function test_authenticated_wrong_email_cannot_accept()
    {
        $user = User::factory()->create(['email' => 'wrong@example.com']);
        $token = Str::random(32);
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't11', 'is_active' => true]);
        TenantInvitation::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'right@example.com',
            'token_hash' => hash('sha256', $token),
            'status' => 'pending',
        ]);

        $this->actingAs($user);
        $this->post("/invites/{$token}")->assertForbidden();
    }

    public function test_existing_user_can_accept_invitation()
    {
        $user = User::factory()->create(['email' => 'user@example.com']);
        $token = Str::random(32);
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't12', 'is_active' => true]);
        $invitation = TenantInvitation::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'USER@example.com', // test normalization
            'token_hash' => hash('sha256', $token),
            'status' => 'pending',
        ]);

        $this->actingAs($user);
        $this->post("/invites/{$token}")->assertRedirect('/dashboard');

        $invitation->refresh();
        $this->assertEquals('accepted', $invitation->status);
        $this->assertNotNull($invitation->accepted_at);

        $this->assertDatabaseHas('memberships', [
            'user_id' => $user->id,
            'tenant_id' => $invitation->tenant_id,
            'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE,
        ]);

        $membership = Membership::where('user_id', $user->id)->where('tenant_id', $invitation->tenant_id)->first();
        $this->assertTrue($membership->roles->contains($invitation->role_id));
    }

    public function test_user_with_active_membership_cannot_accept_invitation()
    {
        $user = User::factory()->create(['email' => 'user@example.com']);
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't13', 'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE]);
        Membership::create(['user_id' => $user->id, 'tenant_id' => $tenant->id, 'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE]);

        $token = Str::random(32);
        $invitation = TenantInvitation::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'user@example.com',
            'token_hash' => hash('sha256', $token),
            'status' => 'pending',
        ]);

        $this->actingAs($user);
        // Will abort with 409
        $this->post("/invites/{$token}")->assertStatus(409);

        $invitation->refresh();
        $this->assertEquals('pending', $invitation->status);
    }

    public function test_user_with_inactive_membership_reactivates_and_accepts()
    {
        $user = User::factory()->create(['email' => 'user@example.com']);
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't14', 'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE]);
        $membership = Membership::create(['user_id' => $user->id, 'tenant_id' => $tenant->id, 'status' => \App\Modules\Tenancy\Models\Membership::STATUS_INACTIVE]);

        $token = Str::random(32);
        $invitation = TenantInvitation::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'user@example.com',
            'token_hash' => hash('sha256', $token),
            'status' => 'pending',
        ]);

        $this->actingAs($user);
        $this->post("/invites/{$token}")->assertRedirect('/dashboard');

        $invitation->refresh();
        $this->assertEquals('accepted', $invitation->status);

        $membership->refresh();
        $this->assertEquals(\App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE, $membership->status);
        $this->assertTrue($membership->roles->contains($invitation->role_id));
    }
    public function test_new_user_starts_registration_via_invitation()
    {
        $token = Str::random(32);
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't15', 'is_active' => true]);
        $invitation = TenantInvitation::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'newuser@example.com',
            'token_hash' => hash('sha256', $token),
            'status' => 'pending',
        ]);

        $response = $this->get("/invites/{$token}");
        $response->assertSessionHas('pending_invitation.email', 'newuser@example.com');
        $response->assertSessionHas('url.intended');

        $registerResponse = $this->get('/register');
        $registerResponse->assertInertia(fn ($page) => $page->where('inviteEmail', 'newuser@example.com'));
    }

    public function test_registration_with_different_email_is_rejected_if_invitation_pending()
    {
        session(['pending_invitation' => ['email' => 'newuser@example.com', 'token' => 'abc']]);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'hacker@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertDatabaseMissing('users', ['email' => 'hacker@example.com']);
    }

    public function test_registration_returns_to_invitation_original_url()
    {
        session([
            'pending_invitation' => ['email' => 'newuser@example.com', 'token' => 'abc'],
            'url.intended' => 'http://localhost/invites/abc'
        ]);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('http://localhost/invites/abc');
        $this->assertDatabaseHas('users', ['email' => 'newuser@example.com']);
    }

    public function test_used_invitation_is_rejected()
    {
        $user = User::factory()->create(['email' => 'user@example.com']);
        $token = Str::random(32);
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't16', 'is_active' => true]);
        TenantInvitation::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'user@example.com',
            'token_hash' => hash('sha256', $token),
            'status' => 'accepted',
        ]);

        $this->actingAs($user);
        $this->post("/invites/{$token}")->assertStatus(400); // Exception status if handled, or 500 depending on handler
    }

    public function test_user_with_rejected_membership_reactivates_and_accepts()
    {
        $user = User::factory()->create(['email' => 'user@example.com']);
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't17', 'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE]);
        $membership = Membership::create(['user_id' => $user->id, 'tenant_id' => $tenant->id, 'status' => \App\Modules\Tenancy\Models\Membership::STATUS_REJECTED]);

        $token = Str::random(32);
        $invitation = TenantInvitation::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'user@example.com',
            'token_hash' => hash('sha256', $token),
            'status' => 'pending',
        ]);

        $this->actingAs($user);
        $this->post("/invites/{$token}")->assertRedirect('/dashboard');

        $membership->refresh();
        $this->assertEquals(\App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE, $membership->status);
    }

    public function test_tenant_admin_cannot_invite_to_organization_unit_outside_scope()
    {
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't18', 'is_active' => true]);
        $role = Role::create(['name' => 'Test', 'slug' => 'test-role18', 'tenant_id' => $tenant->id]);

        $unitA = \App\Modules\Tenancy\Models\OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'A', 'slug' => 'a', 'type' => 'secretaria']);
        $unitB = \App\Modules\Tenancy\Models\OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'B', 'slug' => 'b', 'type' => 'secretaria']);

        // Admin belongs to unitA, does not have global scope
        $admin = User::factory()->create();
        $membership = Membership::create(['user_id' => $admin->id, 'tenant_id' => $tenant->id, 'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE, 'organization_unit_id' => $unitA->id]);
        $permissions = \App\Modules\Tenancy\Models\Permission::whereIn('slug', [
            PermissionSlug::INVITATIONS_VIEW->value,
            PermissionSlug::INVITATIONS_MANAGE->value,
        ])->pluck('id');
        $role->permissions()->sync($permissions);
        $membership->roles()->sync([$role->id]);

        $this->actingAs($admin);
        session(['tenant_id' => $tenant->id]);

        // Attempting to invite to Unit B should fail validation
        $this->post('/invitations', [
            'email' => 'test@example.com',
            'role_id' => $role->id,
            'organization_unit_id' => $unitB->id
        ])->assertSessionHasErrors(['organization_unit_id']);
    }

    public function test_tenant_admin_can_invite_to_descendant_organization_unit()
    {
        Notification::fake();
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't19', 'is_active' => true]);
        $role = Role::create(['name' => 'Test', 'slug' => 'test-role19', 'tenant_id' => $tenant->id]);

        $unitA = \App\Modules\Tenancy\Models\OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'A', 'slug' => 'a', 'type' => 'secretaria']);
        $unitA1 = \App\Modules\Tenancy\Models\OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'A1', 'slug' => 'a1', 'parent_id' => $unitA->id, 'type' => 'departamento']);

        // Admin belongs to unitA
        $admin = User::factory()->create();
        $membership = Membership::create(['user_id' => $admin->id, 'tenant_id' => $tenant->id, 'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE, 'organization_unit_id' => $unitA->id]);
        $permissions = \App\Modules\Tenancy\Models\Permission::whereIn('slug', [
            PermissionSlug::INVITATIONS_VIEW->value,
            PermissionSlug::INVITATIONS_MANAGE->value,
        ])->pluck('id');
        $role->permissions()->sync($permissions);
        $membership->roles()->sync([$role->id]);

        $this->actingAs($admin);
        session(['tenant_id' => $tenant->id]);

        // Attempting to invite to Unit A1 should succeed
        $this->post('/invitations', [
            'email' => 'test@example.com',
            'role_id' => $role->id,
            'organization_unit_id' => $unitA1->id
        ])->assertRedirect();

        $this->assertDatabaseHas('tenant_invitations', [
            'email' => 'test@example.com',
            'organization_unit_id' => $unitA1->id
        ]);
    }

    public function test_forged_organization_unit_id_from_other_tenant_is_rejected()
    {
        $tenant = Tenant::create(['name' => 'Test', 'slug' => 't20', 'is_active' => true]);
        $otherTenant = Tenant::create(['name' => 'Test', 'slug' => 't21', 'is_active' => true]);
        $role = Role::create(['name' => 'Test', 'slug' => 'test-role20', 'tenant_id' => $tenant->id]);
        $foreignUnit = \App\Modules\Tenancy\Models\OrganizationUnit::create(['tenant_id' => $otherTenant->id, 'name' => 'Foreign', 'slug' => 'f', 'type' => 'secretaria']);

        $admin = $this->createAdmin($tenant);

        $this->actingAs($admin);
        session(['tenant_id' => $tenant->id]);

        $this->post('/invitations', [
            'email' => 'test@example.com',
            'role_id' => $role->id,
            'organization_unit_id' => $foreignUnit->id
        ])->assertSessionHasErrors(['organization_unit_id']);
    }

    // Deletion Tests

    public function test_pending_can_be_deleted()
    {
        $tenant = Tenant::create(['name' => 'T', 'slug' => 't-del-1', 'is_active' => true]);
        $admin = $this->createAdmin($tenant);
        $role = Role::create(['name' => 'R', 'slug' => 'r-1', 'tenant_id' => $tenant->id]);
        $invitation = TenantInvitation::create(['tenant_id' => $tenant->id, 'email' => 'a@a.com', 'role_id' => $role->id, 'status' => 'pending', 'token_hash' => 'hash1', 'expires_at' => now()->addDays(1), 'invited_by_user_id' => $admin->id]);

        $this->actingAs($admin)->withSession(['tenant_id' => $tenant->id])
             ->delete("/invitations/{$invitation->id}")
             ->assertRedirect()
             ->assertSessionHas('success', 'Convite excluído com sucesso.');

        $this->assertDatabaseMissing('tenant_invitations', ['id' => $invitation->id]);
    }

    public function test_revoked_can_be_deleted()
    {
        $tenant = Tenant::create(['name' => 'T', 'slug' => 't-del-2', 'is_active' => true]);
        $admin = $this->createAdmin($tenant);
        $role = Role::create(['name' => 'R', 'slug' => 'r-2', 'tenant_id' => $tenant->id]);
        $invitation = TenantInvitation::create(['tenant_id' => $tenant->id, 'email' => 'a@a.com', 'role_id' => $role->id, 'status' => 'revoked', 'token_hash' => 'hash2', 'expires_at' => now()->addDays(1), 'invited_by_user_id' => $admin->id, 'revoked_at' => now()]);

        $this->actingAs($admin)->withSession(['tenant_id' => $tenant->id])
             ->delete("/invitations/{$invitation->id}")
             ->assertRedirect();

        $this->assertDatabaseMissing('tenant_invitations', ['id' => $invitation->id]);
    }

    public function test_expired_can_be_deleted()
    {
        $tenant = Tenant::create(['name' => 'T', 'slug' => 't-del-3', 'is_active' => true]);
        $admin = $this->createAdmin($tenant);
        $role = Role::create(['name' => 'R', 'slug' => 'r-3', 'tenant_id' => $tenant->id]);
        $invitation = TenantInvitation::create(['tenant_id' => $tenant->id, 'email' => 'a@a.com', 'role_id' => $role->id, 'status' => 'expired', 'token_hash' => 'hash3', 'expires_at' => now()->subDays(1), 'invited_by_user_id' => $admin->id]);

        $this->actingAs($admin)->withSession(['tenant_id' => $tenant->id])
             ->delete("/invitations/{$invitation->id}")
             ->assertRedirect();

        $this->assertDatabaseMissing('tenant_invitations', ['id' => $invitation->id]);
    }

    public function test_accepted_cannot_be_deleted()
    {
        $tenant = Tenant::create(['name' => 'T', 'slug' => 't-del-4', 'is_active' => true]);
        $admin = $this->createAdmin($tenant);
        $role = Role::create(['name' => 'R', 'slug' => 'r-4', 'tenant_id' => $tenant->id]);
        $user = User::factory()->create();
        $membership = Membership::create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE]);
        $invitation = TenantInvitation::create(['tenant_id' => $tenant->id, 'email' => $user->email, 'role_id' => $role->id, 'status' => 'accepted', 'token_hash' => 'hash4', 'expires_at' => now()->addDays(1), 'invited_by_user_id' => $admin->id, 'accepted_at' => now()]);

        $this->actingAs($admin)->withSession(['tenant_id' => $tenant->id])
             ->delete("/invitations/{$invitation->id}")
             ->assertStatus(409)
             ->assertSee('já foi aceito e deve ser preservado');

        // Verify preservation
        $this->assertDatabaseHas('tenant_invitations', ['id' => $invitation->id]);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertDatabaseHas('memberships', ['id' => $membership->id]);
    }

    public function test_tenant_isolation_on_deletion()
    {
        $tenantA = Tenant::create(['name' => 'TA', 'slug' => 'ta-del', 'is_active' => true]);
        $tenantB = Tenant::create(['name' => 'TB', 'slug' => 'tb-del', 'is_active' => true]);

        $adminA = $this->createAdmin($tenantA);
        $roleB = Role::create(['name' => 'RB', 'slug' => 'rb', 'tenant_id' => $tenantB->id]);
        $invitationB = TenantInvitation::create(['tenant_id' => $tenantB->id, 'email' => 'b@b.com', 'role_id' => $roleB->id, 'status' => 'pending', 'token_hash' => 'hash-b', 'expires_at' => now()->addDays(1), 'invited_by_user_id' => User::factory()->create()->id]);

        $this->actingAs($adminA)->withSession(['tenant_id' => $tenantB->id])
             ->delete("/invitations/{$invitationB->id}")
             ->assertForbidden();

        $this->assertDatabaseHas('tenant_invitations', ['id' => $invitationB->id]);
    }

    public function test_user_without_permission_receives_403()
    {
        $tenant = Tenant::create(['name' => 'T', 'slug' => 't-del-perm', 'is_active' => true]);
        $user = User::factory()->create();
        Membership::create(['user_id' => $user->id, 'tenant_id' => $tenant->id, 'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE]);
        // No roles, no permissions

        $role = Role::create(['name' => 'R', 'slug' => 'r-p', 'tenant_id' => $tenant->id]);
        $invitation = TenantInvitation::create(['tenant_id' => $tenant->id, 'email' => 'a@a.com', 'role_id' => $role->id, 'status' => 'pending', 'token_hash' => 'hash-p', 'expires_at' => now()->addDays(1), 'invited_by_user_id' => $user->id]);

        $this->actingAs($user)->withSession(['tenant_id' => $tenant->id])
             ->delete("/invitations/{$invitation->id}")
             ->assertForbidden();
    }

    public function test_organization_scope_is_respected_on_deletion()
    {
        $tenant = Tenant::create(['name' => 'T', 'slug' => 't-del-scope', 'is_active' => true]);
        $unitA = \App\Modules\Tenancy\Models\OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'A', 'slug' => 'a', 'type' => 'departamento']);
        $unitB = \App\Modules\Tenancy\Models\OrganizationUnit::create(['tenant_id' => $tenant->id, 'name' => 'B', 'slug' => 'b', 'type' => 'departamento']);

        // Local Admin A
        $adminA = User::factory()->create();
        $memA = Membership::create(['user_id' => $adminA->id, 'tenant_id' => $tenant->id, 'status' => \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE, 'organization_unit_id' => $unitA->id]);
        $roleLocal = Role::create(['tenant_id' => $tenant->id, 'name' => 'Local Admin', 'slug' => 'local-admin']);
        $roleLocal->permissions()->attach(\App\Modules\Tenancy\Models\Permission::where('slug', PermissionSlug::INVITATIONS_MANAGE->value)->first()->id);
        $memA->roles()->attach($roleLocal->id);

        $role = Role::create(['name' => 'R', 'slug' => 'r-scope', 'tenant_id' => $tenant->id]);

        // Invitation for Unit B
        $invitationB = TenantInvitation::create(['tenant_id' => $tenant->id, 'email' => 'b@b.com', 'role_id' => $role->id, 'status' => 'pending', 'organization_unit_id' => $unitB->id, 'token_hash' => 'hash-sc-b', 'expires_at' => now()->addDays(1), 'invited_by_user_id' => $adminA->id]);

        // Admin A tries to delete invitation B
        $this->actingAs($adminA)->withSession(['tenant_id' => $tenant->id])
             ->delete("/invitations/{$invitationB->id}")
             ->assertForbidden();

        // Admin A deletes invitation A
        $invitationA = TenantInvitation::create(['tenant_id' => $tenant->id, 'email' => 'a@a.com', 'role_id' => $role->id, 'status' => 'pending', 'organization_unit_id' => $unitA->id, 'token_hash' => 'hash-sc-a', 'expires_at' => now()->addDays(1), 'invited_by_user_id' => $adminA->id]);
        $this->actingAs($adminA)->withSession(['tenant_id' => $tenant->id])
             ->delete("/invitations/{$invitationA->id}")
             ->assertRedirect();

        $this->assertDatabaseHas('tenant_invitations', ['id' => $invitationB->id]);
        $this->assertDatabaseMissing('tenant_invitations', ['id' => $invitationA->id]);
    }

    // Notification Tests

    public function test_notification_with_existing_invitation_sends_normally()
    {
        $tenant = Tenant::create(['name' => 'T', 'slug' => 't-notif-1', 'is_active' => true]);
        $inviter = User::factory()->create();
        $role = Role::create(['name' => 'R', 'slug' => 'r-n1', 'tenant_id' => $tenant->id]);
        $token = 'token123';
        $invitation = TenantInvitation::create(['tenant_id' => $tenant->id, 'email' => 'n1@example.com', 'role_id' => $role->id, 'status' => 'pending', 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(1), 'invited_by_user_id' => $inviter->id]);

        $notification = new TenantInvitationNotification($invitation->id, $token);

        $notifiable = new \Illuminate\Notifications\AnonymousNotifiable();
        $notifiable->route('mail', 'n1@example.com');

        $this->assertTrue($notification->shouldSend($notifiable, 'mail'));

        $mail = $notification->toMail($notifiable);
        $this->assertNotNull($mail);
    }

    public function test_queued_notification_does_not_fail_if_invitation_is_deleted()
    {
        $tenant = Tenant::create(['name' => 'T', 'slug' => 't-notif-2', 'is_active' => true]);
        $inviter = User::factory()->create();
        $role = Role::create(['name' => 'R', 'slug' => 'r-n2', 'tenant_id' => $tenant->id]);
        $token = 'token123';
        $invitation = TenantInvitation::create(['tenant_id' => $tenant->id, 'email' => 'n2@example.com', 'role_id' => $role->id, 'status' => 'pending', 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(1), 'invited_by_user_id' => $inviter->id]);

        $notification = new TenantInvitationNotification($invitation->id, $token);
        $notifiable = new \Illuminate\Notifications\AnonymousNotifiable();

        // Excluir convite antes de processar
        $invitation->delete();

        $this->assertFalse($notification->shouldSend($notifiable, 'mail'));
    }

    public function test_queued_notification_does_not_send_if_revoked()
    {
        $tenant = Tenant::create(['name' => 'T', 'slug' => 't-notif-3', 'is_active' => true]);
        $inviter = User::factory()->create();
        $role = Role::create(['name' => 'R', 'slug' => 'r-n3', 'tenant_id' => $tenant->id]);
        $token = 'token123';
        $invitation = TenantInvitation::create(['tenant_id' => $tenant->id, 'email' => 'n3@example.com', 'role_id' => $role->id, 'status' => 'pending', 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(1), 'invited_by_user_id' => $inviter->id]);

        $notification = new TenantInvitationNotification($invitation->id, $token);
        $notifiable = new \Illuminate\Notifications\AnonymousNotifiable();

        // Revogar convite antes de processar
        $invitation->update(['status' => 'revoked']);

        $this->assertFalse($notification->shouldSend($notifiable, 'mail'));
    }

    public function test_queued_notification_does_not_send_with_old_token()
    {
        $tenant = Tenant::create(['name' => 'T', 'slug' => 't-notif-4', 'is_active' => true]);
        $inviter = User::factory()->create();
        $role = Role::create(['name' => 'R', 'slug' => 'r-n4', 'tenant_id' => $tenant->id]);
        $invitation = TenantInvitation::create(['tenant_id' => $tenant->id, 'email' => 'n4@example.com', 'role_id' => $role->id, 'status' => 'pending', 'token_hash' => hash('sha256', 'new_token'), 'expires_at' => now()->addDays(1), 'invited_by_user_id' => $inviter->id]);

        $notification = new TenantInvitationNotification($invitation->id, 'old_token');
        $notifiable = new \Illuminate\Notifications\AnonymousNotifiable();

        $this->assertFalse($notification->shouldSend($notifiable, 'mail'));
    }

    public function test_queued_notification_does_not_send_if_expired()
    {
        $tenant = Tenant::create(['name' => 'T', 'slug' => 't-notif-5', 'is_active' => true]);
        $inviter = User::factory()->create();
        $role = Role::create(['name' => 'R', 'slug' => 'r-n5', 'tenant_id' => $tenant->id]);
        $token = 'token123';
        $invitation = TenantInvitation::create(['tenant_id' => $tenant->id, 'email' => 'n5@example.com', 'role_id' => $role->id, 'status' => 'pending', 'token_hash' => hash('sha256', $token), 'expires_at' => now()->subDays(1), 'invited_by_user_id' => $inviter->id]);

        $notification = new TenantInvitationNotification($invitation->id, $token);
        $notifiable = new \Illuminate\Notifications\AnonymousNotifiable();

        $this->assertFalse($notification->shouldSend($notifiable, 'mail'));
    }
}
