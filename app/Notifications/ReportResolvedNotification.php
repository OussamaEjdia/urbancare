<?php

namespace App\Notifications;

use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\Notifications\Notification;

class ReportResolvedNotification extends Notification
{
    public function __construct(
        public readonly Report $report,
    ) {
        $this->report->loadMissing(['category', 'neighborhood.city']);
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $agent = app(\App\Services\AgentRatingService::class)->eligibleAgent($this->report);
        $message = sprintf(
            'Le problème signalé (#%s — %s) a été réparé par nos services.',
            $this->report->reference,
            $this->report->title
        );

        return [
            'type' => 'report_resolved',
            'has_rating' => (bool) $agent,
            'report_id' => $this->report->id,
            'reference' => $this->report->reference,
            'title' => $this->report->title,
            'category' => $this->report->category?->name,
            'status' => ReportStatus::RESOLVED->value,
            'status_label' => ReportStatus::RESOLVED->label(),
            'subject' => 'Votre signalement a été résolu !',
            'message' => $message.($agent ? ' Vous pouvez maintenant évaluer l’agent municipal.' : ''),
            'url' => route('citizen.reports.show', $this->report).($agent ? '#evaluation' : ''),
        ];
    }
}
