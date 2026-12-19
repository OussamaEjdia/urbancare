<?php

namespace App\Notifications;

use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\Notifications\Notification;

class ReportStatusNotification extends Notification
{
    public function __construct(
        public readonly Report $report,
        public readonly ReportStatus $status,
        public readonly ?string $note = null,
        public readonly ?string $eventKind = null,
    ) {
        $this->report->loadMissing(['category', 'department']);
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
        $subject = match ($this->eventKind ?? $this->status->value) {
            'ASSIGNED' => 'Signalement affecté à un service municipal',
            ReportStatus::RECEIVED->value => 'Signalement enregistré (#'.$this->report->reference.')',
            ReportStatus::VALIDATED->value => 'Signalement validé (#'.$this->report->reference.')',
            ReportStatus::IN_PROGRESS->value => 'Intervention en cours (#'.$this->report->reference.')',
            ReportStatus::REJECTED->value => 'Signalement rejeté (#'.$this->report->reference.')',
            default => 'Mise à jour de votre signalement (#'.$this->report->reference.')',
        };

        $message = match ($this->eventKind ?? $this->status->value) {
            'ASSIGNED' => sprintf(
                'Votre signalement #%s a été confié au service « %s ».',
                $this->report->reference,
                $this->report->department?->name ?? 'Service technique'
            ),
            ReportStatus::RECEIVED->value => sprintf(
                'Votre signalement #%s (%s) a bien été reçu et sera examiné par nos équipes.',
                $this->report->reference,
                $this->report->title
            ),
            ReportStatus::VALIDATED->value => sprintf(
                'Votre signalement #%s a été validé par l’administration municipale.',
                $this->report->reference
            ),
            ReportStatus::IN_PROGRESS->value => sprintf(
                'Une équipe technique intervient actuellement sur votre signalement #%s.',
                $this->report->reference
            ),
            ReportStatus::REJECTED->value => sprintf(
                'Votre signalement #%s a été rejeté. Motif : %s',
                $this->report->reference,
                $this->report->rejection_reason ?: ($this->note ?: 'Non précisé')
            ),
            default => sprintf('Le statut de votre signalement #%s est désormais : %s.', $this->report->reference, $this->status->label()),
        };

        return [
            'type' => 'report_status',
            'event_kind' => $this->eventKind,
            'department' => $this->report->department?->name,
            'report_id' => $this->report->id,
            'reference' => $this->report->reference,
            'title' => $this->report->title,
            'category' => $this->report->category?->name,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'rejection_reason' => $this->status === ReportStatus::REJECTED ? $this->report->rejection_reason : null,
            'subject' => $subject,
            'message' => $message,
            'url' => route('citizen.reports.show', $this->report),
        ];
    }
}
