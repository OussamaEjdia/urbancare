<?php

namespace App\Mail;

use App\Enums\ReportStatus;
use App\Models\AuditLog;
use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReportStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly Report $report,
        public readonly ReportStatus $newStatus,
        public readonly ?string $contextNote = null,
        public readonly ?string $eventKind = null,
    ) {
    }

    public function envelope(): Envelope
    {
        if ($this->eventKind === 'ASSIGNED') {
            return new Envelope(subject: 'Votre signalement #'.$this->report->reference.' a été affecté');
        }

        $subject = match ($this->newStatus) {
            ReportStatus::RESOLVED => 'Votre signalement a été résolu !',
            ReportStatus::REJECTED => 'Mise à jour de votre signalement #'.$this->report->reference.' — Rejeté',
            ReportStatus::VALIDATED => 'Votre signalement #'.$this->report->reference.' a été validé',
            ReportStatus::IN_PROGRESS => 'Prise en charge de votre signalement #'.$this->report->reference,
            ReportStatus::RECEIVED => 'Confirmation de réception — Signalement #'.$this->report->reference,
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $this->report->loadMissing(['reporter', 'category', 'neighborhood.city', 'department']);

        return new Content(
            view: 'emails.report-status',
            with: [
                'report' => $this->report,
                'status' => $this->newStatus,
                'contextNote' => $this->contextNote,
                'eventKind' => $this->eventKind,
            ],
        );
    }

    public function failed(\Throwable $exception): void
    {
        AuditLog::record('notification.email_failed', $this->report, [
            'status' => $this->newStatus->value,
            'error' => $exception->getMessage(),
        ], $this->report->reporter);
    }
}
