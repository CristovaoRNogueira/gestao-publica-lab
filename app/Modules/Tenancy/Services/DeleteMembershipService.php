<?php

namespace App\Modules\Tenancy\Services;

use App\Modules\Tenancy\Exceptions\CannotRemoveLastAdminException;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Enums\PermissionSlug;
use App\Modules\Operations\Models\Action;
use App\Modules\Operations\Models\ActionHistory;
use App\Modules\Operations\Models\ActionAttachment;
use App\Modules\Operations\Models\Process;
use App\Modules\Operations\Models\ProcessHistory;
use App\Modules\Operations\Models\ProcessDocument;
use Illuminate\Support\Facades\DB;
use DomainException;

class DeleteMembershipService
{
    /**
     * Delete a membership if it has no operational dependencies.
     *
     * @param Membership $targetMembership
     * @return void
     * @throws DomainException|CannotRemoveLastAdminException
     */
    public function execute(Membership $targetMembership): void
    {
        DB::transaction(function () use ($targetMembership) {
            $targetMembership = Membership::lockForUpdate()->findOrFail($targetMembership->id);

            // 1. Verify Status
            if ($targetMembership->status === Membership::STATUS_ACTIVE) {
                throw new DomainException('Não é possível excluir um membro ativo. Inative-o primeiro.');
            }

            // 2. Check if removing last admin
            $this->checkEffectiveCapacity($targetMembership);

            // 3. Check operational dependencies
            $this->checkOperationalDependencies($targetMembership);

            // 4. Delete
            $targetMembership->delete();
        });
    }

    private function checkEffectiveCapacity(Membership $targetMembership): void
    {
        $targetMembership->loadMissing('roles.permissions');
        $isAdmin = $targetMembership->hasPermission(PermissionSlug::MEMBERSHIPS_ROLES_MANAGE->value);

        if ($isAdmin) {
            $activeAdminCount = Membership::where('tenant_id', $targetMembership->tenant_id)
                ->where('status', Membership::STATUS_ACTIVE)
                ->where('id', '!=', $targetMembership->id)
                ->whereHas('roles.permissions', function ($query) {
                    $query->where('slug', PermissionSlug::MEMBERSHIPS_ROLES_MANAGE->value);
                })->count();

            if ($activeAdminCount === 0) {
                throw new CannotRemoveLastAdminException('Não é possível excluir a última capacidade administrativa da organização.');
            }
        }
    }

    private function checkOperationalDependencies(Membership $membership): void
    {
        $userId = $membership->user_id;
        $tenantId = $membership->tenant_id;

        $hasActions = Action::where('tenant_id', $tenantId)->where('user_id', $userId)->exists();
        if ($hasActions) {
            $this->throwDependencyException();
        }

        $hasActionHistories = ActionHistory::where('tenant_id', $tenantId)->where('user_id', $userId)->exists();
        if ($hasActionHistories) {
            $this->throwDependencyException();
        }

        $hasActionAttachments = ActionAttachment::where('tenant_id', $tenantId)->where('user_id', $userId)->exists();
        if ($hasActionAttachments) {
            $this->throwDependencyException();
        }

        $hasProcesses = Process::where('tenant_id', $tenantId)->where('current_user_id', $userId)->exists();
        if ($hasProcesses) {
            $this->throwDependencyException();
        }

        $hasProcessHistories = ProcessHistory::where('tenant_id', $tenantId)->where('user_id', $userId)->exists();
        if ($hasProcessHistories) {
            $this->throwDependencyException();
        }

        $hasProcessDocuments = ProcessDocument::where('tenant_id', $tenantId)->where('user_id', $userId)->exists();
        if ($hasProcessDocuments) {
            $this->throwDependencyException();
        }

        // Action participants does not have tenant_id directly, we check through action
        $hasActionParticipants = DB::table('action_participants')
            ->join('actions', 'actions.id', '=', 'action_participants.action_id')
            ->where('actions.tenant_id', $tenantId)
            ->where('action_participants.user_id', $userId)
            ->exists();

        if ($hasActionParticipants) {
            $this->throwDependencyException();
        }
    }

    private function throwDependencyException(): void
    {
        throw new DomainException('Não é possível excluir. O membro possui histórico operacional (processos/ações) nesta organização. Você deve mantê-lo inativo.');
    }
}
