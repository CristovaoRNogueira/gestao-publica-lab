<?php

namespace App\Modules\Tenancy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tenancy\Enums\PermissionSlug;
use App\Modules\Tenancy\Context\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use DateTimeZone;
use Illuminate\Validation\Rule;

class TenantSettingsController extends Controller
{
    public function edit(TenantContext $tenantContext): Response
    {
        abort_unless($tenantContext->getMembership()?->hasPermission(PermissionSlug::ORGANIZATION_SCOPE_GLOBAL->value), 403);

        $tenant = $tenantContext->getTenant();

        return Inertia::render('Tenancy/Settings/Edit', [
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'timezone' => $tenant->timezone,
            ],
            'timezones' => DateTimeZone::listIdentifiers(DateTimeZone::ALL),
        ]);
    }

    public function update(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($tenantContext->getMembership()?->hasPermission(PermissionSlug::ORGANIZATION_SCOPE_GLOBAL->value), 403);

        $tenant = $tenantContext->getTenant();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'timezone' => ['required', 'string', Rule::in(DateTimeZone::listIdentifiers(DateTimeZone::ALL))],
        ]);

        $tenant->update($validated);

        return redirect()->route('organization.settings.edit')->with('success', 'Configurações da organização atualizadas com sucesso.');
    }
}
