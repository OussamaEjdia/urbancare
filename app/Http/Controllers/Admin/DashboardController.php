<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\City;
use App\Models\Department;
use App\Models\Neighborhood;
use App\Models\Report;
use App\Models\User;
use App\Services\AdminAnalyticsService;
use App\Services\AdminStatisticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AdminStatisticsService $statisticsService,
        private readonly AdminAnalyticsService $analyticsService,
    ) {
    }

    public function index(Request $request): View
    {
        $filters = $request->only(['date_from', 'date_to', 'city_id', 'neighborhood_id', 'category_id']);

        $analytics = $this->statisticsService->getDashboardData($filters);
        $analyticsData = $this->analyticsService->dashboardData($filters);
        $cities = City::query()->active()->orderBy('name')->get();
        $neighborhoods = Neighborhood::query()
            ->active()
            ->when(! empty($filters['city_id']), fn ($q) => $q->where('city_id', (int) $filters['city_id']))
            ->with('city')
            ->orderBy('name')
            ->get();
        $categories = Category::query()->active()->get();
        $departments = Department::query()->active()->orderBy('name')->get();
        $agents = User::query()->agents()->active()->with('department')->orderBy('name')->get();

        $recentReports = Report::query()
            ->with(['category', 'neighborhood.city', 'department', 'assignedAgent', 'reporter'])
            ->filter($filters)
            ->latest()
            ->limit(8)
            ->get();

        $recentLogs = AuditLog::query()
            ->with('user')
            ->latest('created_at')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact(
            'analytics',
            'analyticsData',
            'filters',
            'cities',
            'neighborhoods',
            'categories',
            'departments',
            'agents',
            'recentReports',
            'recentLogs'
        ));
    }
}
