<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Neighborhood;
use App\Models\Report;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MapController extends Controller
{
    public function reports(Request $request): JsonResponse
    {
        $request->validate([
            'south' => ['sometimes', 'numeric', 'between:-90,90'],
            'west' => ['sometimes', 'numeric', 'between:-180,180'],
            'north' => ['sometimes', 'numeric', 'between:-90,90'],
            'east' => ['sometimes', 'numeric', 'between:-180,180'],
        ]);

        $scope = (string) $request->query('scope', 'public');
        $user = $request->user();

        if ($scope === 'admin') {
            if (! $user || ! $user->isAdmin()) {
                abort(403, 'Accès réservé aux administrateurs.');
            }
        } elseif ($scope === 'agent') {
            if (! $user || ! $user->isAgent()) {
                abort(403, 'Accès réservé aux agents municipaux.');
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
        ]);

        $query = Report::query()
            ->with(['category', 'neighborhood.city'])
            ->filter($filters);

        if ($request->filled(['south', 'west', 'north', 'east'])) {
            $query->whereBetween('latitude', [(float) $request->query('south'), (float) $request->query('north')])
                ->whereBetween('longitude', [(float) $request->query('west'), (float) $request->query('east')]);
        }

        if ($scope === 'public') {
            $query->publicVisible();
        } elseif ($scope === 'agent') {
            $canClaimDepartmentReports = SystemSetting::isEnabled('allow_department_claim');
            $query->where(function ($q) use ($user, $canClaimDepartmentReports) {
                $q->where('assigned_agent_id', $user->id);
                if ($canClaimDepartmentReports && $user->department_id) {
                    $q->orWhere(function ($dq) use ($user) {
                        $dq->whereNull('assigned_agent_id')
                            ->where('department_id', $user->department_id);
                    });
                }
            });
        }

        $count = (clone $query)->count();
        $reports = $query
            ->latest()
            ->limit(300)
            ->get()
            ->map(function (Report $report) use ($scope) {
                $detailUrl = match ($scope) {
                    'admin' => route('admin.reports.show', $report),
                    'agent' => route('agent.reports.show', $report),
                    default => route('public.reports.show', $report),
                };

                return [
                    'id' => $report->id,
                    'reference' => $report->reference,
                    'title' => $report->title,
                    'status' => $report->status->value,
                    'status_label' => $report->status->label(),
                    'status_color' => $report->status->color(),
                    'category_name' => $report->category?->name ?? 'Autre',
                    'category_color' => $report->category?->color ?? '#087F8C',
                    'city_name' => $report->neighborhood?->city?->name,
                    'neighborhood_name' => $report->neighborhood?->name,
                    'address' => $report->address,
                    'latitude' => (float) $report->latitude,
                    'longitude' => (float) $report->longitude,
                    'created_at' => $report->created_at?->format('d/m/Y H:i'),
                    'detail_url' => $detailUrl,
                    'is_demo' => (bool) $report->is_demo,
                ];
            })
            ->values();

        return response()->json([
            'count' => $count,
            'displayed_count' => $reports->count(),
            'truncated' => $count > $reports->count(),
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
}
