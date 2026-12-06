<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>UrbanCare — Mise à jour de votre signalement</title>
</head>
<body style="margin:0; padding:24px; background:#F0F4F8; font-family: Arial, Helvetica, sans-serif; color:#102A43;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px; margin:0 auto; background:#FFFFFF; border-radius:10px; overflow:hidden; border:1px solid #D9E2EC;">
        <tr>
            <td style="background:#102A43; padding:22px 28px; color:#FFFFFF;">
                <h1 style="margin:0; font-size:20px; letter-spacing:0.3px;">UrbanCare Maroc</h1>
                <p style="margin:4px 0 0; font-size:13px; color:#BCCCDC;">Plateforme Smart City de gestion des signalements urbains</p>
            </td>
        </tr>
        <tr>
            <td style="padding:28px;">
                <p style="margin-top:0; font-size:15px;">Bonjour {{ $report->reporter?->name ?? 'Citoyen(ne)' }},</p>

                @if ($eventKind === 'ASSIGNED')
                    <p style="font-size:15px; line-height:1.6;">
                        Votre signalement a été confié au service {{ $report->department?->name ?? 'technique municipal' }}.
                    </p>
                @elseif ($status === \App\Enums\ReportStatus::RESOLVED)
                    <p style="font-size:15px; line-height:1.6;">
                        Nous vous informons que le problème que vous avez signalé a été réparé par nos services.
                    </p>
                @elseif ($status === \App\Enums\ReportStatus::REJECTED)
                    <p style="font-size:15px; line-height:1.6;">
                        Votre signalement a été examiné par notre équipe administrative et n’a pas pu être retenu.
                    </p>
                @elseif ($status === \App\Enums\ReportStatus::VALIDATED)
                    <p style="font-size:15px; line-height:1.6;">
                        Bonne nouvelle : votre signalement a été validé par l’administration municipale et transmis pour traitement.
                    </p>
                @elseif ($status === \App\Enums\ReportStatus::IN_PROGRESS)
                    <p style="font-size:15px; line-height:1.6;">
                        Une équipe technique municipale est actuellement en cours d’intervention sur le problème que vous avez signalé.
                    </p>
                @else
                    <p style="font-size:15px; line-height:1.6;">
                        Votre signalement a bien été enregistré sur la plateforme UrbanCare et sera prochainement vérifié.
                    </p>
                @endif

                <div style="background:#F8FAFC; border:1px solid #D9E2EC; border-left:4px solid #087F8C; border-radius:6px; padding:16px 18px; margin:20px 0;">
                    <p style="margin:0 0 8px;"><strong>Référence :</strong> #{{ $report->reference }}</p>
                    <p style="margin:0 0 8px;"><strong>Problème :</strong> {{ $report->title }}</p>
                    <p style="margin:0 0 8px;"><strong>Catégorie :</strong> {{ $report->category?->name ?? 'Non précisée' }}</p>
                    <p style="margin:0 0 8px;"><strong>Localisation :</strong> {{ $report->neighborhood?->full_label ?? $report->address }}</p>
                    <p style="margin:0;"><strong>Statut :</strong> {{ $status->label() }}.</p>

                    @if ($status === \App\Enums\ReportStatus::REJECTED && ($report->rejection_reason || $contextNote))
                        <p style="margin:12px 0 0; color:#B91C1C;">
                            <strong>Motif du rejet :</strong> {{ $report->rejection_reason ?: $contextNote }}
                        </p>
                    @elseif ($status === \App\Enums\ReportStatus::RESOLVED && ($report->resolution_note || $contextNote))
                        <p style="margin:12px 0 0; color:#15803D;">
                            <strong>Note d’intervention :</strong> {{ $report->resolution_note ?: $contextNote }}
                        </p>
                    @endif
                </div>

                <p style="font-size:15px; line-height:1.6;">
                    Merci pour votre contribution à l’amélioration de votre ville.
                </p>

                <p style="margin:24px 0;">
                    <a href="{{ route('citizen.reports.show', $report) }}"
                       style="display:inline-block; background:#087F8C; color:#FFFFFF; text-decoration:none; font-weight:bold; padding:12px 22px; border-radius:6px;">
                        Consulter mon signalement
                    </a>
                </p>

                <p style="margin-bottom:0; font-size:14px; color:#486581;">
                    L’équipe UrbanCare.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
