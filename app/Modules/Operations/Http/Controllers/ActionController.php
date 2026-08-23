<?php

namespace App\Modules\Operations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Operations\Models\Action;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tenancy\Models\OrganizationUnit;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Gate;

class ActionController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Action::class);

        $tenantId = app(TenantContext::class)->getTenant()->id;
        $membership = app(TenantContext::class)->getMembership();
        $scope = app(\App\Modules\Tenancy\Services\OrganizationScope::class);
        $userId = $request->user()->id;

        $isGlobal = $scope->hasGlobalScope($membership);
        $isManager = $membership->hasPermission(\App\Modules\Tenancy\Enums\PermissionSlug::ORGANIZATION_UNITS_UPDATE->value);
        $manageableUnitIds = ($isManager || $isGlobal) ? $scope->getManageableUnitIds($membership) : [];

        $query = Action::with(['organizationUnit', 'responsible', 'occurrences'])
            ->where('tenant_id', $tenantId);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter: Status, Priority, User, Unit
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->filled('organization_unit_id')) {
            $query->where('organization_unit_id', $request->organization_unit_id);
        }
        if ($request->filled('due_date')) {
            $query->whereDate('due_date', $request->due_date);
        }

        if ($request->boolean('overdue')) {
            $query->whereDate('due_date', '<', now(app(\App\Modules\Tenancy\Context\TenantContext::class)->getTenant()?->timezone ?? 'America/Sao_Paulo'))
                  ->where('status', '!=', 'completed');
        }

        $defaultPerspective = ($isManager || $isGlobal) ? 'unit_actions' : 'my_actions';
        $perspective = $request->get('perspective', $defaultPerspective);

        // Scope variables
        $allManageableUnitIds = $scope->getManageableUnitIds($membership);

        if (!$isGlobal) {
            $query->where(function ($q) use ($perspective, $allManageableUnitIds, $userId) {
                if ($perspective === 'unit_actions') {
                    $q->whereIn('organization_unit_id', $allManageableUnitIds);
                } elseif ($perspective === 'transversal') {
                    // Transversal view: see all actions in the tenant.
                    // No additional constraints needed since query already filters by tenant_id.
                } else { // 'my_actions' default
                    $q->where(function ($sub) use ($userId) {
                        $sub->where('user_id', $userId)
                            ->orWhereHas('participants', fn($p) => $p->where('users.id', $userId));
                    });
                }
            });
        }

        $actions = $query->latest()->paginate(15)->withQueryString();

        // Provide units and users for filters
        $filterUnits = $isGlobal
            ? OrganizationUnit::where('tenant_id', $tenantId)->get(['id', 'name'])
            : ($isManager
                ? OrganizationUnit::whereIn('id', $manageableUnitIds)->get(['id', 'name'])
                : collect());
        $users = User::whereHas('memberships', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId)->where('status', 'active');
        })->get(['id', 'name']);

        return Inertia::render('Operations/Actions/Index', [
            'actions' => $actions,
            'filters' => $request->only(['search', 'status', 'priority', 'user_id', 'organization_unit_id', 'due_date', 'perspective', 'overdue']),
            'units' => $filterUnits,
            'users' => $users,
            'isManager' => $isManager || $isGlobal,
            'isGlobal' => $isGlobal,
            'canCreate' => Gate::allows('create', Action::class),
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Action::class);

        $tenantId = app(TenantContext::class)->getTenant()->id;
        $membership = app(TenantContext::class)->getMembership();
        $scope = app(\App\Modules\Tenancy\Services\OrganizationScope::class);

        $manageableUnitIds = $scope->getManageableUnitIds($membership);
        $units = OrganizationUnit::whereIn('id', $manageableUnitIds)->get();
        $units = collect($this->formatUnitsHierarchically($units));

        // Only show users with active membership in manageable units (least privilege)
        $users = User::whereHas('memberships', function ($q) use ($tenantId, $manageableUnitIds) {
            $q->where('tenant_id', $tenantId)
              ->where('status', 'active')
              ->where(function ($sub) use ($manageableUnitIds) {
                  $sub->whereIn('organization_unit_id', $manageableUnitIds)
                      ->orWhereNull('organization_unit_id');
              });
        })->get(['id', 'name']);

        return Inertia::render('Operations/Actions/Create', [
            'units' => $units,
            'users' => $users,
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Action::class);

        $tenantId = app(TenantContext::class)->getTenant()->id;
        $membership = app(TenantContext::class)->getMembership();
        $scope = app(\App\Modules\Tenancy\Services\OrganizationScope::class);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'organization_unit_id' => 'required|exists:organization_units,id',
            'user_id' => 'nullable|exists:users,id',
            'priority' => 'required|in:low,medium,high',
            'due_date' => 'nullable|date',
            'participants' => 'nullable|array',
            'participants.*' => 'exists:users,id',
            'occurrences' => 'nullable|array',
            'occurrences.*.start_at' => 'required_with:occurrences|date',
            'occurrences.*.end_at' => 'nullable|date|after_or_equal:occurrences.*.start_at',
            'occurrences.*.all_day' => 'boolean',
        ]);

        $targetUnit = OrganizationUnit::findOrFail($validated['organization_unit_id']);
        if (!$scope->canManage($membership, $targetUnit)) {
            abort(403, 'Você não tem autoridade para criar uma ação nesta unidade.');
        }

        $tz = app(\App\Modules\Tenancy\Context\TenantContext::class)->getTenant()?->timezone ?? 'America/Sao_Paulo';
        $dueDate = !empty($validated['due_date']) ? $validated['due_date'] : null;

        $action = Action::create([
            'tenant_id' => $tenantId,
            'organization_unit_id' => $validated['organization_unit_id'],
            'user_id' => $validated['user_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'priority' => $validated['priority'],
            'due_date' => $dueDate,
            'status' => 'open',
        ]);

        if (!empty($validated['participants'])) {
            $action->participants()->sync($validated['participants']);
        }

        if (!empty($validated['occurrences'])) {
            foreach ($validated['occurrences'] as $occ) {
                $action->occurrences()->create([
                    'start_at' => \Illuminate\Support\Carbon::parse($occ['start_at'], $tz)->setTimezone('UTC')->format('Y-m-d H:i:s'),
                    'end_at' => !empty($occ['end_at']) ? \Illuminate\Support\Carbon::parse($occ['end_at'], $tz)->setTimezone('UTC')->format('Y-m-d H:i:s') : null,
                    'all_day' => $occ['all_day'] ?? false,
                ]);
            }
        }

        \App\Modules\Operations\Models\ActionHistory::create([
            'tenant_id' => $tenantId,
            'action_id' => $action->id,
            'user_id' => auth()->id(),
            'action_type' => 'created',
            'description' => 'Ação criada',
        ]);

        return redirect()->route('actions.show', $action)->with('success', 'Ação criada com sucesso.');
    }

    public function show(Action $action)
    {
        Gate::authorize('view', $action);

        $action->load(['organizationUnit', 'responsible', 'participants', 'attachments', 'process', 'histories.user', 'occurrences']);

        return Inertia::render('Operations/Actions/Show', [
            'action' => $action,
            'canEdit' => Gate::allows('update', $action),
            'canDelete' => Gate::allows('delete', $action),
        ]);
    }

    public function edit(Action $action)
    {
        Gate::authorize('update', $action);

        $tenantId = app(TenantContext::class)->getTenant()->id;
        $membership = app(TenantContext::class)->getMembership();
        $scope = app(\App\Modules\Tenancy\Services\OrganizationScope::class);

        $manageableUnitIds = $scope->getManageableUnitIds($membership);
        $units = OrganizationUnit::whereIn('id', $manageableUnitIds)->get();
        $units = collect($this->formatUnitsHierarchically($units));

        $users = User::whereHas('memberships', function ($q) use ($tenantId, $manageableUnitIds) {
            $q->where('tenant_id', $tenantId)
              ->where('status', 'active')
              ->where(function ($sub) use ($manageableUnitIds) {
                  $sub->whereIn('organization_unit_id', $manageableUnitIds)
                      ->orWhereNull('organization_unit_id');
              });
        })->get(['id', 'name']);

        $action->load('participants', 'occurrences');

        return Inertia::render('Operations/Actions/Edit', [
            'action' => $action,
            'units' => $units,
            'users' => $users,
        ]);
    }

    public function update(Request $request, Action $action)
    {
        Gate::authorize('update', $action);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'organization_unit_id' => 'required|exists:organization_units,id',
            'user_id' => 'nullable|exists:users,id',
            'priority' => 'required|in:low,medium,high',
            'due_date' => 'nullable|date',
            'status' => 'required|in:open,in_progress,completed',
            'participants' => 'nullable|array',
            'participants.*' => 'exists:users,id',
            'occurrences' => 'nullable|array',
            'occurrences.*.id' => 'nullable|integer',
            'occurrences.*.start_at' => 'required_with:occurrences|date',
            'occurrences.*.end_at' => 'nullable|date|after_or_equal:occurrences.*.start_at',
            'occurrences.*.all_day' => 'boolean',
        ]);

        $completedAt = $action->completed_at;
        if ($validated['status'] === 'completed' && $action->status !== 'completed') {
            $completedAt = now(app(\App\Modules\Tenancy\Context\TenantContext::class)->getTenant()?->timezone ?? 'America/Sao_Paulo');
        } elseif ($validated['status'] !== 'completed') {
            $completedAt = null;
        }

        $tz = app(\App\Modules\Tenancy\Context\TenantContext::class)->getTenant()?->timezone ?? 'America/Sao_Paulo';
        $dueDate = !empty($validated['due_date']) ? $validated['due_date'] : null;

        $action->update([
            'organization_unit_id' => $validated['organization_unit_id'],
            'user_id' => $validated['user_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'priority' => $validated['priority'],
            'due_date' => $dueDate,
            'status' => $validated['status'],
            'completed_at' => $completedAt,
        ]);

        if (isset($validated['participants'])) {
            $action->participants()->sync($validated['participants']);
        } else {
            $action->participants()->sync([]);
        }

        // Replace all occurrences (simple sync)
        $action->occurrences()->delete();
        if (!empty($validated['occurrences'])) {
            foreach ($validated['occurrences'] as $occ) {
                $action->occurrences()->create([
                    'start_at' => \Illuminate\Support\Carbon::parse($occ['start_at'], $tz)->setTimezone('UTC')->format('Y-m-d H:i:s'),
                    'end_at' => !empty($occ['end_at']) ? \Illuminate\Support\Carbon::parse($occ['end_at'], $tz)->setTimezone('UTC')->format('Y-m-d H:i:s') : null,
                    'all_day' => $occ['all_day'] ?? false,
                ]);
            }
        }

        \App\Modules\Operations\Models\ActionHistory::create([
            'tenant_id' => app(\App\Modules\Tenancy\Context\TenantContext::class)->getTenant()->id,
            'action_id' => $action->id,
            'user_id' => auth()->id(),
            'action_type' => 'updated',
            'description' => 'Ação atualizada' . ($completedAt ? ' e concluída' : ''),
        ]);

        return redirect()->route('actions.show', $action)->with('success', 'Ação atualizada com sucesso.');
    }

    public function updateStatus(Request $request, Action $action)
    {
        Gate::authorize('update', $action);

        $validated = $request->validate([
            'status' => 'required|in:open,in_progress,completed',
        ]);

        $oldStatus = $action->status;
        if ($oldStatus === $validated['status']) {
            return redirect()->back();
        }

        $completedAt = $action->completed_at;
        if ($validated['status'] === 'completed') {
            $completedAt = now(app(\App\Modules\Tenancy\Context\TenantContext::class)->getTenant()?->timezone ?? 'America/Sao_Paulo');
        } elseif ($oldStatus === 'completed' && $validated['status'] !== 'completed') {
            $completedAt = null;
        }

        $action->update([
            'status' => $validated['status'],
            'completed_at' => $completedAt,
        ]);

        $statusLabels = [
            'open' => 'Pendente',
            'in_progress' => 'Em Andamento',
            'completed' => 'Concluída'
        ];

        \App\Modules\Operations\Models\ActionHistory::create([
            'tenant_id' => app(\App\Modules\Tenancy\Context\TenantContext::class)->getTenant()->id,
            'action_id' => $action->id,
            'user_id' => auth()->id(),
            'action_type' => 'status_changed',
            'description' => "Status alterado: {$statusLabels[$oldStatus]} → {$statusLabels[$validated['status']]}",
        ]);

        return redirect()->back()->with('success', 'Status da ação atualizado.');
    }

    public function destroy(Action $action)
    {
        Gate::authorize('delete', $action);
        $action->delete();

        return redirect()->route('actions.index')->with('success', 'Ação excluída com sucesso.');
    }

    protected function formatUnitsHierarchically($units, $parentId = null, $prefix = ''): array
    {
        $result = [];
        foreach ($units->where('parent_id', $parentId) as $unit) {
            $clone = clone $unit;
            $clone->name = $prefix . $clone->name;
            $result[] = $clone;
            $result = array_merge($result, $this->formatUnitsHierarchically($units, $clone->id, $prefix . '── '));
        }
        return $result;
    }
}