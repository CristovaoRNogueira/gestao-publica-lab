<?php

namespace App\Http\Controllers;

use App\Modules\Operations\Models\Action;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tenancy\Enums\PermissionSlug;
use App\Modules\Tenancy\Services\OrganizationScope;
use App\Modules\Tenancy\Services\TenantResolver;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

class DashboardController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $hasActiveMemberships = $request->user()
            ->memberships()
            ->where('status', \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE)
            ->exists();

        if ($hasActiveMemberships) {
            $resolved = app(TenantResolver::class)->resolve($request->session()->get('tenant_id'), $request->user());
            if ($resolved) {
                app(TenantContext::class)->set($resolved->tenant, $resolved->membership);
            }
            $tenantId = $resolved ? $resolved->tenant->id : null;
            $userId = $request->user()->id;
            $tenantTz = $resolved ? $resolved->tenant->timezone ?? 'America/Sao_Paulo' : 'America/Sao_Paulo';

            $stats = [];
            if ($tenantId) {
                $scope = app(OrganizationScope::class);
                $membership = $resolved->membership;
                $isManager = $membership->hasPermission(PermissionSlug::ORGANIZATION_UNITS_UPDATE->value);
                $isGlobal = $scope->hasGlobalScope($membership);

                // Determine the visible scope for the "personal" dashboard
                // Manager/Global: sees unit + descendants + own
                // Regular member: sees only own (responsible or participant)
                $personalScope = function ($q) use ($isManager, $isGlobal, $scope, $membership, $userId, $tenantId) {
                    if ($isGlobal) {
                        // Global sees everything in tenant (no filter needed beyond tenant_id)
                        $q->where('tenant_id', $tenantId);
                    } elseif ($isManager) {
                        $manageableUnitIds = $scope->getManageableUnitIds($membership);
                        $q->whereIn('organization_unit_id', $manageableUnitIds)
                          ->orWhere('user_id', $userId)
                          ->orWhereHas('participants', fn($p) => $p->where('users.id', $userId));
                    } else {
                        // Regular member: only actions where responsible or participant
                        $q->where('user_id', $userId)
                          ->orWhereHas('participants', fn($p) => $p->where('users.id', $userId));
                    }
                };

                $stats['user'] = [
                    'pendentes' => Action::where('tenant_id', $tenantId)
                        ->where(function ($q) use ($personalScope, $tenantTz) { $personalScope($q); })
                        ->where('status', 'open')->count(),
                    'em_andamento' => Action::where('tenant_id', $tenantId)
                        ->where(function ($q) use ($personalScope, $tenantTz) { $personalScope($q); })
                        ->where('status', 'in_progress')->count(),
                    'atrasadas' => Action::where('tenant_id', $tenantId)
                        ->where(function ($q) use ($personalScope, $tenantTz) { $personalScope($q); })
                        ->whereDate('due_date', '<', now($tenantTz))
                        ->where('status', '!=', 'completed')
                        ->count(),
                    'concluidas' => Action::where('tenant_id', $tenantId)
                        ->where(function ($q) use ($personalScope, $tenantTz) { $personalScope($q); })
                        ->where('status', 'completed')->count(),
                ];

                $stats['user_lists'] = [
                    'hoje' => Action::with(['organizationUnit', 'occurrences' => function($q) use ($tenantTz) {
                            $q->where(function($sub) use ($tenantTz) {
                                $sub->whereDate('start_at', now($tenantTz)->toDateString())
                                    ->orWhere(function($sub2) use ($tenantTz) {
                                        $sub2->whereNotNull('end_at')
                                             ->where('start_at', '<=', now($tenantTz)->endOfDay())
                                             ->where('end_at', '>=', now($tenantTz)->startOfDay());
                                    });
                            })->orderBy('start_at');
                        }])->where('tenant_id', $tenantId)
                        ->where(function ($q) use ($personalScope, $tenantTz) { $personalScope($q); })
                        ->whereHas('occurrences', function($q) use ($tenantTz) {
                            $q->where(function($sub) use ($tenantTz) {
                                $sub->whereDate('start_at', now($tenantTz)->toDateString())
                                    ->orWhere(function($sub2) use ($tenantTz) {
                                        $sub2->whereNotNull('end_at')
                                             ->where('start_at', '<=', now($tenantTz)->endOfDay())
                                             ->where('end_at', '>=', now($tenantTz)->startOfDay());
                                    });
                            });
                        })
                        ->where('status', '!=', 'completed')
                        ->orderBy('priority', 'desc')
                        ->limit(5)->get(),
                    'proximas_atividades' => Action::with(['organizationUnit', 'occurrences' => function($q) use ($tenantTz) {
                            $q->where('start_at', '>', now($tenantTz)->endOfDay())->orderBy('start_at');
                        }])->where('tenant_id', $tenantId)
                        ->where(function ($q) use ($personalScope, $tenantTz) { $personalScope($q); })
                        ->whereHas('occurrences', function($q) use ($tenantTz) {
                            $q->where('start_at', '>', now($tenantTz)->endOfDay());
                        })
                        ->where('status', '!=', 'completed')
                        ->orderBy(
                            \App\Modules\Operations\Models\ActionOccurrence::select('start_at')
                                ->whereColumn('action_occurrences.action_id', 'actions.id')
                                ->where('start_at', '>', now($tenantTz)->endOfDay())
                                ->orderBy('start_at')
                                ->limit(1)
                        )
                        ->limit(5)->get(),
                    'proximos_prazos' => Action::with('organizationUnit')->where('tenant_id', $tenantId)
                        ->where(function ($q) use ($personalScope, $tenantTz) { $personalScope($q); })
                        ->whereDate('due_date', '>', now($tenantTz))
                        ->where('status', '!=', 'completed')
                        ->orderBy('due_date')
                        ->limit(5)->get(),
                    'recentes' => Action::with('organizationUnit')->where('tenant_id', $tenantId)
                        ->where(function ($q) use ($personalScope, $tenantTz) { $personalScope($q); })
                        ->latest()
                        ->limit(5)->get(),
                ];

                // Transversal Calendar for Dashboard widget
                $stats['calendar_transversal'] = \App\Modules\Operations\Models\ActionOccurrence::with(['action' => function ($q) {
                        $q->select('id', 'title', 'status', 'priority', 'organization_unit_id');
                    }, 'action.organizationUnit' => function ($q) {
                        $q->select('id', 'name');
                    }])
                    ->whereHas('action', function ($q) use ($tenantId) {
                        $q->where('tenant_id', $tenantId);
                    })
                    ->where('start_at', '>=', now($tenantTz)->startOfDay())
                    ->orderBy('start_at', 'asc')
                    ->limit(10)
                    ->get()
                    ->map(function ($occ) {
                        return [
                            'id' => $occ->id,
                            'action_id' => $occ->action->id,
                            'title' => $occ->action->title,
                            'start_at' => $occ->start_at,
                            'end_at' => $occ->end_at,
                            'all_day' => $occ->all_day,
                            'status' => $occ->action->status,
                            'unit' => $occ->action->organizationUnit?->name,
                        ];
                    });

                $stats['is_manager'] = $isManager || $isGlobal;

                // Admin Stats (Dashboard da Organização) — only for global scope
                if ($isGlobal) {
                    $stats['admin'] = [
                        'pendentes' => Action::where('tenant_id', $tenantId)->where('status', 'open')->count(),
                        'andamento' => Action::where('tenant_id', $tenantId)->where('status', 'in_progress')->count(),
                        'atrasadas' => Action::where('tenant_id', $tenantId)->whereDate('due_date', '<', now($tenantTz))->where('status', '!=', 'completed')->count(),
                        'concluidas' => Action::where('tenant_id', $tenantId)->where('status', 'completed')->count(),
                    ];

                    $adminUnitId = $request->query('admin_unit');
                    $adminStatus = $request->query('admin_status');
                    $adminPriority = $request->query('admin_priority');
                    $adminResponsible = $request->query('admin_responsible');

                    $stats['admin_filters'] = [
                        'unit' => $adminUnitId,
                        'status' => $adminStatus,
                        'priority' => $adminPriority,
                        'responsible' => $adminResponsible,
                    ];

                    $actionsQuery = Action::with([
                        'organizationUnit' => function($q) { $q->select('id', 'name'); },
                        'responsible' => function($q) { $q->select('id', 'name'); },
                        'occurrences' => function($q) { $q->select('id', 'action_id', 'start_at', 'end_at', 'all_day')->orderBy('start_at'); }
                    ])
                    ->select('id', 'title', 'status', 'priority', 'due_date', 'organization_unit_id', 'user_id', 'tenant_id')
                    ->where('tenant_id', $tenantId);

                    if ($adminUnitId) {
                        $actionsQuery->where('organization_unit_id', $adminUnitId);
                    }
                    if ($adminStatus) {
                        $actionsQuery->where('status', $adminStatus);
                    }
                    if ($adminPriority) {
                        $actionsQuery->where('priority', $adminPriority);
                    }
                    if ($adminResponsible) {
                        $actionsQuery->where('user_id', $adminResponsible);
                    }

                    $stats['admin_actions'] = $actionsQuery->get()->map(function ($action) {
                        return [
                            'id' => $action->id,
                            'title' => $action->title,
                            'status' => $action->status,
                            'priority' => $action->priority,
                            'due_date_local' => $action->due_date_local,
                            'organization_unit' => $action->organizationUnit ? [
                                'id' => $action->organizationUnit->id,
                                'name' => $action->organizationUnit->name
                            ] : null,
                            'responsible' => $action->responsible ? [
                                'id' => $action->responsible->id,
                                'name' => $action->responsible->name
                            ] : null,
                            'occurrences' => $action->occurrences->map(function ($occ) {
                                return [
                                    'start_at' => clone $occ->start_at,
                                    'end_at' => $occ->end_at ? clone $occ->end_at : null,
                                    'all_day' => (bool)$occ->all_day,
                                ];
                            }),
                        ];
                    });

                    $stats['admin_units_list'] = \App\Modules\Tenancy\Models\OrganizationUnit::where('tenant_id', $tenantId)
                        ->where('is_active', true)
                        ->select('id', 'name')
                        ->orderBy('name')
                        ->get();

                    $stats['admin_users_list'] = \App\Modules\Tenancy\Models\Membership::with('user:id,name')
                        ->where('tenant_id', $tenantId)
                        ->where('status', \App\Modules\Tenancy\Models\Membership::STATUS_ACTIVE)
                        ->get()
                        ->map(fn($m) => $m->user)
                        ->filter()
                        ->unique('id')
                        ->values();
                }
            }

            return Inertia::render('Dashboard', ['stats' => $stats]);
        }

        $hasPendingMemberships = $request->user()
            ->memberships()
            ->where('status', \App\Modules\Tenancy\Models\Membership::STATUS_PENDING)
            ->exists();

        if ($hasPendingMemberships) {
            return redirect()->route('pending-approval');
        }

        $hasAnyMemberships = $request->user()->memberships()->exists();

        if ($hasAnyMemberships) {
            return redirect()->route('access-denied');
        }

        return redirect()->route('tenants.create');
    }
}
