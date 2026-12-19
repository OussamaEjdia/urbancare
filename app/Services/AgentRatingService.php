<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Models\AgentRating;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AgentRatingService
{
    public function eligibleAgent(Report $report): ?User
    {
        if ($report->status !== ReportStatus::RESOLVED || ! $report->assigned_agent_id) {
            return null;
        }

        return $report->assignedAgent()->where('role', \App\Enums\UserRole::AGENT->value)->first();
    }

    public function save(User $citizen, Report $report, array $values): AgentRating
    {
        return DB::transaction(function () use ($citizen, $report, $values) {
            $report = Report::query()->lockForUpdate()->findOrFail($report->id);
            $agent = $this->eligibleAgent($report);
            abort_unless($citizen->isDeclarant() && $citizen->is_active
                && $report->reporter_id === $citizen->id && $agent && $agent->id !== $citizen->id, 403);

            $scores = array_intersect_key($values, AgentRating::CRITERIA);
            $rating = AgentRating::query()->firstOrNew([
                'citizen_id' => $citizen->id, 'report_id' => $report->id,
            ]);
            abort_if($rating->exists && $rating->agent_id !== $agent->id, 403);
            $rating->fill($scores + [
                'agent_id' => $agent->id,
                'overall_rating' => round(array_sum($scores) / count(AgentRating::CRITERIA), 2),
                'comment' => $values['comment'] ?? null,
            ])->save();

            return $rating;
        }, 3);
    }

    public function summary(User $agent): array
    {
        $rows = AgentRating::query()->where('agent_id', $agent->id)
            ->selectRaw('overall_rating, COUNT(*) as total')
            ->groupBy('overall_rating')->get();
        $distribution = array_fill(1, 5, 0);
        $count = 0;
        $sum = 0;
        foreach ($rows as $row) {
            $n = (int) $row->total;
            $score = (float) $row->overall_rating;
            $distribution[max(1, min(5, (int) round($score)))] += $n;
            $count += $n;
            $sum += $score * $n;
        }

        $trends = AgentRating::query()->where('agent_id', $agent->id)
            ->where('created_at', '>=', now()->startOfMonth()->subMonths(11))
            ->selectRaw('substr(created_at, 1, 7) as month, COUNT(*) as total, AVG(overall_rating) as average')
            ->groupByRaw('substr(created_at, 1, 7)')->orderBy('month')->get();

        return ['count' => $count, 'average' => $count ? round($sum / $count, 2) : null,
            'distribution' => $distribution, 'trends' => $trends];
    }
}
