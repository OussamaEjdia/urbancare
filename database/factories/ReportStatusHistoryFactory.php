<?php

namespace Database\Factories;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use LogicException;

/**
 * @extends Factory<ReportStatusHistory>
 */
class ReportStatusHistoryFactory extends Factory
{
    protected $model = ReportStatusHistory::class;

    public function definition(): array
    {
        $reportId = Report::query()->inRandomOrder()->value('id');
        $userId = User::query()->inRandomOrder()->value('id');

        if (! $reportId || ! $userId) {
            throw new LogicException('Create a user and a report before creating status history.');
        }

        return [
            'report_id' => $reportId,
            'changed_by' => $userId,
            'from_status' => ReportStatus::RECEIVED->value,
            'to_status' => ReportStatus::VALIDATED->value,
            'comment' => 'Le statut du signalement a été mis à jour par le service municipal.',
        ];
    }
}
