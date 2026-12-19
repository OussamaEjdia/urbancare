<?php

namespace App\Http\Controllers\Agent;

use App\Enums\ReportImageType;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Report\ResolveReportRequest;
use App\Http\Requests\Report\StoreCommentRequest;
use App\Http\Requests\Report\UploadResolutionImagesRequest;
use App\Models\Category;
use App\Models\City;
use App\Models\Neighborhood;
use App\Models\Report;
use App\Models\SystemSetting;
use App\Services\ReportStorageService;
use App\Services\ReportWorkflowService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportWorkflowService $workflowService,
        private readonly ReportStorageService $storageService,
    ) {}

    public function index(Request $request): View
    {
        $agent = $request->user();
        $filters = $request->only(['search', 'status', 'category_id', 'city_id', 'neighborhood_id', 'date_from', 'date_to', 'assignment']);
        $canClaimDepartmentReports = SystemSetting::isEnabled('allow_department_claim') && $agent->department_id !== null;

        if (! $canClaimDepartmentReports && ($filters['assignment'] ?? null) === 'department') {
            $filters['assignment'] = 'mine';
        }

        $query = Report::query()
            ->with(['category', 'neighborhood.city', 'department', 'assignedAgent'])
            ->where(function (Builder $q) use ($agent, $filters, $canClaimDepartmentReports) {
                if (($filters['assignment'] ?? '') === 'mine') {
                    $q->where('assigned_agent_id', $agent->id);
                } elseif (($filters['assignment'] ?? '') === 'department' && $canClaimDepartmentReports && $agent->department_id) {
                    $q->whereNull('assigned_agent_id')->where('department_id', $agent->department_id);
                } else {
                    $q->where('assigned_agent_id', $agent->id);
                    if ($canClaimDepartmentReports && $agent->department_id) {
                        $q->orWhere(function (Builder $dq) use ($agent) {
                            $dq->whereNull('assigned_agent_id')
                                ->where('department_id', $agent->department_id);
                        });
                    }
                }
            })
            ->filter($filters);

        $reports = $query->latest()->paginate(12)->withQueryString();
        $categories = Category::query()->active()->get();
        $cities = City::query()->active()->orderBy('name')->get();
        $neighborhoods = Neighborhood::query()->active()->with('city')->orderBy('name')->get();
        $statuses = [
            ReportStatus::VALIDATED,
            ReportStatus::IN_PROGRESS,
            ReportStatus::RESOLVED,
            ReportStatus::REJECTED,
        ];

        return view('agent.reports.index', compact(
            'reports',
            'categories',
            'cities',
            'neighborhoods',
            'statuses',
            'filters',
            'canClaimDepartmentReports'
        ));
    }

    public function history(Request $request): View
    {
        $agent = $request->user();

        $reports = Report::query()
            ->where(function (Builder $q) use ($agent) {
                $q->where('resolved_by_id', $agent->id)
                    ->orWhere(function (Builder $sub) use ($agent) {
                        $sub->where('assigned_agent_id', $agent->id)
                            ->whereIn('status', [ReportStatus::RESOLVED->value, ReportStatus::REJECTED->value]);
                    });
            })
            ->with(['category', 'neighborhood.city', 'resolutionImages'])
            ->latest('resolved_at')
            ->latest()
            ->paginate(12);

        return view('agent.reports.history', compact('reports'));
    }

    public function show(Request $request, Report $report): View
    {
        $agent = $request->user();

        if (! $agent->can('viewInternalNotes', $report) && $report->assigned_agent_id !== $agent->id) {
            abort(403, 'Ce signalement n’est pas affecté à votre périmètre d’intervention.');
        }

        $report->load([
            'category',
            'neighborhood.city',
            'department',
            'assignedAgent',
            'resolvedBy',
            'initialImages',
            'resolutionImages',
            'publicComments.user',
            'internalComments.user',
            'statusHistories.changer',
            'assignments.department',
            'assignments.agent',
            'assignments.assignedBy',
        ]);

        return view('agent.reports.show', compact('report'));
    }

    public function start(Request $request, Report $report): RedirectResponse
    {
        Gate::authorize('startProgress', $report);

        $validated = $request->validate([
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->workflowService->startProgress($report, $request->user(), $validated['comment'] ?? null);

        return back()->with('success', 'L’intervention a bien été démarrée (statut : En cours).');
    }

    public function uploadResolutionImages(UploadResolutionImagesRequest $request, Report $report): RedirectResponse
    {
        $stored = $this->storageService->storeImages(
            $report,
            $request->user(),
            $request->file('resolution_images', []),
            ReportImageType::RESOLUTION
        );

        return back()->with('success', count($stored).' photo(s) de résolution ajoutée(s) avec succès.');
    }

    public function resolve(ResolveReportRequest $request, Report $report): RedirectResponse
    {
        $this->workflowService->resolveReport(
            $report,
            $request->user(),
            $request->file('resolution_images', []),
            $request->validated('resolution_note'),
            $request->boolean('resolution_confirmed')
        );

        return back()->with('success', 'Signalement marqué comme résolu ! Le déclarant a été automatiquement notifié.');
    }

    public function storeComment(StoreCommentRequest $request, Report $report): RedirectResponse
    {
        $isInternal = $request->boolean('is_internal');

        $this->workflowService->addComment(
            $report,
            $request->user(),
            $request->validated('content'),
            $isInternal,
            $request->validated('submission_token')
        );

        return back()->with('success', $isInternal ? 'Note interne enregistrée.' : 'Commentaire public ajouté.');
    }
}
