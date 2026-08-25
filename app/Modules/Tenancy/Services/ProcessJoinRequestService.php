<?php

namespace App\Modules\Tenancy\Services;

use App\Models\User;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\TenantJoinLink;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class ProcessJoinRequestService
{
    public function execute(string $token, ?User $currentUser, array $userData = []): Membership
    {
        $tokenHash = hash('sha256', $token);

        $link = TenantJoinLink::where('token_hash', $tokenHash)->first();

        if (!$link) {
            throw new \DomainException('Link inválido ou inexistente.');
        }

        if (!$link->isActive()) {
            throw new \DomainException('Este link de convite não é mais válido ou expirou.');
        }

        return DB::transaction(function () use ($link, $currentUser, $userData) {
            $user = $currentUser;

            if (!$user) {
                // Not authenticated. Check if email exists.
                $existingUser = User::where('email', $userData['email'])->first();
                if ($existingUser) {
                    throw new \DomainException('Este e-mail já está cadastrado. Por favor, faça login para continuar.');
                }

                $user = User::create([
                    'name' => $userData['name'],
                    'email' => $userData['email'],
                    'password' => Hash::make($userData['password']),
                ]);
            }

            // Check existing membership
            $existingMembership = Membership::where('tenant_id', $link->tenant_id)
                ->where('user_id', $user->id)
                ->first();

            if ($existingMembership) {
                if ($existingMembership->status === Membership::STATUS_ACTIVE) {
                    throw new \DomainException('Você já possui acesso a esta organização.');
                }
                if ($existingMembership->status === Membership::STATUS_PENDING) {
                    throw new \DomainException('Já existe uma solicitação de acesso aguardando aprovação.');
                }
                if ($existingMembership->status === Membership::STATUS_INACTIVE) {
                    throw new \DomainException('Sua conta está inativa nesta organização. Entre em contato com o administrador.');
                }
                if ($existingMembership->status === Membership::STATUS_REJECTED) {
                    throw new \DomainException('Sua solicitação de acesso foi recusada anteriormente. Entre em contato com o administrador.');
                }
            }

            // Create membership
            $membership = Membership::create([
                'tenant_id' => $link->tenant_id,
                'user_id' => $user->id,
                'status' => Membership::STATUS_PENDING,
                'organization_unit_id' => $link->organization_unit_id,
            ]);

            // For pending, we generally DO NOT attach effective permissions/roles yet.
            // But the previous implementation stores the role in membership.
            // Wait, does it? The join link has `role_id`. We must assign the role so when approved they get it.
            $membership->roles()->attach($link->role_id);

            // Increment used count
            $link->increment('used_count');

            return $membership;
        });
    }
}
