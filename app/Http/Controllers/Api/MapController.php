<?php

namespace App\Http\Controllers\Api;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Neighborhood;
use App\Models\Report;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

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
            ->with([
                'category',
                'neighborhood.city',
                'initialImages' => fn ($images) => $images->select(['id', 'report_id', 'is_public'])
                    ->when($scope === 'public', fn ($q) => $q->where('is_public', true))
                    ->orderBy('id')->limit(1),
            ])
            ->filter($filters);

        $query->whereBetween('latitude', [(float) $request->query('south', -90), (float) $request->query('north', 90)])
            ->whereBetween('longitude', [(float) $request->query('west', -180), (float) $request->query('east', 180)]);

        if ($scope === 'public') {
            $query->publicVisible();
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
                    'description' => Str::limit(Str::squish($report->description), 125, preserveWords: true),
                    'photo_url' => $photo && Gate::allows('viewImage', $photo)
                        ? route('reports.images.show', $photo, absolute: false)
                        : null,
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
}
