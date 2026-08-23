<?php

namespace App\Modules\Operations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Operations\Models\Process;
use App\Modules\Operations\Models\Action;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Gate;

class ProcessController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Process::class);

        $tenantId = app(TenantContext::class)->getTenant()->id;
        $membership = app(TenantContext::class)->getMembership();
        $scope = app(\App\Modules\Tenancy\Services\OrganizationScope::class);
        $userId = $request->user()->id;

        $manageableUnitIds = $scope->getManageableUnitIds($membership);

        $query = Process::with(['currentUnit', 'currentUser', 'originUnit'])
            ->where('tenant_id', $tenantId);

        // Filter: Status, Priority, User, Unit
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('current_user_id')) {
            $query->where('current_user_id', $request->current_user_id);
        }
        if ($request->filled('current_unit_id')) {
            $query->where('current_unit_id', $request->current_unit_id);
        }

        // Apply Scope
        $query->where(function ($q) use ($manageableUnitIds, $userId) {
            $q->whereIn('current_unit_id', $manageableUnitIds)
              ->orWhereIn('origin_unit_id', $manageableUnitIds)
              ->orWhere('current_user_id', $userId);
        });

        $processes = $query->latest()->paginate(15)->withQueryString();

        return Inertia::render('Operations/Processes/Index', [
            'processes' => $processes,
            'filters' => $request->only(['status', 'current_user_id', 'current_unit_id']),
        ]);
    }

    public function create(Request $request)
    {
        Gate::authorize('create', Process::class);

        $tenantId = app(TenantContext::class)->getTenant()->id;
        $membership = app(TenantContext::class)->getMembership();
        $scope = app(\App\Modules\Tenancy\Services\OrganizationScope::class);

        $actionId = $request->query('action_id');
        $action = null;
        if ($actionId) {
            $action = Action::where('tenant_id', $tenantId)->findOrFail($actionId);
            Gate::authorize('view', $action);
        }

        $manageableUnitIds = $scope->getManageableUnitIds($membership);
        $units = OrganizationUnit::whereIn('id', $manageableUnitIds)->get();

        $allUnits = OrganizationUnit::where('tenant_id', $tenantId)->get(); // Destination units can be any in tenant for process!

        $users = User::whereHas('memberships', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId)->where('status', 'active');
        })->get();

        return Inertia::render('Operations/Processes/Create', [
            'units' => $units,
            'allUnits' => $allUnits,
            'users' => $users,
            'action' => $action,
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Process::class);

        $tenantId = app(TenantContext::class)->getTenant()->id;
        $membership = app(TenantContext::class)->getMembership();
        $scope = app(\App\Modules\Tenancy\Services\OrganizationScope::class);

        $validated = $request->validate([
            'action_id' => 'nullable|exists:actions,id',
            'subject' => 'required|string|max:255',
            'description' => 'nullable|string',
            'interested_party' => 'nullable|string|max:255',
            'origin_unit_id' => 'required|exists:organization_units,id',
            'current_unit_id' => 'required|exists:organization_units,id',
            'current_user_id' => 'nullable|exists:users,id',
        ]);

        $originUnit = OrganizationUnit::findOrFail($validated['origin_unit_id']);
        if (!$scope->canManage($membership, $originUnit)) {
            abort(403, 'Você não tem autoridade para iniciar um processo a partir desta unidade.');
        }

        // Protocolo simples (Ano/Número sequencial, etc. MVP: Timestamp + random)
        $protocol = date('Y') . '-' . str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);

        $process = Process::create([
            'tenant_id' => $tenantId,
            'action_id' => $validated['action_id'] ?? null,
            'protocol' => $protocol,
            'subject' => $validated['subject'],
            'description' => $validated['description'] ?? null,
            'interested_party' => $validated['interested_party'] ?? null,
            'origin_unit_id' => $validated['origin_unit_id'],
            'current_unit_id' => $validated['current_unit_id'],
            'current_user_id' => $validated['current_user_id'] ?? null,
            'status' => 'open',
        ]);

        $process->histories()->create([
            'tenant_id' => $tenantId,
            'user_id' => auth()->id(),
            'action_type' => 'created',
            'origin_unit_id' => $validated['origin_unit_id'],
            'destination_unit_id' => $validated['current_unit_id'],
            'status' => 'open',
            'observation' => 'Processo iniciado.',
        ]);

        if (!empty($validated['action_id'])) {
            \App\Modules\Operations\Models\ActionHistory::create([
                'tenant_id' => $tenantId,
                'action_id' => $validated['action_id'],
                'user_id' => auth()->id(),
                'action_type' => 'process_started',
                'description' => 'Processo ' . $protocol . ' iniciado a partir desta ação.',
            ]);
        }

        return redirect()->route('processes.show', $process)->with('success', 'Processo criado com sucesso.');
    }

    public function show(Process $process)
    {
        Gate::authorize('view', $process);

        $process->load(['action', 'originUnit', 'currentUnit', 'currentUser', 'documents', 'histories.user', 'histories.originUnit', 'histories.destinationUnit']);

        // Pass all units in the tenant so the user can tramitar to them (no raw -1 IDs)
        $tenantId = app(\App\Modules\Tenancy\Context\TenantContext::class)->getTenant()->id;
        $units = \App\Modules\Tenancy\Models\OrganizationUnit::where('tenant_id', $tenantId)->get(['id', 'name']);

        return Inertia::render('Operations/Processes/Show', [
            'process' => $process,
            'units' => $units,
        ]);
    }

    public function tramitar(Request $request, Process $process)
    {
        Gate::authorize('tramitar', $process);

        $validated = $request->validate([
            'destination_unit_id' => 'required|exists:organization_units,id',
            'destination_user_id' => 'nullable|exists:users,id',
            'observation' => 'nullable|string',
        ]);

        $tenantId = app(TenantContext::class)->getTenant()->id;

        $destinationUnit = \App\Modules\Tenancy\Models\OrganizationUnit::findOrFail($validated['destination_unit_id']);
        if ($destinationUnit->tenant_id !== $tenantId) {
            abort(403, 'Unidade de destino fora do escopo (tenant inválido).');
        }

        $oldUnitId = $process->current_unit_id;

        $process->update([
            'current_unit_id' => $validated['destination_unit_id'],
            'current_user_id' => $validated['destination_user_id'] ?? null,
            'status' => 'in_progress', // Movimentou, então está em andamento
        ]);

        $process->histories()->create([
            'tenant_id' => $tenantId,
            'user_id' => auth()->id(),
            'action_type' => 'transferred',
            'origin_unit_id' => $oldUnitId,
            'destination_unit_id' => $validated['destination_unit_id'],
            'status' => 'in_progress',
            'observation' => $validated['observation'] ?? 'Processo tramitado.',
        ]);

        return redirect()->route('processes.show', $process)->with('success', 'Processo tramitado com sucesso.');
    }

    public function update(Request $request, Process $process)
    {
        Gate::authorize('update', $process);

        $validated = $request->validate([
            'status' => 'required|in:open,in_progress,completed',
            'current_user_id' => 'nullable|exists:users,id',
        ]);

        $tenantId = app(TenantContext::class)->getTenant()->id;

        $completedAt = $process->completed_at;
        if ($validated['status'] === 'completed' && $process->status !== 'completed') {
            $completedAt = now();
        } elseif ($validated['status'] !== 'completed') {
            $completedAt = null;
        }

        $process->update([
            'status' => $validated['status'],
            'current_user_id' => $validated['current_user_id'] ?? null,
            'completed_at' => $completedAt,
        ]);

        $process->histories()->create([
            'tenant_id' => $tenantId,
            'user_id' => auth()->id(),
            'action_type' => 'status_changed',
            'status' => $validated['status'],
            'observation' => 'Status do processo alterado para ' . $validated['status'] . '.',
        ]);

        return redirect()->route('processes.show', $process)->with('success', 'Processo atualizado com sucesso.');
    }

    public function concluir(Request $request, Process $process)
    {
        Gate::authorize('update', $process);

        $tenantId = app(TenantContext::class)->getTenant()->id;

        if ($process->status === 'completed') {
            return redirect()->back()->with('error', 'Processo já está concluído.');
        }

        $process->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $process->histories()->create([
            'tenant_id' => $tenantId,
            'user_id' => auth()->id(),
            'action_type' => 'status_changed',
            'status' => 'completed',
            'observation' => 'Processo concluído.',
            'origin_unit_id' => $process->current_unit_id,
            'destination_unit_id' => $process->current_unit_id,
        ]);

        return redirect()->route('processes.show', $process)->with('success', 'Processo concluído com sucesso.');
    }

}
