<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Models\Category;
use App\Models\Neighborhood;
use App\Models\Report;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AdminStatisticsService
{
    /**
     * Computes live database KPIs and Chart.js datasets with server-side filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getDashboardData(array $filters = []): array
    {
        $baseQuery = Report::query()->filter($filters);

        $statusCounts = (clone $baseQuery)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $total = array_sum($statusCounts);
        $received = (int) ($statusCounts[ReportStatus::RECEIVED->value] ?? 0);
        $validated = (int) ($statusCounts[ReportStatus::VALIDATED->value] ?? 0);
        $inProgress = (int) ($statusCounts[ReportStatus::IN_PROGRESS->value] ?? 0);
        $resolved = (int) ($statusCounts[ReportStatus::RESOLVED->value] ?? 0);
        $rejected = (int) ($statusCounts[ReportStatus::REJECTED->value] ?? 0);

        $actionableTotal = max(0, $total - $rejected);
        $resolutionRate = $actionableTotal > 0 ? round(($resolved / $actionableTotal) * 100, 1) : 0.0;

        // Average resolution time computed portably across MySQL/MariaDB and SQLite tests
        $resolvedDurations = (clone $baseQuery)
            ->where('status', ReportStatus::RESOLVED->value)
            ->whereNotNull('resolved_at')
            ->get(['created_at', 'resolved_at'])
            ->map(fn (Report $r) => max(0, $r->created_at->diffInMinutes($r->resolved_at) / 60));

        $avgResolutionHours = $resolvedDurations->isNotEmpty()
            ? round((float) $resolvedDurations->avg(), 1)
            : 0.0;

        // 1. Reports by category
        $byCategory = Category::query()
            ->withCount(['reports' => fn (Builder $q) => $q->filter($filters)])
            ->orderByDesc('reports_count')
            ->get()
            ->filter(fn (Category $c) => $c->reports_count > 0 || empty($filters['city_id']))
            ->values();

        // 2. Reports by neighborhood (top 10)
        $byNeighborhood = Neighborhood::query()
            ->with('city')
            ->withCount(['reports' => fn (Builder $q) => $q->filter($filters)])
            ->orderByDesc('reports_count')
            ->limit(10)
            ->get()
            ->filter(fn (Neighborhood $n) => $n->reports_count > 0)
            ->values();

        // 3. Monthly evolution: count report creation and resolution on their own event dates.
        $now = Carbon::now();
        $monthsStart = $now->copy()->startOfMonth()->subMonths(5);
        $createdRaw = (clone $baseQuery)
            ->whereBetween('created_at', [$monthsStart, $now])
            ->get(['created_at']);
        $resolvedRaw = (clone $baseQuery)
            ->where('status', ReportStatus::RESOLVED->value)
            ->whereNotNull('resolved_at')
            ->whereBetween('resolved_at', [$monthsStart, $now])
            ->get(['resolved_at']);

        $monthlyLabels = [];
        $monthlyCreated = [];
        $monthlyResolved = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = $now->copy()->startOfMonth()->subMonths($i);
            $ym = $month->format('Y-m');
            $monthlyLabels[] = ucfirst($month->translatedFormat('M Y'));
            $monthlyCreated[] = $createdRaw->filter(fn (Report $r) => $r->created_at->format('Y-m') === $ym)->count();
            $monthlyResolved[] = $resolvedRaw->filter(fn (Report $r) => $r->resolved_at->format('Y-m') === $ym)->count();
        }

        // 4. Average resolution hours by category (for resolution performance chart)
        $resolutionByCategory = Category::query()
            ->with(['reports' => function ($q) use ($filters) {
                $q->filter($filters)
                    ->where('status', ReportStatus::RESOLVED->value)
                    ->whereNotNull('resolved_at')
                    ->select(['id', 'category_id', 'created_at', 'resolved_at']);
            }])
            ->get()
            ->map(function (Category $cat) {
                $avg = $cat->reports->isNotEmpty()
                    ? round((float) $cat->reports->avg(fn (Report $r) => max(0, $r->created_at->diffInMinutes($r->resolved_at) / 60)), 1)
                    : 0.0;

                return [
                    'name' => $cat->name,
                    'avg_hours' => $avg,
                ];
            })
            ->filter(fn ($row) => $row['avg_hours'] > 0)
            ->values();

        return [
            'kpis' => [
                'total' => $total,
                'received' => $received,
                'validated' => $validated,
                'in_progress' => $inProgress,
                'resolved' => $resolved,
                'rejected' => $rejected,
                'resolution_rate' => $resolutionRate,
                'avg_resolution_hours' => $avgResolutionHours,
            ],
            'charts' => [
                'by_category' => [
                    'labels' => $byCategory->pluck('name')->values()->all(),
                    'data' => $byCategory->pluck('reports_count')->values()->all(),
                    'colors' => $byCategory->pluck('color')->values()->all(),
                ],
                'by_neighborhood' => [
                    'labels' => $byNeighborhood->map(fn (Neighborhood $n) => $n->full_label)->values()->all(),
                    'data' => $byNeighborhood->pluck('reports_count')->values()->all(),
                ],
                'by_status' => [
                    'labels' => array_map(fn (ReportStatus $s) => $s->label(), ReportStatus::cases()),
                    'data' => [$received, $validated, $inProgress, $resolved, $rejected],
                    'colors' => array_map(fn (ReportStatus $s) => $s->color(), ReportStatus::cases()),
                ],
                'monthly' => [
                    'labels' => $monthlyLabels,
                    'created' => $monthlyCreated,
                    'resolved' => $monthlyResolved,
                ],
                'resolution_time' => [
                    'labels' => $resolutionByCategory->pluck('name')->all(),
                    'data' => $resolutionByCategory->pluck('avg_hours')->all(),
                ],
            ],
        ];
    }
}
