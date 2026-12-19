<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Rapport UrbanCare') }}</title>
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
        <h1>{{ __('UrbanCare Maroc — Rapport de suivi des signalements') }}</h1>
        <p>{{ __('Généré le :date · :count dossiers inclus', ['date' => $generatedAt->format('d/m/Y H:i'), 'count' => $reports->count()]) }}</p>
    </div>

    <table class="kpis">
        <tr>
            <td><strong>{{ $kpis['total'] }}</strong>{{ __('Total') }}</td>
            <td><strong>{{ $kpis['received'] }}</strong>{{ __('Reçus') }}</td>
            <td><strong>{{ $kpis['validated'] }}</strong>{{ __('Validés') }}</td>
            <td><strong>{{ $kpis['in_progress'] }}</strong>{{ __('En cours') }}</td>
            <td><strong>{{ $kpis['resolved'] }}</strong>{{ __('Résolus') }} ({{ $kpis['resolution_rate'] }}%)</td>
            <td><strong>{{ $kpis['rejected'] }}</strong>{{ __('Rejetés') }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>{{ __('Réf.') }}</th>
                <th>{{ __('Titre') }}</th>
                <th>{{ __('Catégorie') }}</th>
                <th>{{ __('Ville / Quartier') }}</th>
                <th>{{ __('Service & Agent') }}</th>
                <th>{{ __('Statut') }}</th>
                <th>{{ __('Créé le') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($reports as $report)
                <tr>
                    <td><strong>#{{ $report->reference }}</strong></td>
                    <td>{{ $report->title }}</td>
                    <td>{{ \App\Support\CatalogText::label($report->category?->name) }}</td>
                    <td>{{ $report->neighborhood?->full_label }}</td>
                    <td>
                        {{ \App\Support\CatalogText::label($report->department?->name) ?? __('Non affecté') }}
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
