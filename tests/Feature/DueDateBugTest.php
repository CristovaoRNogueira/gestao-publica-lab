<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Operations\Models\Action;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DueDateBugTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_date_preserves_civil_date_and_serializes_correctly()
    {
        $tenant = Tenant::create([
            'name' => 'T1',
            'slug' => 't1',
            'is_active' => true,
            'timezone' => 'America/Sao_Paulo'
        ]);

        $this->assertEquals('America/Sao_Paulo', $tenant->timezone);

        $user = User::factory()->create();
        $unit = OrganizationUnit::create([
            'tenant_id' => $tenant->id,
            'type' => 'dept',
            'name' => 'U1',
            'slug' => 'u1'
        ]);

        $action = Action::create([
            'tenant_id' => $tenant->id,
            'organization_unit_id' => $unit->id,
            'user_id' => $user->id,
            'title' => 'Test Action',
            'status' => 'pending',
            'priority' => 'medium',
            'due_date' => '2026-08-27',
        ]);

        $action->refresh();

        $this->assertEquals('2026-08-27', $action->due_date->format('Y-m-d'));

        $array = $action->toArray();
        $this->assertEquals('2026-08-27', $array['due_date']);
        $this->assertEquals('2026-08-27', $array['due_date_local']);
    }
}
