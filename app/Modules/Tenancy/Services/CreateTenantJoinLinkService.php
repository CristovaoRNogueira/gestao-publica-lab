<?php

namespace App\Modules\Tenancy\Services;

use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\TenantJoinLink;
use Illuminate\Support\Str;
use Carbon\Carbon;

class CreateTenantJoinLinkService
{
    public function __construct(
        private readonly TenantContext $context,
    ) {
    }

    public function execute(Role $role, ?OrganizationUnit $unit, Carbon $expiresAt): array
    {
        $tenant = $this->context->getTenant();
        $user = auth()->user();

        if (!$tenant || !$user) {
            throw new \DomainException('Contexto de tenant ou usuário ausente.');
        }

        if ($expiresAt->isPast()) {
            throw new \InvalidArgumentException('A data de expiração deve estar no futuro.');
        }

        $token = Str::random(32);
        $tokenHash = hash('sha256', $token);

        $link = TenantJoinLink::create([
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'organization_unit_id' => $unit?->id,
            'token_hash' => $tokenHash,
            'created_by_user_id' => $user->id,
            'status' => TenantJoinLink::STATUS_ACTIVE,
            'expires_at' => $expiresAt,
        ]);

        return [
            'link' => $link,
            'token' => $token, // only returned once
        ];
    }
}
