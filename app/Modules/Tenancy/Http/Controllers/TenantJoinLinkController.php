<?php

namespace App\Modules\Tenancy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tenancy\Models\TenantJoinLink;
use App\Modules\Tenancy\Models\Role;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Modules\Tenancy\Services\CreateTenantJoinLinkService;
use App\Modules\Tenancy\Services\RevokeTenantJoinLinkService;
use App\Modules\Tenancy\Services\DeleteTenantJoinLinkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Carbon\Carbon;

class TenantJoinLinkController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function index(): Response
    {
        Gate::authorize('viewAny', TenantJoinLink::class);

        $tenant = $this->tenantContext->getTenant();
        if (!$tenant) {
            abort(403);
        }

        $links = TenantJoinLink::with(['role', 'organizationUnit', 'createdBy'])
            ->where('tenant_id', $tenant->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $actorMembership = $this->tenantContext->getMembership();
        $scopeService = app(\App\Modules\Tenancy\Services\OrganizationScope::class);

        $availableUnits = OrganizationUnit::where('tenant_id', $tenant->id)
            ->get()
            ->filter(fn($unit) => $scopeService->canManage($actorMembership, $unit))
            ->values();

        $availableRoles = Role::where('tenant_id', $tenant->id)
            ->get()
            ->filter(function ($role) use ($actorMembership) {
                $rolePermissions = $role->permissions()->pluck('slug')->toArray();
                $actorPermissions = $actorMembership->roles->flatMap->permissions->pluck('slug')->unique()->toArray();
                $missingPermissions = array_diff($rolePermissions, $actorPermissions);
                return empty($missingPermissions);
            })->values();

        return Inertia::render('JoinLink/Index', [
            'links' => $links->map(function ($link) {
                return [
                    'id' => $link->id,
                    'role_name' => $link->role->name,
                    'unit_name' => $link->organizationUnit?->name,
                    'created_by_name' => $link->createdBy->name,
                    'status' => $link->status,
                    'is_active' => $link->isActive(),
                    'expires_at' => $link->expires_at->toIso8601String(),
                    'created_at' => $link->created_at->toIso8601String(),
                    'used_count' => $link->used_count,
                ];
            }),
            'availableRoles' => $availableRoles,
            'availableUnits' => $availableUnits,
        ]);
    }

    public function store(Request $request, CreateTenantJoinLinkService $service): RedirectResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'organization_unit_id' => ['nullable', 'integer', 'exists:organization_units,id'],
            'expires_at' => ['required', 'date', 'after:now'],
        ], [
            'expires_at.after' => 'A data de validade deve ser posterior à data e hora atuais.',
        ]);

        $role = Role::findOrFail($validated['role_id']);
        $unit = $validated['organization_unit_id'] ? OrganizationUnit::findOrFail($validated['organization_unit_id']) : null;

        Gate::authorize('create', [TenantJoinLink::class, $role, $unit]);

        try {
            $result = $service->execute($role, $unit, Carbon::parse($validated['expires_at']));

            $url = url(route('join-links.public.show', ['token' => $result['token']], false));

            return back()->with('flash', [
                'success' => 'Link de acesso criado com sucesso.',
                'join_link_url' => $url,
            ]);
        } catch (\DomainException|\InvalidArgumentException $e) {
            if ($request->hasHeader('X-Inertia')) {
                return back()->with('error', $e->getMessage());
            }
            abort(400, $e->getMessage());
        }
    }

    public function revoke(TenantJoinLink $joinLink, RevokeTenantJoinLinkService $service): RedirectResponse
    {
        Gate::authorize('revoke', $joinLink);

        try {
            $service->execute($joinLink);
            return back()->with('flash', ['success' => 'Link revogado com sucesso.']);
        } catch (\DomainException $e) {
            if (request()->hasHeader('X-Inertia')) {
                return back()->with('error', $e->getMessage());
            }
            abort(409, $e->getMessage());
        }
    }

    public function destroy(TenantJoinLink $joinLink, DeleteTenantJoinLinkService $service): RedirectResponse
    {
        Gate::authorize('delete', $joinLink);

        try {
            $service->execute($joinLink);
            return back()->with('flash', ['success' => 'Link excluído com sucesso.']);
        } catch (\DomainException $e) {
            if (request()->hasHeader('X-Inertia')) {
                return back()->with('error', $e->getMessage());
            }
            abort(409, $e->getMessage());
        }
    }
}
