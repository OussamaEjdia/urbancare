<?php

namespace App\Http\Controllers\Api;

use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Neighborhood;
use App\Models\Report;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class MapController extends Controller
{
    /**
     * Return privacy-preserving historical recurrence signals for administrators.
     * This deliberately does not call an external AI service or use reporter data.
     */
    public function predictions(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->is_active && $user->isAdmin(), 403, __('Accès réservé aux administrateurs.'));

        $request->validate([
            'south' => ['sometimes', 'numeric', 'between:-90,90'],
            'west' => ['sometimes', 'numeric', 'between:-180,180'],
            'north' => ['sometimes', 'numeric', 'between:-90,90'],
            'east' => ['sometimes', 'numeric', 'between:-180,180'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);

        $bounds = collect(['south', 'west', 'north', 'east'])->map(fn ($key) => $request->query($key));
        if ($bounds->filter(fn ($value) => $value !== null)->isNotEmpty() && $bounds->contains(null)) {
            abort(422, __('Les quatre limites de la carte sont requises ensemble.'));
        }
        if ($request->filled('south') && ((float) $request->query('south') > (float) $request->query('north')
            || (float) $request->query('west') > (float) $request->query('east'))) {
            abort(422, __('Les limites géographiques sont invalides.'));
        }

        $monthExpression = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', reports.created_at)"
            : "DATE_FORMAT(reports.created_at, '%Y-%m')";
        $from = now()->subDays(365)->startOfDay();
        $to = now();
        $recentFrom = now()->subDays(90)->startOfDay();
        $history = DB::table('reports')
            ->join('categories', 'categories.id', '=', 'reports.category_id')
            ->where('reports.is_demo', false)
            ->whereIn('reports.status', array_map(fn (ReportStatus $status) => $status->value, ReportStatus::publicVisible()))
            ->whereBetween('reports.created_at', [$from, $to])
            ->whereNotNull('reports.latitude')
            ->whereNotNull('reports.longitude')
            ->when($request->filled('category_id'), fn ($query) => $query->where('reports.category_id', $request->integer('category_id')))
            ->when($request->filled('south'), fn ($query) => $query
                ->whereBetween('reports.latitude', [(float) $request->query('south'), (float) $request->query('north')])
                ->whereBetween('reports.longitude', [(float) $request->query('west'), (float) $request->query('east')]))
            ->selectRaw("ROUND(reports.latitude, 2) as latitude_cell, ROUND(reports.longitude, 2) as longitude_cell, reports.category_id, categories.name as category_name, {$monthExpression} as report_month, COUNT(*) as report_count, SUM(CASE WHEN reports.created_at >= ? THEN 1 ELSE 0 END) as recent_report_count", [$recentFrom])
            ->groupByRaw("ROUND(reports.latitude, 2), ROUND(reports.longitude, 2), reports.category_id, categories.name, {$monthExpression}")
            ->get();

        $cells = $history->groupBy(fn ($row) => implode('|', [$row->latitude_cell, $row->longitude_cell, $row->category_id]));
        $evidenceCells = 0;
        $signals = $cells->map(function ($months) use (&$evidenceCells) {
            $first = $months->first();
            $total = (int) $months->sum('report_count');
            $activeMonths = $months->count();
            $recent = (int) $months->sum('recent_report_count');

            if ($total < 4 || $activeMonths < 3) {
                return null;
            }
            $evidenceCells++;
            if ($recent < 1) return null;

            $level = $total >= 8 && $activeMonths >= 5 && $recent >= 3 ? 'elevated'
                : ($total >= 5 && $activeMonths >= 4 && $recent >= 2 ? 'moderate' : 'watch');

            return [
                'latitude' => (float) $first->latitude_cell,
                'longitude' => (float) $first->longitude_cell,
                'category_id' => (int) $first->category_id,
                'category_name' => $first->category_name,
                'historical_reports' => $total,
                'active_months' => $activeMonths,
                'reports_last_90_days' => $recent,
                'level' => $level,
            ];
        })->filter()->values();

        return response()->json([
            'status' => $signals->isNotEmpty() ? 'ready' : ($evidenceCells ? 'no_recent_signal' : 'insufficient_history'),
            'method' => __('Signal statistique de récurrence par cellule géographique arrondie (~1 km) et catégorie; aucune donnée personnelle utilisée.'),
            'history_from' => $from->toDateString(),
            'history_to' => $to->toDateString(),
            'projection_days' => 90,
            'minimum_evidence' => ['reports' => 4, 'distinct_months' => 3, 'reports_last_90_days' => 1],
            'is_ai_model' => false,
            'predictions' => $signals,
        ]);
    }

    /** Return only active tasks assigned to the authenticated agent for visit ordering. */
    public function agentRouteStops(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->is_active && $user->isAgent(), 403, __('Accès réservé aux agents municipaux.'));

        $stops = Report::query()
            ->with('category:id,name')
            ->where('assigned_agent_id', $user->id)
            ->whereIn('status', array_map(fn (ReportStatus $status) => $status->value, ReportStatus::agentQueue()))
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")
            ->orderBy('created_at')
            ->get()
            ->map(fn (Report $report) => [
                'id' => $report->id,
                'reference' => $report->reference,
                'title' => $report->title,
                'status' => $report->status->value,
                'status_label' => $report->status->label(),
                'priority' => $report->priority?->value ?? ReportPriority::NORMAL->value,
                'priority_label' => $report->priority?->label() ?? ReportPriority::NORMAL->label(),
                'created_at' => $report->created_at?->toIso8601String(),
                'category_name' => $report->category?->name,
                'latitude' => (float) $report->latitude,
                'longitude' => (float) $report->longitude,
                'address' => $report->address,
                'detail_url' => route('agent.reports.show', $report, absolute: false),
            ])
            ->values();

        return response()->json(['count' => $stops->count(), 'stops' => $stops]);
    }

    public function reports(Request $request): JsonResponse
    {
        $request->validate([
            'south' => ['sometimes', 'numeric', 'between:-90,90'],
            'west' => ['sometimes', 'numeric', 'between:-180,180'],
            'north' => ['sometimes', 'numeric', 'between:-90,90'],
            'east' => ['sometimes', 'numeric', 'between:-180,180'],
            'priority' => ['sometimes', 'nullable', 'in:low,normal,high,urgent'],
            'assigned_agent_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'date_from' => ['sometimes', 'nullable', 'date'],
            'date_to' => ['sometimes', 'nullable', 'date'],
        ]);

        $scope = (string) $request->query('scope', 'public');
        $user = $request->user();

        if ($scope === 'admin') {
            if (! $user || ! $user->is_active || ! $user->isAdmin()) {
                abort(403, __('Accès réservé aux administrateurs.'));
            }
        } elseif ($scope === 'agent') {
            if (! $user || ! $user->is_active || ! $user->isAgent()) {
                abort(403, __('Accès réservé aux agents municipaux.'));
            }
        } elseif ($scope === 'citizen') {
            if (! $user || ! $user->is_active || ! $user->isDeclarant()) {
                abort(403, __('Accès réservé aux citoyens connectés.'));
            }
        } else {
            $scope = 'public';
        }

        $filters = $request->only([
            'search',
            'status',
            'category_id',
            'city_id',
            'neighborhood_id',
            'department_id',
            'date_from',
            'date_to',
            'priority',
            ...($scope === 'admin' ? ['assigned_agent_id'] : []),
        ]);

        $query = Report::query()
            ->with([
                'category',
                'neighborhood.city',
                'initialImages' => fn ($images) => $images->select(['id', 'report_id', 'is_public'])
                    ->when($scope === 'public', fn ($q) => $q->where('is_public', true))
                    ->orderBy('id')->limit(1),
            ])
            ->when($scope !== 'public', fn ($q) => $q->with('assignedAgent:id,name'))
            ->filter($filters);

        $query->whereBetween('latitude', [(float) $request->query('south', -90), (float) $request->query('north', 90)])
            ->whereBetween('longitude', [(float) $request->query('west', -180), (float) $request->query('east', 180)]);

        if ($scope === 'public') {
            $query->publicVisible();
        } elseif ($scope === 'citizen') {
            $query->where('reporter_id', $user->id);
        } elseif ($scope === 'agent') {
            $canClaimDepartmentReports = SystemSetting::isEnabled('allow_department_claim');
            $query->whereIn('status', ReportStatus::agentQueue())->where(function ($q) use ($user, $canClaimDepartmentReports) {
                $q->where('assigned_agent_id', $user->id);
                if ($canClaimDepartmentReports && $user->department_id) {
                    $q->orWhere(function ($dq) use ($user) {
                        $dq->whereNull('assigned_agent_id')
                            ->where('department_id', $user->department_id);
                    });
                }
            });
        }

        $reports = $query
            ->latest()
            ->get()
            ->map(function (Report $report) use ($scope) {
                $detailUrl = match ($scope) {
                    'admin' => route('admin.reports.show', $report),
                    'agent' => route('agent.reports.show', $report),
                    'citizen' => route('citizen.reports.show', $report),
                    default => route('public.reports.show', $report),
                };

                $photo = $report->initialImages->first();
                $photo?->setRelation('report', $report);

                return [
                    'id' => $report->id,
                    'reference' => $report->reference,
                    'title' => $report->title,
                    'status' => $report->status->value,
                    'status_label' => $report->status->label(),
                    'status_color' => $report->status->color(),
                    'category_name' => $report->category?->name,
                    'category_color' => $report->category?->color ?? '#087F8C',
                    'category_icon' => $report->category?->icon,
                    'description' => Str::limit(Str::squish($report->description), 125, preserveWords: true),
                    'priority' => $report->priority?->value ?? ReportPriority::NORMAL->value,
                    'priority_label' => $report->priority?->label() ?? ReportPriority::NORMAL->label(),
                    'photo_url' => $photo && Gate::allows('viewImage', $photo)
                        ? route('reports.images.show', $photo, absolute: false)
                        : null,
                    'city_name' => $report->neighborhood?->city?->name,
                    'neighborhood_name' => $report->neighborhood?->name,
                    'address' => $report->address,
                    'latitude' => (float) $report->latitude,
                    'longitude' => (float) $report->longitude,
                    'created_at' => $report->created_at?->format('d/m/Y H:i'),
                    'created_at_iso' => $report->created_at?->toIso8601String(),
                    'updated_at_iso' => $report->updated_at?->toIso8601String(),
                    'assigned_agent_name' => $scope !== 'public' ? $report->assignedAgent?->name : null,
                    'detail_url' => $detailUrl,
                    'is_demo' => (bool) $report->is_demo,
                ];
            })
            ->values();

        return response()->json([
            'count' => $reports->count(),
            'displayed_count' => $reports->count(),
            'truncated' => false,
            'reports' => $reports,
        ]);
    }

    public function neighborhoods(Request $request): JsonResponse
    {
        $cityId = $request->integer('city_id');

        $neighborhoods = Neighborhood::query()
            ->active()
            ->when($cityId > 0, fn ($q) => $q->where('city_id', $cityId))
            ->orderBy('name')
            ->get(['id', 'city_id', 'name', 'latitude', 'longitude']);

        return response()->json([
            'neighborhoods' => $neighborhoods,
        ]);
    }

    public function report(Request $request, Report $report): JsonResponse
    {
        $scope = (string) $request->query('scope', 'public');
        $user = $request->user();

        if ($scope === 'admin') {
            abort_unless($user && $user->is_active && $user->isAdmin(), 403, __('Accès réservé aux administrateurs.'));
        } elseif ($scope === 'agent') {
            abort_unless($user && $user->is_active && $user->isAgent(), 403, __('Accès réservé aux agents municipaux.'));
            $canClaim = SystemSetting::isEnabled('allow_department_claim');
            $assignedToAgent = $report->assigned_agent_id === $user->id;
            $claimable = $canClaim && $user->department_id
                && $report->assigned_agent_id === null
                && $report->department_id === $user->department_id
                && in_array($report->status, ReportStatus::agentQueue(), true);
            abort_unless($assignedToAgent || $claimable, 403);
        } elseif ($scope === 'citizen') {
            abort_unless($user && $user->is_active && $user->isDeclarant() && $report->reporter_id === $user->id, 403);
        } else {
            $scope = 'public';
            abort_unless($report->isPubliclyVisible(), 404);
        }

        $report->loadMissing(['category', 'neighborhood.city', 'initialImages' => fn ($images) => $images
            ->when($scope === 'public', fn ($q) => $q->where('is_public', true))
            ->orderBy('id')->limit(1)]);
        if ($scope !== 'public') {
            $report->loadMissing('assignedAgent:id,name');
        }
        $photo = $report->initialImages->first();
        $photo?->setRelation('report', $report);

        $detailUrl = match ($scope) {
            'admin' => route('admin.reports.show', $report),
            'agent' => route('agent.reports.show', $report),
            'citizen' => route('citizen.reports.show', $report),
            default => route('public.reports.show', $report),
        };

        return response()->json([
            'report' => [
                'id' => $report->id,
                'reference' => $report->reference,
                'title' => $report->title,
                'description' => $report->description,
                'status' => $report->status->value,
                'status_label' => $report->status->label(),
                'status_color' => $report->status->color(),
                'priority' => $report->priority?->value ?? ReportPriority::NORMAL->value,
                'priority_label' => $report->priority?->label() ?? ReportPriority::NORMAL->label(),
                'category_name' => $report->category?->name,
                'category_icon' => $report->category?->icon,
                'category_color' => $report->category?->color ?? '#087F8C',
                'photo_url' => $photo && Gate::allows('viewImage', $photo)
                    ? route('reports.images.show', $photo, absolute: false)
                    : null,
                'city_name' => $report->neighborhood?->city?->name,
                'neighborhood_name' => $report->neighborhood?->name,
                'address' => $report->address,
                'latitude' => (float) $report->latitude,
                'longitude' => (float) $report->longitude,
                'created_at' => $report->created_at?->format('d/m/Y H:i'),
                'created_at_iso' => $report->created_at?->toIso8601String(),
                'updated_at_iso' => $report->updated_at?->toIso8601String(),
                'assigned_agent_name' => $scope !== 'public' ? $report->assignedAgent?->name : null,
                'detail_url' => $detailUrl,
            ],
        ]);
    }

    public function neighborhoodAnalytics(Request $request, Neighborhood $neighborhood): JsonResponse
    {
        abort_unless($neighborhood->is_active, 404);
        $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:120'],
            'status' => ['sometimes', 'nullable', 'in:'.implode(',', array_map(fn (ReportStatus $status) => $status->value, ReportStatus::cases()))],
            'category_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'city_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'priority' => ['sometimes', 'nullable', 'in:low,normal,high,urgent'],
            'assigned_agent_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'date_from' => ['sometimes', 'nullable', 'date'],
            'date_to' => ['sometimes', 'nullable', 'date'],
        ]);
        $scope = (string) $request->query('scope', 'public');
        $user = $request->user();

        if ($scope === 'admin') {
            abort_unless($user && $user->is_active && $user->isAdmin(), 403);
        } elseif ($scope === 'agent') {
            abort_unless($user && $user->is_active && $user->isAgent(), 403);
        } elseif ($scope === 'citizen') {
            abort_unless($user && $user->is_active && $user->isDeclarant(), 403);
        } else {
            $scope = 'public';
        }

        $filters = $request->only(['search', 'status', 'category_id', 'city_id', 'priority', 'date_from', 'date_to']);
        if ($scope === 'admin') {
            $filters['assigned_agent_id'] = $request->input('assigned_agent_id');
        }
        $query = $neighborhood->reports()->filter($filters);
        if ($scope === 'public') {
            $query->whereIn('status', array_map(fn (ReportStatus $status) => $status->value, ReportStatus::publicVisible()));
        } elseif ($scope === 'citizen') {
            $query->where('reporter_id', $user->id);
        } elseif ($scope === 'agent') {
            $canClaim = SystemSetting::isEnabled('allow_department_claim');
            $query->whereIn('status', ReportStatus::agentQueue())->where(function ($q) use ($user, $canClaim) {
                $q->where('assigned_agent_id', $user->id);
                if ($canClaim && $user->department_id) {
                    $q->orWhere(fn ($claimable) => $claimable->whereNull('assigned_agent_id')
                        ->where('department_id', $user->department_id));
                }
            });
        }

        $total = (clone $query)->count();
        $resolved = (clone $query)->where('status', ReportStatus::RESOLVED->value)->count();
        $pending = (clone $query)->whereIn('status', [
            ReportStatus::RECEIVED->value,
            ReportStatus::VALIDATED->value,
            ReportStatus::IN_PROGRESS->value,
        ])->count();
        $durations = (clone $query)
            ->where('status', ReportStatus::RESOLVED->value)
            ->whereNotNull('resolved_at')
            ->get(['id', 'created_at', 'resolved_at'])
            ->filter(fn (Report $report) => $report->created_at && $report->resolved_at)
            ->map(fn (Report $report) => $report->created_at->diffInMinutes($report->resolved_at) / 60);
        $byCategory = (clone $query)
            ->select('category_id')
            ->selectRaw('COUNT(*) as report_count')
            ->groupBy('category_id')
            ->with('category:id,name')
            ->get()
            ->map(fn (Report $report) => [
                'name' => $report->category?->name ?? 'Autre',
                'count' => (int) $report->report_count,
            ])
            ->sortByDesc('count')
            ->values();

        return response()->json([
            'neighborhood' => [
                'id' => $neighborhood->id,
                'name' => $neighborhood->name,
                'city_name' => $neighborhood->city()->value('name'),
            ],
            'total' => $total,
            'resolved' => $resolved,
            'pending' => $pending,
            'resolution_rate' => $total ? round(($resolved / $total) * 100, 1) : 0,
            'average_resolution_hours' => $durations->isNotEmpty() ? round($durations->avg(), 1) : null,
            'by_category' => $byCategory,
        ]);
    }
}
