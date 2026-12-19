@extends('layouts.workspace')

@section('title', __('Paramètres & Audit | Admin UrbanCare'))
@section('page_title', __('Paramètres système & Journal d’audit'))
@section('page_subtitle', __('Configuration générale, carte du Maroc, téléversements et traçabilité'))

@section('content')
@php
    $mapSettings = $settings->pluck('value', 'key');
@endphp

<div class="admin-split-2 admin-settings-layout">
    <div class="card admin-settings-card">
        <div class="card-header">
            <h2 class="card-title">{{ __('Paramètres de la plateforme') }}</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.settings.update') }}" data-loading-submit class="admin-settings-form">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label class="form-label" for="platform_name">{{ __('Nom de la plateforme') }}</label>
                    <input type="text" id="platform_name" name="platform_name" value="{{ old('platform_name', $mapSettings['platform_name'] ?? 'UrbanCare') }}" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="platform_tagline">{{ __('Slogan officiel') }}</label>
                    <input type="text" id="platform_tagline" name="platform_tagline" value="{{ old('platform_tagline', $mapSettings['platform_tagline'] ?? '') }}" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="support_email">{{ __('E-mail de support') }}</label>
                    <input type="email" id="support_email" name="support_email" value="{{ old('support_email', $mapSettings['support_email'] ?? 'support@urbancare.ma') }}" class="form-control" required>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="default_map_lat">{{ __('Latitude carte initiale') }}</label>
                        <input type="number" step="0.0001" id="default_map_lat" name="default_map_lat" value="{{ old('default_map_lat', $mapSettings['default_map_lat'] ?? '31.7917') }}" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="default_map_lng">{{ __('Longitude carte initiale') }}</label>
                        <input type="number" step="0.0001" id="default_map_lng" name="default_map_lng" value="{{ old('default_map_lng', $mapSettings['default_map_lng'] ?? '-7.0926') }}" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="default_map_zoom">{{ __('Zoom initial') }}</label>
                        <input type="number" id="default_map_zoom" name="default_map_zoom" value="{{ old('default_map_zoom', $mapSettings['default_map_zoom'] ?? '6') }}" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="max_upload_mb">{{ __('Taille max photo (Mo)') }}</label>
                        <input type="number" id="max_upload_mb" name="max_upload_mb" value="{{ old('max_upload_mb', $mapSettings['max_upload_mb'] ?? '5') }}" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="max_images_per_report">{{ __('Max photos / dossier') }}</label>
                        <input type="number" id="max_images_per_report" name="max_images_per_report" value="{{ old('max_images_per_report', $mapSettings['max_images_per_report'] ?? '5') }}" class="form-control" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="checkbox-row">
                        <input type="checkbox" name="allow_public_registration" value="1" @checked(($mapSettings['allow_public_registration'] ?? '1') === '1')>
                        <span>{{ __('Autoriser l’inscription publique des citoyens') }}</span>
                    </label>
                </div>

                <div class="form-group">
                    <label class="checkbox-row">
                        <input type="checkbox" name="allow_department_claim" value="1" @checked(($mapSettings['allow_department_claim'] ?? '1') === '1')>
                        <span>{{ __('Permettre aux agents de prendre en charge les dossiers non assignés de leur service') }}</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary">{{ __('Enregistrer la configuration') }}</button>
            </form>
        </div>
    </div>

    <div>
        <div class="card admin-settings-status-card">
            <div class="card-header">
                <h2 class="card-title">{{ __('État des notifications e-mail & files d’attente') }}</h2>
            </div>
            <div class="card-body">
                <p style="font-size:0.88rem;margin-bottom:0.5rem;">
                    <strong>{{ __('Mailer actif :') }}</strong> <code>{{ $mailStatus['mailer'] }}</code>
                    @if (in_array($mailStatus['mailer'], ['log', 'array'], true))
                        <span class="badge badge-in-progress">{{ __('Mode développement (journalisation locale)') }}</span>
                    @endif
                </p>
                <p style="font-size:0.88rem;margin-bottom:0.5rem;"><strong>{{ __('Expéditeur :') }}</strong> <code>{{ $mailStatus['from'] }}</code></p>
                <p style="font-size:0.88rem;margin-bottom:0;"><strong>{{ __('Pilote de file d’attente :') }}</strong> <code>{{ $mailStatus['queue'] }}</code> ({{ __('exécuter en production') }} <code>php artisan queue:work</code>)</p>
            </div>
        </div>

        <div class="card admin-audit-card">
            <div class="card-header">
                <h2 class="card-title">{{ __('Journal d’audit administratif (25 derniers événements)') }}</h2>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="uc-table admin-audit-table">
                        <thead>
                            <tr>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Utilisateur') }}</th>
                                <th>{{ __('Action') }}</th>
                                <th>{{ __('IP') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($auditLogs as $log)
                                <tr>
                                    <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                    <td>{{ $log->user?->name ?? __('Système') }}</td>
                                    <td><code>{{ $log->action }}</code></td>
                                    <td>{{ $log->ip_address ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
