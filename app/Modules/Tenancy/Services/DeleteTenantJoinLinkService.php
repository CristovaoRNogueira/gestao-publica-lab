<?php

namespace App\Modules\Tenancy\Services;

use App\Modules\Tenancy\Models\TenantJoinLink;

class DeleteTenantJoinLinkService
{
    public function execute(TenantJoinLink $link): void
    {
        if ($link->status === TenantJoinLink::STATUS_ACTIVE && $link->expires_at->isFuture()) {
            throw new \DomainException('Não é possível excluir um link ativo e dentro da validade. Revogue-o primeiro.');
        }

        $link->delete();
    }
}
