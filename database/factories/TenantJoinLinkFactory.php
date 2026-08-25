<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\TenantJoinLink;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TenantJoinLinkFactory extends Factory
{
    protected $model = TenantJoinLink::class;

    public function definition(): array
    {
        return [
            'tenant_id' => function () {
                return Tenant::create([
                    'name' => 'Factory Tenant',
                    'slug' => 'factory-tenant-' . Str::random(5)
                ])->id;
            },
            'role_id' => function (array $attributes) {
                return Role::create([
                    'name' => 'Factory Role',
                    'slug' => 'factory-role-' . Str::random(5),
                    'tenant_id' => $attributes['tenant_id']
                ])->id;
            },
            'organization_unit_id' => null,
            'token_hash' => hash('sha256', Str::random(32)),
            'created_by_user_id' => User::factory(),
            'expires_at' => now()->addDays(7),
            'status' => TenantJoinLink::STATUS_ACTIVE,
            'used_count' => 0,
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TenantJoinLink::STATUS_REVOKED,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TenantJoinLink::STATUS_EXPIRED,
            'expires_at' => now()->subDay(),
        ]);
    }

    public function withUnit(int $unitId): static
    {
        return $this->state(fn (array $attributes) => [
            'organization_unit_id' => $unitId,
        ]);
    }
}
