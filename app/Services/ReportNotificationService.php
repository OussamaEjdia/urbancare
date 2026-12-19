<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Mail\ReportStatusMail;
use App\Models\AuditLog;
use App\Models\Report;
use App\Notifications\ReportResolvedNotification;
use App\Notifications\ReportStatusNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ReportNotificationService
{
    public function notifyReceived(Report $report): void
    {
        $reporter = $report->reporter;
        if (! $reporter) {
            return;
        }

        $reporter->notify(new ReportStatusNotification($report, ReportStatus::RECEIVED));
        $this->dispatchEmail($report, ReportStatus::RECEIVED);
    }

    public function notifyAssigned(Report $report): void
    {
        $reporter = $report->reporter;
        if (! $reporter) {
            return;
        }

        $reporter->notify(new ReportStatusNotification(
            $report,
            $report->status,
            eventKind: 'ASSIGNED'
        ));

        $this->dispatchEmail($report, $report->status, eventKind: 'ASSIGNED');
    }

    public function notifyStatusTransition(
        Report $report,
        ?ReportStatus $fromStatus,
        ReportStatus $toStatus
    ): void {
        $reporter = $report->reporter;
        if (! $reporter) {
            return;
        }

        if ($toStatus === ReportStatus::RESOLVED) {
            if ($fromStatus === ReportStatus::RESOLVED) {
                return;
            }

            // Extra safeguard against duplicate database resolution notifications
            $alreadySent = $reporter->notifications()
                ->where('type', ReportResolvedNotification::class)
                ->where('data->report_id', $report->id)
                ->exists();

            if ($alreadySent) {
                return;
            }

            $reporter->notify(new ReportResolvedNotification($report));
            $this->dispatchEmail($report, ReportStatus::RESOLVED);

            return;
        }

        $reporter->notify(new ReportStatusNotification($report, $toStatus));
        $this->dispatchEmail($report, $toStatus);
    }

    /**
     * Queues email notifications safely without falsely claiming SMTP delivery when unconfigured.
     *
     * @return array{status: string, message: string}
     */
    public function dispatchEmail(Report $report, ReportStatus $status, ?string $note = null, ?string $eventKind = null): array
    {
        $reporter = $report->reporter;
        if (! $reporter || empty($reporter->email)) {
            AuditLog::record('notification.email_skipped_no_recipient', $report, [
                'status' => $status->value,
            ]);

            return [
                'status' => 'skipped',
                'message' => 'Aucune adresse e-mail disponible pour le déclarant.',
            ];
        }

        $mailer = (string) config('mail.default', 'log');

        if ($mailer === 'smtp' && empty(config('mail.mailers.smtp.host'))) {
            Log::warning('UrbanCare: MAIL_MAILER=smtp sans MAIL_HOST configuré — e-mail non envoyé.', [
                'report_id' => $report->id,
                'recipient' => $reporter->email,
            ]);
            AuditLog::record('notification.email_config_missing', $report, [
                'mailer' => $mailer,
                'status' => $status->value,
            ], $reporter);

            return [
                'status' => 'unconfigured',
                'message' => 'Configuration SMTP absente ; notification conservée dans l’application uniquement.',
            ];
        }

        try {
            Mail::to($reporter->email)->locale(in_array($reporter->locale, \App\Support\Locales::codes(), true) ? $reporter->locale : 'fr')->queue(new ReportStatusMail($report, $status, $note, $eventKind));

            if (in_array($mailer, ['log', 'array'], true)) {
                AuditLog::record('notification.email_dev_fallback', $report, [
                    'mailer' => $mailer,
                    'status' => $status->value,
                ], $reporter);

                return [
                    'status' => 'dev_fallback',
                    'message' => "E-mail enregistré en mode développement ({$mailer}).",
                ];
            }

            AuditLog::record('notification.email_queued', $report, [
                'mailer' => $mailer,
                'status' => $status->value,
            ], $reporter);

            return [
                'status' => 'queued',
                'message' => 'E-mail mis en file d’attente pour envoi.',
            ];
        } catch (\Throwable $e) {
            Log::error('Échec d’envoi de notification e-mail UrbanCare : '.$e->getMessage(), [
                'report_id' => $report->id,
                'status' => $status->value,
            ]);
            AuditLog::record('notification.email_failed', $report, [
                'mailer' => $mailer,
                'status' => $status->value,
                'error' => $e->getMessage(),
            ], $reporter);

            return [
                'status' => 'failed',
                'message' => 'Échec lors de la mise en file de l’e-mail : '.$e->getMessage(),
            ];
        }
    }
}
