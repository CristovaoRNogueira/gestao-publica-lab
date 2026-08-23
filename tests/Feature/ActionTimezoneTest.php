<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Operations\Models\Action;
use App\Modules\Operations\Models\ActionOccurrence;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Inertia\Testing\AssertableInertia as Assert;

class ActionTimezoneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('tenants:sync-admin-capabilities');
        foreach (\App\Modules\Tenancy\Enums\PermissionSlug::cases() as $case) {
            Permission::firstOrCreate(
                ['slug' => $case->value],
                ['name' => $case->label(), 'description' => $case->description()]
            );
        }
    }

    public function test_dashboard_respects_tenant_timezone_for_today_activities()
    {
        // Tokyo is UTC+9. So when it's 20:00 in UTC on Aug 21, it's 05:00 on Aug 22 in Tokyo.
        // We will mock now() to be Aug 21 20:00:00 UTC.
        $nowUtc = \Carbon\Carbon::create(2026, 8, 21, 20, 0, 0, 'UTC');
        \Carbon\Carbon::setTestNow($nowUtc);

        $tenantTokyo = Tenant::create(['name' => 'Tokyo Tenant', 'slug' => 'tokyo', 'is_active' => true, 'timezone' => 'Asia/Tokyo']);
        $tenantBrazil = Tenant::create(['name' => 'Brazil Tenant', 'slug' => 'brazil', 'is_active' => true, 'timezone' => 'America/Sao_Paulo']);
        
        $user = User::factory()->create();
        
        $unitTokyo = OrganizationUnit::create(['tenant_id' => $tenantTokyo->id, 'type' => 'departamento', 'name' => 'U1', 'slug' => 'u1', 'is_active' => true]);
        $membershipTokyo = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenantTokyo->id,
            'status' => 'active',
            'organization_unit_id' => $unitTokyo->id,
        ]);
        
        $unitBrazil = OrganizationUnit::create(['tenant_id' => $tenantBrazil->id, 'type' => 'departamento', 'name' => 'U2', 'slug' => 'u2', 'is_active' => true]);
        $membershipBrazil = Membership::create([
            'user_id' => $user->id,
            'tenant_id' => $tenantBrazil->id,
            'status' => 'active',
            'organization_unit_id' => $unitBrazil->id,
        ]);

        $roleTokyo = Role::create(['tenant_id' => $tenantTokyo->id, 'name' => 'Manager', 'slug' => 'manager']);
        $roleTokyo->permissions()->attach(Permission::where('slug', 'organization-units.update')->first());
        $membershipTokyo->roles()->attach($roleTokyo);

        $roleBrazil = Role::create(['tenant_id' => $tenantBrazil->id, 'name' => 'Manager2', 'slug' => 'manager2']);
        $roleBrazil->permissions()->attach(Permission::where('slug', 'organization-units.update')->first());
        $membershipBrazil->roles()->attach($roleBrazil);

        // Action in Tokyo happening on Aug 22, 09:00 Tokyo time => Aug 22, 00:00 UTC
        $actionTokyo = Action::create([
            'tenant_id' => $tenantTokyo->id,
            'organization_unit_id' => $unitTokyo->id,
            'user_id' => $user->id,
            'title' => 'Tokyo Activity',
            'priority' => 'low',
            'status' => 'open',
            'due_date' => '2026-08-30'
        ]);
        $actionTokyo->occurrences()->create([
            'start_at' => \Carbon\Carbon::create(2026, 8, 22, 9, 0, 0, 'Asia/Tokyo')->utc()->format('Y-m-d H:i:s'),
            'all_day' => false,
        ]);

        // Action in Brazil happening on Aug 22, 09:00 Brazil time => Aug 22, 12:00 UTC
        $actionBrazil = Action::create([
            'tenant_id' => $tenantBrazil->id,
            'organization_unit_id' => $unitBrazil->id,
            'user_id' => $user->id,
            'title' => 'Brazil Activity',
            'priority' => 'low',
            'status' => 'open',
            'due_date' => '2026-08-30'
        ]);
        $actionBrazil->occurrences()->create([
            'start_at' => \Carbon\Carbon::create(2026, 8, 22, 9, 0, 0, 'America/Sao_Paulo')->utc()->format('Y-m-d H:i:s'),
            'all_day' => false,
        ]);

        // When logging into Tokyo tenant at 20:00 UTC, the local time in Tokyo is Aug 22 05:00.
        // Therefore, Tokyo Activity (Aug 22 09:00 Tokyo time) is considered "Today".
        $responseTokyo = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenantTokyo->id])
            ->get('/dashboard');

        $responseTokyo->assertStatus(200);
        $responseTokyo->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('stats.user_lists.hoje', 1)
            ->where('stats.user_lists.hoje.0.id', $actionTokyo->id)
        );

        // When logging into Brazil tenant at 20:00 UTC, the local time in Brazil is Aug 21 17:00.
        // Therefore, Brazil Activity (Aug 22 09:00 Brazil time) is considered "Tomorrow" (Proximas).
        $responseBrazil = $this->actingAs($user)
            ->withSession(['tenant_id' => $tenantBrazil->id])
            ->get('/dashboard');

        $responseBrazil->assertStatus(200);
        $responseBrazil->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('stats.user_lists.hoje', 0)
            ->has('stats.user_lists.proximas_atividades', 1)
            ->where('stats.user_lists.proximas_atividades.0.id', $actionBrazil->id)
        );
    }
}
