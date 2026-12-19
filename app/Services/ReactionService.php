<?php

namespace App\Services;

use App\Enums\ReactionType;
use App\Models\Comment;
use App\Models\Reaction;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReactionService
{
    public function toggle(User $user, Report|Comment $target, ReactionType $type): array
    {
        $column = $target instanceof Report ? 'report_id' : 'comment_id';

        return DB::transaction(function () use ($user, $target, $type, $column) {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $query = Reaction::query()->where('user_id', $user->id)->where($column, $target->id);
            $reaction = $query->first();

            if ($reaction?->reaction_type === $type) {
                $reaction->delete();
            } elseif ($reaction) {
                $reaction->update(['reaction_type' => $type]);
            } else {
                Reaction::query()->create([
                    'user_id' => $user->id,
                    $column => $target->id,
                    'reaction_type' => $type,
                ]);
            }

            return $this->summariesForTarget($column, $target->id, $user->id);
        }, 3);
    }

    public function summaries(Report $report, ?int $userId): array
    {
        $rows = Reaction::query()
            ->where(function ($query) use ($report) {
                $query->where('report_id', $report->id)
                    ->orWhereHas('comment', fn ($comments) => $comments->where('report_id', $report->id)->publicOnly());
            });

        return $this->summarize($rows, $userId);
    }

    private function summariesForTarget(string $column, int $id, int $userId): array
    {
        $summaries = $this->summarize(Reaction::query()->where($column, $id), $userId);

        return $summaries[($column === 'report_id' ? 'report:' : 'comment:').$id] ?? $this->emptySummary();
    }

    public function emptySummary(): array
    {
        return ['counts' => array_fill_keys(array_column(ReactionType::cases(), 'value'), 0), 'selected' => null];
    }

    private function summarize($query, ?int $userId): array
    {
        $rows = $query->select(['report_id', 'comment_id', 'reaction_type'])
            ->selectRaw('COUNT(*) as total, MAX(CASE WHEN user_id = ? THEN 1 ELSE 0 END) as selected', [$userId ?? 0])
            ->groupBy('report_id', 'comment_id', 'reaction_type')->get();

        $summaries = [];
        foreach ($rows as $row) {
            $key = $row->report_id !== null ? 'report:'.$row->report_id : 'comment:'.$row->comment_id;
            $summaries[$key] ??= $this->emptySummary();
            $type = $row->reaction_type->value;
            $summaries[$key]['counts'][$type] = (int) $row->total;
            if ($row->selected) {
                $summaries[$key]['selected'] = $type;
            }
        }

        return $summaries;
    }
}
