<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Operations\Models\Process;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tenancy\Enums\PermissionSlug;
use App\Modules\Tenancy\Services\OrganizationScope;
use Illuminate\Auth\Access\Response;

class ProcessPolicy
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
        return $membership->hasPermission(PermissionSlug::PROCESSES_VIEW->value);
    }

    public function view(User $user, Process $process): \Illuminate\Auth\Access\Response|bool
    {
        $membership = app(TenantContext::class)->getMembership();
        if (!$membership || !$membership->hasPermission(PermissionSlug::PROCESSES_VIEW->value)) {
            return false;
        }

        if ($membership->tenant_id !== $process->tenant_id) {
            return Response::deny('Fora do tenant.');
        }

        if ($this->scope->hasGlobalScope($membership)) {
            return Response::allow();
        }

        if ($process->current_user_id === $user->id) {
            return Response::allow();
        }

        if ($this->scope->canManage($membership, $process->currentUnit)) {
            return Response::allow();
        }

        // Pode ver o processo se fez parte do histórico? Sim, se passou pela unidade dele, mas isso é mais complexo.
        // O MVP permite visibilidade para quem tramitou (origem ou destino).
        $wasInvolved = $process->histories()
            ->where(function ($query) use ($membership) {
                $query->where('origin_unit_id', $membership->organization_unit_id)
                      ->orWhere('destination_unit_id', $membership->organization_unit_id)
                      ->orWhere('user_id', $membership->user_id);
            })->exists();

        if ($wasInvolved) {
            return Response::allow();
        }

        return Response::deny('Você não tem permissão para visualizar este processo.');
    }

    public function create(User $user): bool
    {
        $membership = app(TenantContext::class)->getMembership();
        if (!$membership) {
            return false;
        }
        return $membership->hasPermission(PermissionSlug::PROCESSES_CREATE->value);
    }

    public function update(User $user, Process $process): \Illuminate\Auth\Access\Response|bool
    {
        $membership = app(TenantContext::class)->getMembership();
        if (!$membership || !$membership->hasPermission(PermissionSlug::PROCESSES_UPDATE->value)) {
            return false;
        }

        if ($membership->tenant_id !== $process->tenant_id) {
            return Response::deny('Fora do tenant.');
        }

        if ($this->scope->canManage($membership, $process->currentUnit)) {
            return Response::allow();
        }

        if ($process->current_user_id === $user->id) {
            return Response::allow();
        }

        return Response::deny('Você não tem autoridade operacional sobre este processo.');
    }

    public function tramitar(User $user, Process $process): \Illuminate\Auth\Access\Response|bool
    {
        $membership = app(TenantContext::class)->getMembership();
        if (!$membership || !$membership->hasPermission(PermissionSlug::PROCESSES_TRAMITAR->value)) {
            return false;
        }

        if ($membership->tenant_id !== $process->tenant_id) {
            return Response::deny('Fora do tenant.');
        }

        // Para tramitar, deve estar na unidade atual, ou ter scope global.
        if ($this->scope->canManage($membership, $process->currentUnit)) {
            return Response::allow();
        }

        if ($process->current_user_id === $user->id) {
            return Response::allow();
        }

        return Response::deny('Você não pode tramitar um processo que não está sob sua responsabilidade.');
    }

    public function delete(User $user, Process $process): \Illuminate\Auth\Access\Response|bool
    {
        $membership = app(TenantContext::class)->getMembership();
        if (!$membership || !$membership->hasPermission(PermissionSlug::PROCESSES_DELETE->value)) {
            return false;
        }

        if ($membership->tenant_id !== $process->tenant_id) {
            return Response::deny('Fora do tenant.');
        }

        if ($this->scope->canManage($membership, $process->currentUnit)) {
            return Response::allow();
        }

        return Response::deny('Você não tem autoridade operacional para excluir este processo.');
    }
}
