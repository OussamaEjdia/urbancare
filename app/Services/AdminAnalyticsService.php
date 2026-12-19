<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Models\Category;
use App\Models\City;
use App\Models\Neighborhood;
use App\Models\Report;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AdminAnalyticsService
{
    /** @param array<string, mixed> $filters
     *  @return array<string, mixed>
     */
    public function dashboardData(array $filters = []): array
    {
        $today = now()->startOfDay();
        $from = $this->parseDate($filters['date_from'] ?? null)
            ?? $today->copy()->startOfMonth()->subMonths(5);
        $to = $this->parseDate($filters['date_to'] ?? null) ?? $today->copy();

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        $from->startOfDay();
        $to->startOfDay();
        $granularity = in_array($filters['granularity'] ?? null, ['daily', 'weekly', 'monthly', 'yearly'], true)
            ? $filters['granularity']
            : 'monthly';
        $compare = filter_var($filters['compare'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $criteria = array_filter([
            'city_id' => $this->positiveId($filters['city_id'] ?? null),
            'neighborhood_id' => $this->positiveId($filters['neighborhood_id'] ?? null),
            'category_id' => $this->positiveId($filters['category_id'] ?? null),
        ], fn ($value) => $value !== null);

        $buckets = $this->buckets($from, $to, $granularity);
        $createdCurrent = $this->dailyCounts($criteria, $from, $to, 'created_at');
        $createdValues = $this->bucketCounts($createdCurrent, $from, $granularity, count($buckets));
        $evolutionDatasets = [[
            'label' => __('Période sélectionnée'),
            'data' => $createdValues,
        ]];

        if ($compare) {
            [$previousFrom, $previousTo] = $this->previousRange($from, $to, $granularity, count($buckets));
            $createdPrevious = $this->dailyCounts($criteria, $previousFrom, $previousTo, 'created_at');
            $evolutionDatasets[] = [
                'label' => __('Période précédente'),
                'data' => $this->bucketCounts($createdPrevious, $previousFrom, $granularity, count($buckets)),
            ];
        }

        $baseQuery = fn () => $this->reports($criteria)
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);

        $statusCounts = (clone $baseQuery())
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusData = array_map(
            fn (ReportStatus $status) => (int) ($statusCounts[$status->value] ?? 0),
            ReportStatus::cases(),
        );
        $total = array_sum($statusData);
        $resolved = (int) ($statusCounts[ReportStatus::RESOLVED->value] ?? 0);
        $rejected = (int) ($statusCounts[ReportStatus::REJECTED->value] ?? 0);
        $actionable = max(0, $total - $rejected);
        $resolutionRate = $actionable > 0 ? round(($resolved / $actionable) * 100, 1) : 0.0;

        $cities = City::query()
            ->where('is_active', true)
            ->withCount(['reports' => fn (Builder $query) => $query
                ->filter($criteria)
                ->whereBetween('reports.created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])])
            ->orderByDesc('reports_count')
            ->orderBy('name')
            ->limit(10)
            ->get()
            ->filter(fn (City $city) => $city->reports_count > 0)
            ->values();

        $categories = Category::query()
            ->where('is_active', true)
            ->withCount(['reports' => fn (Builder $query) => $query
                ->filter($criteria)
                ->whereBetween('reports.created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])])
            ->orderByDesc('reports_count')
            ->orderBy('sort_order')
            ->limit(8)
            ->get()
            ->filter(fn (Category $category) => $category->reports_count > 0)
            ->values();

        $resolutionDays = $this->resolutionDailyAggregates($criteria, $from, $to);
        $performanceResolved = array_fill(0, count($buckets), 0);
        $performanceHours = array_fill(0, count($buckets), null);
        $weightedHours = array_fill(0, count($buckets), 0.0);

        foreach ($resolutionDays as $day => $row) {
            $index = $this->bucketIndex(Carbon::parse($day), $from, $granularity);
            if (! array_key_exists($index, $performanceResolved)) {
                continue;
            }

            $performanceResolved[$index] = (int) $row['resolved'];
            $weightedHours[$index] = (float) $row['avg_hours'] * (int) $row['resolved'];
        }

        foreach ($performanceResolved as $index => $count) {
            $performanceHours[$index] = $count > 0 ? round($weightedHours[$index] / $count, 1) : null;
        }

        $resolvedCount = array_sum($performanceResolved);
        $averageResolutionHours = $resolvedCount > 0
            ? round(array_sum($weightedHours) / $resolvedCount, 1)
            : 0.0;

        $normalizedFilters = [
            'date_from' => $from->toDateString(),
            'date_to' => $to->toDateString(),
            'city_id' => $criteria['city_id'] ?? '',
            'neighborhood_id' => $criteria['neighborhood_id'] ?? '',
            'category_id' => $criteria['category_id'] ?? '',
            'granularity' => $granularity,
            'compare' => $compare,
        ];

        return [
            'summary' => [
                'total' => $total,
                'resolved' => $resolved,
                'resolution_rate' => $resolutionRate,
                'average_resolution_hours' => $averageResolutionHours,
            ],
            'charts' => [
                'evolution' => [
                    'labels' => array_column($buckets, 'label'),
                    'datasets' => $evolutionDatasets,
                ],
                'by_city' => [
                    'labels' => $cities->pluck('name')->values()->all(),
                    'data' => $cities->pluck('reports_count')->map(fn ($count) => (int) $count)->values()->all(),
                ],
                'by_status' => [
                    'labels' => array_map(fn (ReportStatus $status) => $status->label(), ReportStatus::cases()),
                    'data' => $statusData,
                    'colors' => array_map(fn (ReportStatus $status) => $status->color(), ReportStatus::cases()),
                ],
                'resolution_performance' => [
                    'labels' => array_column($buckets, 'label'),
                    'resolved' => $performanceResolved,
                    'average_hours' => $performanceHours,
                ],
                'by_category' => [
                    'labels' => $categories->map(fn (Category $category) => \App\Support\CatalogText::label($category->name))->values()->all(),
                    'data' => $categories->pluck('reports_count')->map(fn ($count) => (int) $count)->values()->all(),
                    'colors' => $categories->map(fn (Category $category) => $category->color ?: '#28725E')->values()->all(),
                ],
                'resolution_rate' => [
                    'value' => $resolutionRate,
                    'remaining' => max(0, round(100 - $resolutionRate, 1)),
                ],
            ],
            'filters' => $normalizedFilters,
            'options' => [
                'neighborhoods' => Neighborhood::query()
                    ->active()
                    ->when($criteria['city_id'] ?? null, fn (Builder $query, int $cityId) => $query->where('city_id', $cityId))
                    ->orderBy('name')
                    ->get(['id', 'city_id', 'name'])
                    ->map(fn (Neighborhood $neighborhood) => [
                        'id' => $neighborhood->id,
                        'label' => $neighborhood->name,
                    ])
                    ->all(),
            ],
        ];
    }

    /** @return Builder<Report> */
    private function reports(array $criteria): Builder
    {
        return Report::query()->filter($criteria);
    }

    /** @return array<string, int> */
    private function dailyCounts(array $criteria, Carbon $from, Carbon $to, string $column): array
    {
        return $this->reports($criteria)
            ->whereBetween($column, [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->selectRaw("DATE({$column}) as analytics_day, COUNT(*) as total")
            ->groupBy('analytics_day')
            ->orderBy('analytics_day')
            ->pluck('total', 'analytics_day')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    /** @return array<string, array{resolved: int, avg_hours: float}> */
    private function resolutionDailyAggregates(array $criteria, Carbon $from, Carbon $to): array
    {
        $duration = match (DB::connection()->getDriverName()) {
            'sqlite' => 'MAX(0, (julianday(resolved_at) - julianday(created_at)) * 24)',
            default => 'GREATEST(0, TIMESTAMPDIFF(SECOND, created_at, resolved_at) / 3600)',
        };

        return $this->reports($criteria)
            ->where('status', ReportStatus::RESOLVED->value)
            ->whereNotNull('resolved_at')
            ->whereBetween('resolved_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->selectRaw("DATE(resolved_at) as analytics_day, COUNT(*) as resolved, AVG({$duration}) as avg_hours")
            ->groupBy('analytics_day')
            ->orderBy('analytics_day')
            ->get()
            ->mapWithKeys(fn ($row) => [
                $row->analytics_day => ['resolved' => (int) $row->resolved, 'avg_hours' => (float) $row->avg_hours],
            ])
            ->all();
    }

    /** @return list<array{label: string}> */
    private function buckets(Carbon $from, Carbon $to, string $granularity): array
    {
        $cursor = match ($granularity) {
            'weekly' => $from->copy()->startOfDay(),
            'monthly' => $from->copy()->startOfMonth(),
            'yearly' => $from->copy()->startOfYear(),
            default => $from->copy()->startOfDay(),
        };
        $step = match ($granularity) {
            'weekly' => 'addWeek',
            'monthly' => 'addMonth',
            'yearly' => 'addYear',
            default => 'addDay',
        };
        $buckets = [];

        while ($cursor->lte($to) && count($buckets) < 1200) {
            $index = count($buckets) + 1;
            $label = match ($granularity) {
                'weekly' => __('Semaine :number', ['number' => $index]),
                'monthly' => ucfirst($cursor->copy()->locale(app()->getLocale())->translatedFormat('M Y')),
                'yearly' => $cursor->format('Y'),
                default => $cursor->copy()->locale(app()->getLocale())->translatedFormat('j M'),
            };
            $buckets[] = ['label' => $label];
            $cursor->{$step}();
        }

        return $buckets ?: [['label' => $from->copy()->locale(app()->getLocale())->translatedFormat('j M')]];
    }

    /** @param array<string, int> $dailyCounts
     *  @return list<int>
     */
    private function bucketCounts(array $dailyCounts, Carbon $from, string $granularity, int $bucketCount): array
    {
        $counts = array_fill(0, $bucketCount, 0);

        foreach ($dailyCounts as $day => $value) {
            $index = $this->bucketIndex(Carbon::parse($day), $from, $granularity);
            if (array_key_exists($index, $counts)) {
                $counts[$index] += (int) $value;
            }
        }

        return $counts;
    }

    private function bucketIndex(Carbon $date, Carbon $from, string $granularity): int
    {
        return match ($granularity) {
            'weekly' => (int) floor($from->copy()->startOfDay()->diffInDays($date->copy()->startOfDay()) / 7),
            'monthly' => (($date->year - $from->year) * 12) + ($date->month - $from->month),
            'yearly' => $date->year - $from->year,
            default => (int) $from->copy()->startOfDay()->diffInDays($date->copy()->startOfDay()),
        };
    }

    /** @return array{Carbon, Carbon} */
    private function previousRange(Carbon $from, Carbon $to, string $granularity, int $bucketCount): array
    {
        return match ($granularity) {
            'monthly' => [$from->copy()->subMonthsNoOverflow($bucketCount), $to->copy()->subMonthsNoOverflow($bucketCount)],
            'yearly' => [$from->copy()->subYearsNoOverflow($bucketCount), $to->copy()->subYearsNoOverflow($bucketCount)],
            default => (function () use ($from, $to) {
                $days = $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
                return [$from->copy()->subDays($days), $to->copy()->subDays($days)];
            })(),
        };
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function positiveId(mixed $value): ?int
    {
        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    }
}
