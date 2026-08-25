<?php

namespace Tests\Feature\Tenancy;

use App\Models\User;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\Permission;
use App\Modules\Operations\Models\Action;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantMembershipDeletionTest extends TestCase
{
    use RefreshDatabase;

    private User $globalAdminUser;
    private Tenant $tenant;
    private Role $adminRole;
    private Role $basicRole;
    private Role $localAdminRole;
    private Membership $adminMembership;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Deletion Test', 'slug' => 'del-test', 'is_active' => true]);

        $this->adminRole = Role::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Admin Role',
            'slug' => 'admin-role',
        ]);
        $perm1 = Permission::firstOrCreate(['name' => 'memberships.manage', 'slug' => 'memberships.manage']);
        $perm2 = Permission::firstOrCreate(['name' => 'memberships.roles.manage', 'slug' => 'memberships.roles.manage']);
        $perm3 = Permission::firstOrCreate(['name' => 'organization.scope.global', 'slug' => 'organization.scope.global']);
        $this->adminRole->permissions()->attach([$perm1->id, $perm2->id, $perm3->id]);

        $this->basicRole = Role::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Basic Role',
            'slug' => 'basic-role',
        ]);

        $this->localAdminRole = Role::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Local Admin',
            'slug' => 'local-admin',
        ]);
        $this->localAdminRole->permissions()->attach([$perm1->id, $perm2->id]);

        $this->globalAdminUser = User::factory()->create();
        $this->adminMembership = Membership::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->globalAdminUser->id,
            'status' => Membership::STATUS_ACTIVE,
            'organization_unit_id' => null, // Global access
        ]);
        $this->adminMembership->roles()->attach($this->adminRole->id);
    }

    private function createTargetMembership(string $status = Membership::STATUS_INACTIVE, ?int $unitId = null): Membership
    {
        $user = User::factory()->create();
        $membership = Membership::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $user->id,
            'status' => $status,
            'organization_unit_id' => $unitId,
        ]);
        $membership->roles()->attach($this->basicRole->id);

        return $membership;
    }

    public function test_active_cannot_be_deleted()
    {
        $target = $this->createTargetMembership(Membership::STATUS_ACTIVE);

        $response = $this->actingAs($this->globalAdminUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->delete("/memberships/{$target->id}");

        $response->assertStatus(409)
            ->assertSee('Não é possível excluir um membro ativo. Inative-o primeiro.');

        $this->assertDatabaseHas('memberships', ['id' => $target->id]);
    }

    public function test_inactive_without_history_can_be_deleted()
    {
        $target = $this->createTargetMembership(Membership::STATUS_INACTIVE);

        $response = $this->actingAs($this->globalAdminUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->delete("/memberships/{$target->id}");

        $response->assertRedirect();
        $response->assertSessionHas('flash.success', 'Membro excluído com sucesso.');

        $this->assertDatabaseMissing('memberships', ['id' => $target->id]);
        $this->assertDatabaseHas('users', ['id' => $target->user_id]); // User is kept
    }

    public function test_inactive_with_history_cannot_be_deleted()
    {
        $target = $this->createTargetMembership(Membership::STATUS_INACTIVE);

        $unit = OrganizationUnit::create(['tenant_id' => $this->tenant->id, 'name' => 'Unit', 'type' => 'departamento', 'slug' => 'u2']);
        Action::create([
            'tenant_id' => $this->tenant->id,
            'organization_unit_id' => $unit->id,
            'user_id' => $target->user_id,
            'title' => 'Test Action',
            'status' => 'pending',
            'type' => 'processo_interno',
            'start_at' => now(),
            'end_at' => now(),
        ]);

        $response = $this->actingAs($this->globalAdminUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->delete("/memberships/{$target->id}");

        $response->assertStatus(409)
            ->assertSee('Não é possível excluir. O membro possui histórico operacional');

        $this->assertDatabaseHas('memberships', ['id' => $target->id]);
    }

    public function test_pending_can_be_deleted()
    {
        $target = $this->createTargetMembership(Membership::STATUS_PENDING);

        $response = $this->actingAs($this->globalAdminUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->delete("/memberships/{$target->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('memberships', ['id' => $target->id]);
    }

    public function test_rejected_can_be_deleted()
    {
        $target = $this->createTargetMembership(Membership::STATUS_REJECTED);

        $response = $this->actingAs($this->globalAdminUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->delete("/memberships/{$target->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('memberships', ['id' => $target->id]);
    }

    public function test_deleting_membership_does_not_delete_user()
    {
        $target = $this->createTargetMembership(Membership::STATUS_INACTIVE);
        $userId = $target->user_id;

        $response = $this->actingAs($this->globalAdminUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->delete("/memberships/{$target->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('memberships', ['id' => $target->id]);
        $this->assertDatabaseHas('users', ['id' => $userId]); // Rule 6
    }

    public function test_deleting_membership_does_not_affect_other_tenant_memberships()
    {
        $target = $this->createTargetMembership(Membership::STATUS_INACTIVE);
        $userId = $target->user_id;

        // Create membership in another tenant
        $otherTenant = Tenant::create(['name' => 'Other Tenant', 'slug' => 'other-test', 'is_active' => true]);
        $otherMembership = Membership::create([
            'tenant_id' => $otherTenant->id,
            'user_id' => $userId,
            'status' => Membership::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($this->globalAdminUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->delete("/memberships/{$target->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('memberships', ['id' => $target->id]);

        // Other membership remains
        $this->assertDatabaseHas('memberships', ['id' => $otherMembership->id]);
    }

    public function test_self_deletion_is_blocked()
    {
        $response = $this->actingAs($this->globalAdminUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->delete("/memberships/{$this->adminMembership->id}");

        $response->assertForbidden();
    }

    public function test_superior_admin_cannot_be_deleted_by_subordinate()
    {
        // Superior (has global access)
        $superior = $this->createTargetMembership(Membership::STATUS_INACTIVE, null);
        $superior->roles()->attach($this->adminRole->id);

        // Subordinate (local admin)
        $unit = OrganizationUnit::create(['tenant_id' => $this->tenant->id, 'name' => 'Unit', 'type' => 'departamento', 'slug' => 'u']);
        $subordinateUser = User::factory()->create();
        $subordinate = Membership::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $subordinateUser->id,
            'status' => Membership::STATUS_ACTIVE,
            'organization_unit_id' => $unit->id,
        ]);
        $subordinate->roles()->attach($this->localAdminRole->id);

        $response = $this->actingAs($subordinateUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->delete("/memberships/{$superior->id}");

        $response->assertForbidden();
    }

    public function test_last_admin_cannot_be_deleted()
    {
        // There is only one active admin right now (globalAdminUser).
        // Let's create a second admin, then delete the first one. Wait, we are deleting the newly created inactive admin? No, we must delete an ACTIVE admin to trigger the error, but wait, active cannot be deleted anyway.
        // So let's create a new INACTIVE admin, and try to delete it. Does it trigger "last admin"? No, because they are inactive.
        // What if they are the last admin, but they are active? The "active" rule will block it first!
        // To test "last admin" block on delete, the system requires active admin count > 0 after. So if we are deleting an inactive admin, active count remains 1, it's allowed.
        // If we bypass the active rule, or if we have an active admin and try to delete... wait, `execute` blocks active members first.
        // So we can never delete an active member anyway!
        // Thus, "last admin" rule inside `DeleteMembershipService` is mostly a safeguard for edge cases or if someone forces it.
        // Let's mock the status check or just verify the code covers it.
        // Actually, if we have a single admin, they are active, they can't delete themselves anyway.
        // Let's create a scenario where we have 2 active admins. One deactivates the other (active->inactive). Then deletes.
        // This is allowed because there's still 1 active admin.
        // If there's 1 active admin and 1 inactive admin, and the active admin tries to delete the inactive admin, it's allowed.
        // We will just verify that the Exception is thrown if `activeAdminCount === 0`.
        // We can do this by forcing a DB update to make the current admin inactive, and another active admin tries to delete them?
        // Wait, if there are NO active admins, and we delete an inactive admin?
        // Let's set ALL admins to inactive in DB.

        $this->adminMembership->update(['status' => Membership::STATUS_INACTIVE]);

        // Now try to delete adminMembership using a new active user who has manage roles (wait, if we have a new active admin, then active count is 1!).
        // If we don't have active admins, we can't even hit the endpoint because auth will fail or policy will fail?
        // Actually, we'll just test it using a direct call to the service.

        $target = $this->createTargetMembership(Membership::STATUS_INACTIVE);
        $target->roles()->attach($this->adminRole->id);

        // Bypass endpoint, directly call service
        $service = app(\App\Modules\Tenancy\Services\DeleteMembershipService::class);

        $this->expectException(\App\Modules\Tenancy\Exceptions\CannotRemoveLastAdminException::class);
        $service->execute($target);
    }

    public function test_organization_scope_is_respected()
    {
        $unitA = OrganizationUnit::create(['tenant_id' => $this->tenant->id, 'name' => 'A', 'type' => 'departamento', 'slug' => 'a']);
        $unitB = OrganizationUnit::create(['tenant_id' => $this->tenant->id, 'name' => 'B', 'type' => 'departamento', 'slug' => 'b']);

        $localAdminUser = User::factory()->create();
        $localAdmin = Membership::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $localAdminUser->id,
            'status' => Membership::STATUS_ACTIVE,
            'organization_unit_id' => $unitA->id,
        ]);
        $localAdmin->roles()->attach($this->localAdminRole->id);

        $targetInB = $this->createTargetMembership(Membership::STATUS_INACTIVE, $unitB->id);

        // Local admin A cannot delete member in B
        $response = $this->actingAs($localAdminUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->delete("/memberships/{$targetInB->id}");

        $response->assertForbidden();

        // Local admin A CAN delete member in A
        $targetInA = $this->createTargetMembership(Membership::STATUS_INACTIVE, $unitA->id);
        $response2 = $this->actingAs($localAdminUser)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->delete("/memberships/{$targetInA->id}");

        $response2->assertRedirect();
    }

    public function test_tenant_isolation_and_outside_user()
    {
        $otherTenant = Tenant::create(['name' => 'Other Tenant 2', 'slug' => 'other-test-2', 'is_active' => true]);
        $target = $this->createTargetMembership(Membership::STATUS_INACTIVE);

        // 12 & 13. Outside user trying to delete
        $outsideUser = User::factory()->create();
        Membership::create([
            'tenant_id' => $otherTenant->id,
            'user_id' => $outsideUser->id,
            'status' => Membership::STATUS_ACTIVE,
        ])->roles()->attach($this->adminRole->id);

        // Attempt to delete target in tenant A while logged into tenant B
        $response = $this->actingAs($outsideUser)
            ->withSession(['tenant_id' => $otherTenant->id])
            ->delete("/memberships/{$target->id}");

        $response->assertForbidden(); // Route model binding uses tenant context or policy fails
    }
}
