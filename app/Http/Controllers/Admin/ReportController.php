<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Report\AssignReportRequest;
use App\Http\Requests\Report\RejectReportRequest;
use App\Http\Requests\Report\ResolveReportRequest;
use App\Http\Requests\Report\StoreCommentRequest;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\City;
use App\Models\Department;
use App\Models\Neighborhood;
use App\Models\Report;
use App\Models\ReportImage;
use App\Models\User;
use App\Services\ReportWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportWorkflowService $workflowService,
    ) {
    }

    public function index(Request $request): View
    {
        $filters = $request->only([
            'search',
            'status',
            'category_id',
            'city_id',
            'neighborhood_id',
            'department_id',
            'assigned_agent_id',
            'date_from',
            'date_to',
            'priority',
        ]);

        $reports = Report::query()
            ->with(['category', 'neighborhood.city', 'department', 'assignedAgent', 'reporter'])
            ->filter($filters)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $categories = Category::query()->active()->get();
        $cities = City::query()->active()->orderBy('name')->get();
        $neighborhoods = Neighborhood::query()->active()->with('city')->orderBy('name')->get();
        $departments = Department::query()->active()->orderBy('name')->get();
        $agents = User::query()->agents()->active()->orderBy('name')->get();
        $statuses = ReportStatus::cases();

        return view('admin.reports.index', compact(
            'reports',
            'categories',
            'cities',
            'neighborhoods',
            'departments',
            'agents',
            'statuses',
            'filters'
        ));
    }

    public function map(Request $request): View
    {
        $categories = Category::query()->active()->get();
        $cities = City::query()->active()->orderBy('name')->get();
        $neighborhoods = Neighborhood::query()->active()->with('city')->orderBy('name')->get();
        $departments = Department::query()->active()->orderBy('name')->get();
        $agents = User::query()->agents()->active()->with('department')->orderBy('name')->get();
        $statuses = ReportStatus::cases();

        return view('admin.reports.map', compact('categories', 'cities', 'neighborhoods', 'departments', 'agents', 'statuses'));
    }

    public function show(Report $report): View
    {
        $report->load([
            'reporter.city',
            'category',
            'neighborhood.city',
            'department',
            'assignedAgent.department',
            'resolvedBy',
            'initialImages',
            'resolutionImages',
            'comments.user',
            'statusHistories.changer',
            'assignments.department',
            'assignments.agent',
            'assignments.assignedBy',
        ]);

        $departments = Department::query()->active()->orderBy('name')->get();
        $agents = User::query()->agents()->active()->with('department')->orderBy('name')->get();

        return view('admin.reports.show', compact('report', 'departments', 'agents'));
    }

    public function validateReport(Request $request, Report $report): RedirectResponse
    {
        Gate::authorize('validateReport', $report);

        $validated = $request->validate([
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'assigned_agent_id' => ['nullable', 'integer', 'exists:users,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->workflowService->validateReport(
            $report,
            $request->user(),
            $validated['department_id'] ?? null,
            $validated['assigned_agent_id'] ?? null,
            $validated['note'] ?? null
        );

        return back()->with('success', __('Le signalement a été validé avec succès et le déclarant a été notifié.'));
    }

    public function reject(RejectReportRequest $request, Report $report): RedirectResponse
    {
        $this->workflowService->rejectReport(
            $report,
            $request->user(),
            $request->validated('rejection_reason')
        );

        return back()->with('success', __('Le signalement a été rejeté et le motif a été transmis au déclarant.'));
    }

    public function assign(AssignReportRequest $request, Report $report): RedirectResponse
    {
        $validated = $request->validated();

        $this->workflowService->assignReport(
            $report,
            $request->user(),
            isset($validated['department_id']) ? (int) $validated['department_id'] : null,
            isset($validated['assigned_agent_id']) ? (int) $validated['assigned_agent_id'] : null,
            $validated['note'] ?? null
        );

        return back()->with('success', __('L’affectation a été enregistrée dans l’historique.'));
    }

    public function start(Request $request, Report $report): RedirectResponse
    {
        Gate::authorize('startProgress', $report);

        $validated = $request->validate([
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->workflowService->startProgress($report, $request->user(), $validated['comment'] ?? null);

        return back()->with('success', __('Le signalement est passé au statut « En cours ».'));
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

        return back()->with('success', __('Signalement résolu avec succès. Le déclarant a été notifié automatiquement.'));
    }

    public function photoVisibility(Request $request, Report $report, ReportImage $reportImage): RedirectResponse
    {
        abort_unless($reportImage->report_id === $report->id, 404);
        $request->validate(['is_public' => ['required', 'boolean']]);
        $isPublic = $request->boolean('is_public');
        abort_if($isPublic && $report->status === ReportStatus::REJECTED, 403);

        $reportImage->update(['is_public' => $isPublic]);
        AuditLog::record('report.photo_visibility_changed', $report, [
            'image_id' => $reportImage->id,
            'is_public' => $isPublic,
        ], $request->user());

        return back()->with('success', $isPublic ? 'Photo autorisée sur la fiche publique.' : 'Photo rendue privée.');
    }

    public function storeComment(StoreCommentRequest $request, Report $report): RedirectResponse
    {
        $isInternal = $request->isInternal();

        $this->workflowService->addComment(
            $report,
            $request->user(),
            $request->validated('content'),
            $isInternal,
            isPublic: ! $isInternal,
        );

        return back()->with('success', $isInternal ? 'Note interne ajoutée.' : 'Commentaire public ajouté.');
    }
}
