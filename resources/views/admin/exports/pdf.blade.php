<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport UrbanCare</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #102A43; }
        .header { background: #102A43; color: #FFFFFF; padding: 14px 18px; margin-bottom: 14px; }
        .header h1 { margin: 0; font-size: 18px; }
        .header p { margin: 4px 0 0; font-size: 11px; color: #D9E2EC; }
        .kpis { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .kpis td { border: 1px solid #D9E2EC; padding: 8px; text-align: center; background: #F8FAFC; }
        .kpis strong { display: block; font-size: 15px; color: #087F8C; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #102A43; color: #FFFFFF; padding: 6px 8px; text-align: left; font-size: 10px; }
        table.data td { border: 1px solid #D9E2EC; padding: 6px 8px; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #F8FAFC; }
    </style>
</head>
<body>
    <div class="header">
        <h1>UrbanCare Maroc — Rapport de suivi des signalements</h1>
        <p>Généré le {{ $generatedAt->format('d/m/Y à H:i') }} &bull; {{ $reports->count() }} dossier(s) inclus</p>
    </div>

    <table class="kpis">
        <tr>
            <td><strong>{{ $kpis['total'] }}</strong>Total</td>
            <td><strong>{{ $kpis['received'] }}</strong>Reçus</td>
            <td><strong>{{ $kpis['validated'] }}</strong>Validés</td>
            <td><strong>{{ $kpis['in_progress'] }}</strong>En cours</td>
            <td><strong>{{ $kpis['resolved'] }}</strong>Résolus ({{ $kpis['resolution_rate'] }}%)</td>
            <td><strong>{{ $kpis['rejected'] }}</strong>Rejetés</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>Réf.</th>
                <th>Titre</th>
                <th>Catégorie</th>
                <th>Ville / Quartier</th>
                <th>Service & Agent</th>
                <th>Statut</th>
                <th>Créé le</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($reports as $report)
                <tr>
                    <td><strong>#{{ $report->reference }}</strong></td>
                    <td>{{ $report->title }}</td>
                    <td>{{ $report->category?->name }}</td>
                    <td>{{ $report->neighborhood?->full_label }}</td>
                    <td>
                        {{ $report->department?->name ?? 'Non affecté' }}
                        @if ($report->assignedAgent)
                            <br><small>{{ $report->assignedAgent->name }}</small>
                        @endif
                    </td>
                    <td>{{ $report->status->label() }}</td>
                    <td>{{ $report->created_at?->format('d/m/Y') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
