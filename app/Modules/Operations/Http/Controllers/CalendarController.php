<?php

namespace App\Modules\Operations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Operations\Models\Action;
use App\Modules\Operations\Models\ActionOccurrence;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tenancy\Services\OrganizationScope;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Carbon;

class CalendarController extends Controller
{
    public function index(Request $request, TenantContext $context)
    {
        $tenant = $context->getTenant();
        if (!$tenant) {
            abort(403, 'Tenant required');
        }

        // Must have view permissions for actions
        if (\Illuminate\Support\Facades\Gate::denies('viewAny', Action::class)) {
            abort(403);
        }

        return Inertia::render('Operations/Calendar/Index');
    }

    public function events(Request $request, TenantContext $context, OrganizationScope $scope)
    {
        $tenant = $context->getTenant();
        if (!$tenant) {
            return response()->json([]);
        }

        if (\Illuminate\Support\Facades\Gate::denies('viewAny', Action::class)) {
            return response()->json([], 403);
        }

        $startStr = $request->query('start');
        $endStr = $request->query('end');

        if (!$startStr || !$endStr) {
            return response()->json([]);
        }

        $tz = $tenant->timezone ?? config('app.timezone', 'America/Sao_Paulo');

        // fullcalendar usually sends ISO8601 UTC dates (e.g., 2026-07-26T00:00:00Z) or local depending on config.
        // We parse them directly.
        $start = Carbon::parse($startStr);
        $end = Carbon::parse($endStr);

        $status = $request->query('status');
        $priority = $request->query('priority');
        $unitId = $request->query('organization_unit_id');
        $userId = $request->query('user_id');

        $occurrences = ActionOccurrence::with(['action' => function ($q) {
                $q->select('id', 'title', 'status', 'priority', 'organization_unit_id', 'user_id', 'due_date');
            }, 'action.organizationUnit' => function ($q) {
                $q->select('id', 'name');
            }, 'action.responsible' => function ($q) {
                $q->select('id', 'name');
            }])
            ->whereHas('action', function ($q) use ($tenant) {
                $q->where('tenant_id', $tenant->id);
            })
            ->whereHas('action', function ($q) use ($status, $priority, $unitId, $userId) {
                if ($status) {
                    $q->where('status', $status);
                }
                if ($priority) {
                    $q->where('priority', $priority);
                }
                if ($unitId) {
                    $q->where('organization_unit_id', $unitId);
                }
                if ($userId) {
                    $q->where('user_id', $userId);
                }
            })
            ->where(function ($q) use ($start, $end) {
                // Event starts before range ends, and ends after range starts (intersect)
                $q->where(function ($sub) use ($start, $end) {
                    $sub->where('start_at', '<', $end)
                        ->where(function ($endSub) use ($start) {
                            $endSub->whereNull('end_at')
                                   ->orWhere('end_at', '>', $start);
                        });
                });
            })
            ->get();

        $events = $occurrences->map(function ($occ) {
            $colorMap = [
                'open' => '#eab308', // yellow-500
                'in_progress' => '#3b82f6', // blue-500
                'completed' => '#22c55e', // green-500
            ];
            
            $color = $colorMap[$occ->action->status] ?? '#6b7280';
            
            // Check overdue
            if ($occ->action->status !== 'completed' && $occ->action->due_date) {
                if (Carbon::parse($occ->action->due_date)->endOfDay()->isPast()) {
                    $color = '#ef4444'; // red-500
                }
            }

            return [
                'id' => $occ->id,
                'action_id' => $occ->action->id,
                'title' => $occ->action->title,
                'start' => $occ->start_at->toISOString(),
                'end' => $occ->end_at ? $occ->end_at->toISOString() : null,
                'allDay' => (bool) $occ->all_day,
                'color' => $color,
                'extendedProps' => [
                    'status' => $occ->action->status,
                    'priority' => $occ->action->priority,
                    'unit' => $occ->action->organizationUnit?->name,
                    'responsible' => $occ->action->responsible?->name,
                ]
            ];
        });

        return response()->json($events);
    }
}
