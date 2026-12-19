<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Http\Requests\Report\StoreCommentRequest;
use App\Models\Category;
use App\Models\City;
use App\Models\Neighborhood;
use App\Models\Report;
use App\Services\ReportWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(): View
    {
        $stats = [
            'total' => Report::query()->publicVisible()->count(),
            'resolved' => Report::query()->where('status', ReportStatus::RESOLVED->value)->count(),
            'in_progress' => Report::query()->where('status', ReportStatus::IN_PROGRESS->value)->count(),
            'cities' => City::query()->active()->count(),
        ];

        $recentReports = Report::query()
            ->publicVisible()
            ->with(['category', 'neighborhood.city', 'initialImages' => fn ($images) => $images->where('is_public', true)])
            ->latest()
            ->limit(6)
            ->get();

        $categories = Category::query()->active()->get();
        $cities = City::query()->active()->orderBy('name')->get();
        $neighborhoods = Neighborhood::query()->active()->with('city')->orderBy('name')->get();

        return view('public.home', compact('stats', 'recentReports', 'categories', 'cities', 'neighborhoods'));
    }

    public function about(): View
    {
        $citiesCount = City::query()->active()->count();
        $categoriesCount = Category::query()->active()->count();

        return view('public.about', compact('citiesCount', 'categoriesCount'));
    }

    public function map(Request $request): View
    {
        $categories = Category::query()->active()->get();
        $cities = City::query()->active()->orderBy('name')->get();
        $neighborhoods = Neighborhood::query()->active()->with('city')->orderBy('name')->get();
        $statuses = ReportStatus::cases();
        $canViewOwn = $request->user()?->isDeclarant() ?? false;

        return view('public.map', compact('categories', 'cities', 'neighborhoods', 'statuses', 'canViewOwn'));
    }

    public function reports(Request $request): View
    {
        $filters = $request->only(['search', 'status', 'category_id', 'city_id', 'neighborhood_id']);

        if (! empty($filters['status']) && $filters['status'] === ReportStatus::REJECTED->value) {
            unset($filters['status']);
        }

        $reports = Report::query()
            ->publicVisible()
            ->with(['category', 'neighborhood.city', 'initialImages' => fn ($images) => $images->where('is_public', true)])
            ->filter($filters)
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $categories = Category::query()->active()->get();
        $cities = City::query()->active()->orderBy('name')->get();
        $neighborhoods = Neighborhood::query()
            ->active()
            ->when(! empty($filters['city_id']), fn ($q) => $q->where('city_id', (int) $filters['city_id']))
            ->orderBy('name')
            ->get();
        $statuses = ReportStatus::publicVisible();

        return view('public.reports.index', compact(
            'reports',
            'categories',
            'cities',
            'neighborhoods',
            'statuses',
            'filters'
        ));
    }

    public function showReport(Report $report): View
    {
        abort_unless($report->isPubliclyVisible(), 403);

        $report->load([
            'category',
            'neighborhood.city',
            'department',
            'assignedAgent',
            'initialImages' => fn ($images) => $images->where('is_public', true),
            'resolutionImages' => fn ($images) => $images->where('is_public', true),
            'publicComments.user',
            'statusHistories',
        ]);

        return view('public.reports.show', compact('report'));
    }

    public function storeComment(StoreCommentRequest $request, Report $report, ReportWorkflowService $workflow): RedirectResponse
    {
        abort_unless($report->isPubliclyVisible(), 403);

        $workflow->addComment($report, $request->user(), $request->validated('content'), false, true, $request->validated('submission_token'));

        return back()->with('success', __('Votre commentaire a été ajouté.'));
    }

    public function switchLocale(Request $request, string $locale): RedirectResponse
    {
        if (! in_array($locale, \App\Support\Locales::codes(), true)) {
            $locale = 'fr';
        }

        $request->session()->put('locale', $locale);
        if ($request->user()) {
            $request->user()->update(['locale' => $locale]);
        }

        return back();
    }
}
