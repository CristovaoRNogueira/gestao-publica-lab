<?php

namespace App\Modules\Tenancy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tenancy\Models\TenantJoinLink;
use App\Modules\Tenancy\Services\ProcessJoinRequestService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

class PublicJoinLinkController extends Controller
{
    public function show(string $token): Response|RedirectResponse
    {
        $tokenHash = hash('sha256', $token);
        $link = TenantJoinLink::with(['tenant', 'role', 'organizationUnit'])->where('token_hash', $tokenHash)->first();

        if (!$link || !$link->isActive()) {
            return Inertia::render('JoinLink/Invalid', [
                'message' => 'Este link de acesso é inválido, foi revogado ou expirou.'
            ]);
        }

        // Se a Role ou a Unit não pertencerem mais ao Tenant, consideramos o link inválido para segurança
        if ($link->role->tenant_id !== $link->tenant_id ||
            ($link->organizationUnit && $link->organizationUnit->tenant_id !== $link->tenant_id)) {
            return Inertia::render('JoinLink/Invalid', [
                'message' => 'Este link de acesso encontra-se corrompido.'
            ]);
        }

        return Inertia::render('JoinLink/PublicJoin', [
            'token' => $token,
            'tenant_name' => $link->tenant->name,
            'role_name' => $link->role->name,
            'unit_name' => $link->organizationUnit?->name,
        ]);
    }

    public function store(Request $request, string $token, ProcessJoinRequestService $service): RedirectResponse
    {
        $user = auth()->user();

        if (!$user) {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'password' => ['required', 'string', \Illuminate\Validation\Rules\Password::defaults(), 'confirmed'],
            ]);
        } else {
            $validated = [];
        }

        try {
            $service->execute($token, $user, $validated);

            return redirect()->route('pending-approval')
                ->with('flash', ['success' => 'Solicitação de acesso enviada com sucesso!']);

        } catch (\DomainException $e) {
            // Em vez de abort, vamos redirecionar de volta com o erro ou para pending-approval caso já tenha pendente
            if ($e->getMessage() === 'Já existe uma solicitação de acesso aguardando aprovação.') {
                return redirect()->route('pending-approval');
            }
            if ($e->getMessage() === 'Você já possui acesso a esta organização.') {
                return redirect()->route('dashboard');
            }
            return back()->with('error', $e->getMessage());
        }
    }
}
