<?php

namespace Tests\Feature\Tenancy;

use App\Models\User;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\TenantJoinLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class JoinLinkRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_join_link_submission_is_rate_limited()
    {
        $tenant = Tenant::create(['name' => 'Test Tenant', 'slug' => 'test-tenant-'.\Illuminate\Support\Str::random(5)]);
        $role = Role::create(['name' => 'Test Role', 'slug' => 'test-role-'.\Illuminate\Support\Str::random(5), 'tenant_id' => $tenant->id]);

        $token = 'test-token-123';
        $tokenHash = hash('sha256', $token);

        $link = TenantJoinLink::create([
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'token_hash' => $tokenHash,
            'created_by_user_id' => User::factory()->create()->id,
            'status' => 'active',
            'expires_at' => now()->addDays(7),
        ]);

        // Faz 10 requisições (dentro do limite)
        for ($i = 0; $i < 10; $i++) {
            $response = $this->post("/join/{$token}", [
                'name' => "User {$i}",
                'email' => "user{$i}@example.com",
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!'
            ]);

            // Deveria redirecionar (sucesso)
            $response->assertStatus(302);
        }

        // A 11ª requisição deve ser bloqueada com 429
        $response = $this->post("/join/{$token}", [
            'name' => "User 11",
            'email' => "user11@example.com",
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!'
        ]);

        $response->assertStatus(429);
    }
}
