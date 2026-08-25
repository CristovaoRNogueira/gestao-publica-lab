<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tenancy\Enums\PermissionSlug;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\TenantJoinLink;

class TenantJoinLinkPolicy
{
    public function __construct(
        private readonly TenantContext $context,
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $this->context->getMembership()?->hasPermission(PermissionSlug::MEMBERSHIPS_MANAGE->value) ?? false;
    }

    public function create(User $user, Role $role, ?OrganizationUnit $unit): bool
    {
        $actor = $this->context->getMembership();
        if (!$actor || !$actor->hasPermission(PermissionSlug::MEMBERSHIPS_MANAGE->value)) {
            return false;
        }

        $tenant = $this->context->getTenant();
        if (!$tenant || $role->tenant_id !== $tenant->id) {
            return false;
        }

        if ($unit && $unit->tenant_id !== $tenant->id) {
            return false;
        }

        $scopeService = app(\App\Modules\Tenancy\Services\OrganizationScope::class);
        if ($unit && !$scopeService->canManage($actor, $unit)) {
            return false;
        }

        if (!$unit && $actor->organization_unit_id !== null) {
            // Local admin cannot create global link
            return false;
        }

        // Check role authority
        $actorPermissions = $actor->roles->flatMap->permissions->pluck('slug')->unique();
        $targetPermissions = $role->permissions->pluck('slug')->unique();

        return $targetPermissions->diff($actorPermissions)->isEmpty();
    }

    public function revoke(User $user, TenantJoinLink $link): bool
    {
        return $this->canManageLink($user, $link);
    }

    public function delete(User $user, TenantJoinLink $link): bool
    {
        return $this->canManageLink($user, $link);
    }

    private function canManageLink(User $user, TenantJoinLink $link): bool
    {
        $actor = $this->context->getMembership();
        if (!$actor || !$actor->hasPermission(PermissionSlug::MEMBERSHIPS_MANAGE->value)) {
            return false;
        }

        $tenant = $this->context->getTenant();
        if (!$tenant || $link->tenant_id !== $tenant->id) {
            return false;
        }

        $scopeService = app(\App\Modules\Tenancy\Services\OrganizationScope::class);
        if ($link->organizationUnit && !$scopeService->canManage($actor, $link->organizationUnit)) {
            return false;
        }

        if (!$link->organizationUnit && $actor->organization_unit_id !== null) {
            return false;
        }

        // Check role authority
        $actorPermissions = $actor->roles->flatMap->permissions->pluck('slug')->unique();
        $targetPermissions = $link->role->permissions->pluck('slug')->unique();

        return $targetPermissions->diff($actorPermissions)->isEmpty();
    }
}
