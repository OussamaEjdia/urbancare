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
            return new Envelope(subject: __('Votre signalement #:reference a été affecté', ['reference' => $this->report->reference]));
        }

        $subject = match ($this->newStatus) {
            ReportStatus::RESOLVED => __('Votre signalement a été résolu !'),
            ReportStatus::REJECTED => __('Mise à jour de votre signalement #:reference — Rejeté', ['reference' => $this->report->reference]),
            ReportStatus::VALIDATED => __('Votre signalement #:reference a été validé', ['reference' => $this->report->reference]),
            ReportStatus::IN_PROGRESS => __('Prise en charge de votre signalement #:reference', ['reference' => $this->report->reference]),
            ReportStatus::RECEIVED => __('Confirmation de réception — Signalement #:reference', ['reference' => $this->report->reference]),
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
