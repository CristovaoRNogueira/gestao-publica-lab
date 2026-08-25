<?php

namespace App\Modules\Tenancy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use App\Modules\Tenancy\Services\MembershipStatusService;
use App\Modules\Tenancy\Services\DeleteMembershipService;

class MembershipController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly MembershipStatusService $statusService,
    ) {
    }

    public function index(): Response
    {
        Gate::authorize('viewAny', Membership::class);

        $tenant = $this->tenantContext->getTenant();
        if (!$tenant) {
            abort(403);
        }

        $query = Membership::with(['user', 'roles.permissions'])
            ->where('tenant_id', $tenant->id);

        $actorMembership = $this->tenantContext->getMembership();
        $scopeService = app(\App\Modules\Tenancy\Services\OrganizationScope::class);

        if (!$scopeService->hasGlobalScope($actorMembership)) {
            $manageableUnitIds = $scopeService->getManageableUnitIds($actorMembership);
            $query->whereIn('organization_unit_id', $manageableUnitIds);
        }

        $memberships = $query->get();



        $availableUnits = \App\Modules\Tenancy\Models\OrganizationUnit::where('tenant_id', $tenant->id)
            ->get()
            ->filter(fn($unit) => $scopeService->canManage($actorMembership, $unit))
            ->values();

        $availableRoles = \App\Modules\Tenancy\Models\Role::where('tenant_id', $tenant->id)
            ->get()
            ->filter(function ($role) use ($actorMembership) {
                $rolePermissions = $role->permissions()->pluck('slug')->toArray();
                $actorPermissions = $actorMembership->roles->flatMap->permissions->pluck('slug')->unique()->toArray();
                $missingPermissions = array_diff($rolePermissions, $actorPermissions);
                return empty($missingPermissions);
            })->values();

        return Inertia::render('Membership/Index', [
            'memberships' => $memberships,
            'availableRoles' => $availableRoles,
            'availableUnits' => $availableUnits,
        ]);
    }

    public function edit(Membership $membership): Response
    {
        Gate::authorize('manageRoles', [Membership::class, $membership]);

        $tenant = $this->tenantContext->getTenant();
        if (!$tenant) {
            abort(403);
        }

        $membership->load(['user', 'roles']);

        $availableRoles = Role::where('tenant_id', $tenant->id)->get();

        return Inertia::render('Membership/Edit', [
            'membership' => $membership,
            'availableRoles' => $availableRoles,
        ]);
    }

    public function activate(Membership $membership): RedirectResponse
    {
        Gate::authorize('activate', [Membership::class, $membership]);

        $this->statusService->activate($membership);

        return back()->with('flash', ['success' => 'Membro ativado com sucesso.']);
    }

    public function generatePasswordResetLink(Membership $membership): RedirectResponse
    {
        Gate::authorize('resetPassword', [Membership::class, $membership]);

        $user = $membership->user;
        $token = \Illuminate\Support\Facades\Password::broker()->createToken($user);
        $link = url(route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ], false));

        return back()->with('flash', [
            'success' => 'Link de redefinição de senha gerado com sucesso.',
            'password_setup_link' => $link,
        ]);
    }

    public function deactivate(Membership $membership): RedirectResponse
    {
        Gate::authorize('deactivate', [Membership::class, $membership]);

        try {
            $this->statusService->deactivate($membership);
        } catch (\App\Modules\Tenancy\Exceptions\CannotRemoveLastAdminException $e) {
            if (request()->hasHeader('X-Inertia')) {
                return back()->with('error', $e->getMessage());
            }
            abort(409, $e->getMessage());
        }

        return back()->with('flash', ['success' => 'Membro desativado com sucesso.']);
    }

    public function approve(Membership $membership): RedirectResponse
    {
        Gate::authorize('approve', [Membership::class, $membership]);

        $this->statusService->approve($membership);

        return back()->with('flash', ['success' => 'Acesso aprovado com sucesso.']);
    }

    public function reject(Membership $membership): RedirectResponse
    {
        Gate::authorize('reject', [Membership::class, $membership]);

        $this->statusService->reject($membership);

        return back()->with('flash', ['success' => 'Solicitação de acesso recusada.']);
    }
    public function storeManual(Request $request, \App\Modules\Tenancy\Services\AddManualMemberService $addService): RedirectResponse
    {
        Gate::authorize('create', Membership::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'organization_unit_id' => ['nullable', 'integer', 'exists:organization_units,id'],
            'access_mode' => ['required', 'string', 'in:password,link'],
            'password' => ['nullable', 'required_if:access_mode,password', 'string', \Illuminate\Validation\Rules\Password::defaults(), 'confirmed'],
        ]);

        try {
            $result = $addService->execute(
                $validated['name'],
                $validated['email'],
                $validated['role_id'],
                $validated['organization_unit_id'] ?? null,
                $validated['access_mode'],
                $validated['password'] ?? null
            );

            $flashData = ['success' => 'Membro adicionado com sucesso.'];

            if ($result['created_user'] && $result['password_setup_link']) {
                $flashData['success'] = 'Membro adicionado com sucesso. Copie o link gerado para que a pessoa possa definir sua senha.';
                $flashData['password_setup_link'] = $result['password_setup_link'];
            }

            return back()->with('flash', $flashData);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            if (request()->hasHeader('X-Inertia')) {
                return back()->with('error', $e->getMessage());
            }
            abort($e->getStatusCode(), $e->getMessage());
        } catch (\InvalidArgumentException $e) {
            if (request()->hasHeader('X-Inertia')) {
                return back()->with('error', $e->getMessage());
            }
            abort(400, $e->getMessage());
        }
    }

    public function destroy(Membership $membership, DeleteMembershipService $deleteService): RedirectResponse
    {
        Gate::authorize('delete', [Membership::class, $membership]);

        try {
            $deleteService->execute($membership);
        } catch (\App\Modules\Tenancy\Exceptions\CannotRemoveLastAdminException|\DomainException $e) {
            if (request()->hasHeader('X-Inertia')) {
                return back()->with('error', $e->getMessage());
            }
            abort(409, $e->getMessage());
        }

        return back()->with('flash', ['success' => 'Membro excluído com sucesso.']);
    }
}
