<?php

namespace App\Modules\Tenancy\Services;

use App\Modules\Tenancy\Models\TenantJoinLink;

class RevokeTenantJoinLinkService
{
    public function execute(TenantJoinLink $link): TenantJoinLink
    {
        if ($link->status !== TenantJoinLink::STATUS_ACTIVE) {
            throw new \DomainException('Apenas links ativos podem ser revogados.');
        }

        $link->update(['status' => TenantJoinLink::STATUS_REVOKED]);

        return $link;
    }
}
