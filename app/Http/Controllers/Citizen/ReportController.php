<?php

namespace App\Http\Controllers\Citizen;

use App\Enums\ReportImageType;
use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Report\StoreCommentRequest;
use App\Http\Requests\Report\StoreReportRequest;
use App\Http\Requests\Report\UpdateReportRequest;
use App\Models\Category;
use App\Models\City;
use App\Models\Neighborhood;
use App\Models\Report;
use App\Services\ReportStorageService;
use App\Services\ReportWorkflowService;
use App\Services\AgentRatingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportWorkflowService $workflowService,
        private readonly ReportStorageService $storageService,
    ) {
    }

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'status', 'category_id', 'city_id', 'neighborhood_id']);

        $reports = Report::query()
            ->where('reporter_id', $request->user()->id)
            ->with(['category', 'neighborhood.city', 'department', 'initialImages'])
            ->filter($filters)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = Category::query()->active()->get();
        $cities = City::query()->active()->orderBy('name')->get();
        $statuses = ReportStatus::cases();

        return view('citizen.reports.index', compact('reports', 'categories', 'cities', 'statuses', 'filters'));
    }

    public function create(Request $request): View
    {
        $categories = Category::query()->active()->get();
        $cities = City::query()->active()->orderBy('name')->get();
        $neighborhoods = Neighborhood::query()->active()->with('city')->orderBy('name')->get();
        $priorities = ReportPriority::cases();

        return view('citizen.reports.create', compact('categories', 'cities', 'neighborhoods', 'priorities'));
    }

    public function store(StoreReportRequest $request): RedirectResponse
    {
        $report = $this->workflowService->createReport(
            $request->user(),
            $request->validated(),
            $request->file('images', [])
        );

        return redirect()
            ->route('citizen.reports.show', $report)
            ->with('success', __('Votre signalement #:reference a été enregistré avec succès.', ['reference' => $report->reference]));
    }

    public function show(Request $request, Report $report, AgentRatingService $ratings): View
    {
        if ($report->reporter_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            abort(403, __('Vous ne pouvez consulter le suivi privé que de vos propres signalements.'));
        }

        $report->load([
            'category',
            'neighborhood.city',
            'department',
            'assignedAgent',
            'resolvedBy',
            'initialImages',
            'resolutionImages',
            'reporterVisibleComments',
            'statusHistories',
        ]);

        $ratingAgent = $report->reporter_id === $request->user()->id ? $ratings->eligibleAgent($report) : null;
        $rating = $ratingAgent ? $report->agentRating()->where('citizen_id', $request->user()->id)->first() : null;

        return view('citizen.reports.show', compact('report', 'ratingAgent', 'rating'));
    }

    public function edit(Report $report): View
    {
        Gate::authorize('update', $report);

        $categories = Category::query()->active()->get();
        $cities = City::query()->active()->orderBy('name')->get();
        $neighborhoods = Neighborhood::query()->active()->with('city')->orderBy('name')->get();
        $priorities = ReportPriority::cases();
        $report->load(['neighborhood.city', 'initialImages']);

        return view('citizen.reports.edit', compact('report', 'categories', 'cities', 'neighborhoods', 'priorities'));
    }

    public function update(UpdateReportRequest $request, Report $report): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $report, $data): void {
            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);
            Gate::authorize('update', $locked);

            $locked->update([
                'title' => $data['title'],
                'description' => $data['description'],
                'category_id' => $data['category_id'],
                'neighborhood_id' => $data['neighborhood_id'],
                'address' => $data['address'],
                'latitude' => round((float) $data['latitude'], 7),
                'longitude' => round((float) $data['longitude'], 7),
                'priority' => $data['priority'] ?? $locked->priority->value,
            ]);

            $this->storageService->storeImages($locked, $request->user(), $request->file('images', []), ReportImageType::INITIAL);
        });

        return redirect()
            ->route('citizen.reports.show', $report)
            ->with('success', __('Votre signalement a été mis à jour.'));
    }

    public function storeComment(StoreCommentRequest $request, Report $report): RedirectResponse
    {
        $this->workflowService->addComment(
            $report,
            $request->user(),
            $request->validated('content'),
            false
        );

        return back()->with('success', __('Votre commentaire a été ajouté.'));
    }
}
