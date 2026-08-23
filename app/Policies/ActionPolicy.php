<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Operations\Models\Action;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tenancy\Enums\PermissionSlug;
use App\Modules\Tenancy\Services\OrganizationScope;
use Illuminate\Auth\Access\Response;

class ActionPolicy
{
    protected OrganizationScope $scope;

    public function __construct(OrganizationScope $scope)
    {
        $this->scope = $scope;
    }

    public function viewAny(User $user): bool
    {
        $membership = app(TenantContext::class)->getMembership();
        if (!$membership) {
            return false;
        }
        return $membership->hasPermission(PermissionSlug::ACTIONS_VIEW->value);
    }

    public function view(User $user, Action $action): \Illuminate\Auth\Access\Response|bool
    {
        $membership = app(TenantContext::class)->getMembership();
        if (!$membership || !$membership->hasPermission(PermissionSlug::ACTIONS_VIEW->value)) {
            return false;
        }

        if ($membership->tenant_id !== $action->tenant_id) {
            return Response::deny('Fora do tenant.');
        }

        if ($this->scope->hasGlobalScope($membership)) {
            return Response::allow();
        }

        if ($action->user_id === $user->id) {
            return Response::allow();
        }

        if ($action->participants()->where('users.id', $user->id)->exists()) {
            return Response::allow();
        }

        if ($this->scope->canManage($membership, $action->organizationUnit)) {
            return Response::allow();
        }

        return Response::deny('Você não tem permissão para visualizar esta ação.');
    }

    public function create(User $user): bool
    {
        $membership = app(TenantContext::class)->getMembership();
        if (!$membership) {
            return false;
        }
        return $membership->hasPermission(PermissionSlug::ACTIONS_CREATE->value);
    }

    public function update(User $user, Action $action): \Illuminate\Auth\Access\Response|bool
    {
        $membership = app(TenantContext::class)->getMembership();
        if (!$membership || !$membership->hasPermission(PermissionSlug::ACTIONS_UPDATE->value)) {
            return false;
        }

        if ($membership->tenant_id !== $action->tenant_id) {
            return Response::deny('Fora do tenant.');
        }

        // Operação apenas no escopo ou se for responsável direto
        if ($this->scope->canManage($membership, $action->organizationUnit)) {
            return Response::allow();
        }

        if ($action->user_id === $user->id) {
            return Response::allow();
        }

        return Response::deny('Você não tem autoridade operacional sobre esta ação.');
    }

    public function delete(User $user, Action $action): \Illuminate\Auth\Access\Response|bool
    {
        $membership = app(TenantContext::class)->getMembership();
        if (!$membership || !$membership->hasPermission(PermissionSlug::ACTIONS_DELETE->value)) {
            return false;
        }

        if ($membership->tenant_id !== $action->tenant_id) {
            return Response::deny('Fora do tenant.');
        }

        if ($this->scope->canManage($membership, $action->organizationUnit)) {
            return Response::allow();
        }

        return Response::deny('Você não tem autoridade operacional para excluir esta ação.');
    }
}
