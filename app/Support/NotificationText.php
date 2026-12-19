<?php

namespace App\Support;

use App\Enums\ReportStatus;

final class NotificationText
{
    /** @return array{subject: string, message: string} */
    public static function forDisplay(array $data): array
    {
        $reference = $data['reference'] ?? '';
        $title = $data['title'] ?? '';

        if (($data['type'] ?? '') === 'report_resolved') {
            $message = __('Le problème signalé (#:reference — :title) a été réparé par nos services.', compact('reference', 'title'));
            if (($data['has_rating'] ?? str_contains($data['url'] ?? '', '#evaluation'))) {
                $message .= ' '.__('Vous pouvez maintenant évaluer l’agent municipal.');
            }

            return ['subject' => __('Votre signalement a été résolu !'), 'message' => $message];
        }

        if (($data['type'] ?? '') === 'report_status') {
            $kind = $data['event_kind'] ?? (($data['subject'] ?? '') === 'Signalement affecté à un service municipal' ? 'ASSIGNED' : ($data['status'] ?? ''));
            $department = $data['department'] ?? null;
            // Recover the department from the standard message in older notifications.
            if ($kind === 'ASSIGNED' && empty($data['department'])) {
                if (preg_match('/au service « (.*?) »\./u', $data['message'] ?? '', $matches)) {
                    $department = $matches[1];
                } else {
                    return ['subject' => __('Signalement affecté à un service municipal'), 'message' => $data['message'] ?? ''];
                }
            }
            $department = CatalogText::label($department) ?? __('Service technique');
            $reason = $data['rejection_reason'] ?? __('Non précisé');
            $status = ReportStatus::tryFrom($data['status'] ?? '')?->label() ?? '';
            $subject = match ($kind) {
                'ASSIGNED' => __('Signalement affecté à un service municipal'),
                'RECEIVED' => __('Signalement enregistré (#:reference)', compact('reference')),
                'VALIDATED' => __('Signalement validé (#:reference)', compact('reference')),
                'IN_PROGRESS' => __('Intervention en cours (#:reference)', compact('reference')),
                'REJECTED' => __('Signalement rejeté (#:reference)', compact('reference')),
                default => __('Mise à jour de votre signalement (#:reference)', compact('reference')),
            };
            $message = match ($kind) {
                'ASSIGNED' => __('Votre signalement #:reference a été confié au service « :department ».', compact('reference', 'department')),
                'RECEIVED' => __('Votre signalement #:reference (:title) a bien été reçu et sera examiné par nos équipes.', compact('reference', 'title')),
                'VALIDATED' => __('Votre signalement #:reference a été validé par l’administration municipale.', compact('reference')),
                'IN_PROGRESS' => __('Une équipe technique intervient actuellement sur votre signalement #:reference.', compact('reference')),
                'REJECTED' => __('Votre signalement #:reference a été rejeté. Motif : :reason', compact('reference', 'reason')),
                default => __('Le statut de votre signalement #:reference est désormais : :status.', compact('reference', 'status')),
            };

            return compact('subject', 'message');
        }

        return [
            'subject' => $data['subject'] ?? __('Notification UrbanCare'),
            'message' => $data['message'] ?? '',
        ];
    }
}
