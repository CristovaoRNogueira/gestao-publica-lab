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

    public function updateLogo(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($tenantContext->getMembership()?->hasPermission(PermissionSlug::ORGANIZATION_SCOPE_GLOBAL->value), 403);

        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        $tenant = $tenantContext->getTenant();
        $file = $request->file('logo');
        $path = $file->store("tenants/{$tenant->id}/logo", 'public');

        if ($tenant->logo_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($tenant->logo_path);
        }

        $tenant->update(['logo_path' => $path]);

        return redirect()->route('organization.settings.edit')->with('success', 'Logo da organização atualizada com sucesso.');
    }

    public function destroyLogo(TenantContext $tenantContext): RedirectResponse
    {
        abort_unless($tenantContext->getMembership()?->hasPermission(PermissionSlug::ORGANIZATION_SCOPE_GLOBAL->value), 403);

        $tenant = $tenantContext->getTenant();

        if ($tenant->logo_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($tenant->logo_path);
            $tenant->update(['logo_path' => null]);
            return redirect()->route('organization.settings.edit')->with('success', 'Logo da organização removida com sucesso.');
        }

        return redirect()->route('organization.settings.edit');
    }
}
