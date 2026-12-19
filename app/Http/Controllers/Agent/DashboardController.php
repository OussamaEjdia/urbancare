<?php

namespace App\Http\Controllers\Agent;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\Category;
use App\Models\City;
use App\Models\Neighborhood;
use App\Models\SystemSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $agent = $request->user()->load('department');
        $canClaimDepartmentReports = SystemSetting::isEnabled('allow_department_claim');

        $accessibleQuery = Report::query()->where(function (Builder $q) use ($agent, $canClaimDepartmentReports) {
            $q->where('assigned_agent_id', $agent->id);
            if ($canClaimDepartmentReports && $agent->department_id) {
                $q->orWhere(function (Builder $dq) use ($agent) {
                    $dq->whereNull('assigned_agent_id')
                        ->where('department_id', $agent->department_id);
                });
            }
        });

        $statusCounts = (clone $accessibleQuery)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $stats = [
            'assigned_direct' => Report::query()->where('assigned_agent_id', $agent->id)->whereIn('status', [ReportStatus::VALIDATED->value, ReportStatus::IN_PROGRESS->value])->count(),
            'validated_pending' => (int) ($statusCounts[ReportStatus::VALIDATED->value] ?? 0),
            'in_progress' => (int) ($statusCounts[ReportStatus::IN_PROGRESS->value] ?? 0),
            'resolved_by_me' => Report::query()->where('resolved_by_id', $agent->id)->count(),
        ];

        $priorityTasks = (clone $accessibleQuery)
            ->whereIn('status', [ReportStatus::VALIDATED->value, ReportStatus::IN_PROGRESS->value])
            ->with(['category', 'neighborhood.city', 'department'])
            ->latest()
            ->limit(8)
            ->get();

        $categories = Category::query()->active()->get();
        $cities = City::query()->active()->orderBy('name')->get();
        $neighborhoods = Neighborhood::query()->active()->with('city')->orderBy('name')->get();
        $statuses = ReportStatus::cases();

        return view('agent.dashboard', compact('agent', 'stats', 'priorityTasks', 'categories', 'cities', 'neighborhoods', 'statuses'));
    }
}
