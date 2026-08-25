<?php

namespace App\Modules\Tenancy\Services;

use App\Modules\Tenancy\Models\TenantInvitation;
use Illuminate\Support\Facades\DB;
use DomainException;

class DeleteTenantInvitationService
{
    public function execute(TenantInvitation $invitation): void
    {
        DB::transaction(function () use ($invitation) {
            $invitation = TenantInvitation::lockForUpdate()->findOrFail($invitation->id);

            if ($invitation->status === 'accepted') {
                throw new DomainException('Não é possível excluir este convite. Ele já foi aceito e deve ser preservado como histórico de admissão.');
            }

            $invitation->delete();
        });
    }
}
