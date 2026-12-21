@extends('layouts.workspace')

@section('title', __('Exports CSV & PDF | Admin UrbanCare'))
@section('page_title', __('Exportation des signalements'))
@section('page_subtitle', __('Préparez des données claires pour le suivi et le partage'))

@section('content')
    <div class="admin-exports-page">
        <header class="exports-hero">
            <div class="exports-hero-copy">
                <span class="exports-eyebrow">{{ __('Rapports & données') }}</span>
                <h2>{{ __('Vos signalements, prêts à partager') }}</h2>
                <p>{{ __('Affinez les critères puis choisissez un format adapté à votre usage.') }}</p>
                <div class="exports-hero-note"><x-icon name="info" size="15" />{{ __('Les mêmes filtres sont appliqués aux deux formats.') }}</div>
            </div>
            <div class="exports-preview-card" aria-live="polite">
                <span class="exports-preview-icon"><x-icon name="reports" size="19" /></span>
                <span class="exports-preview-label">{{ __('Dossiers correspondants') }}</span>
                <strong>{{ number_format($previewCount, 0, ',', ' ') }}</strong>
                <small>{{ __('selon les critères actuels') }}</small>
            </div>
        </header>

        <section class="card exports-filter-card" aria-labelledby="exports-filter-title">
            <div class="card-header exports-section-header">
                <span class="exports-section-icon"><x-icon name="settings" size="18" /></span>
                <div>
                    <h2 class="card-title" id="exports-filter-title">{{ __('Critères de sélection') }}</h2>
                    <p>{{ __('Combinez les filtres pour cibler les dossiers à exporter.') }}</p>
                </div>
                <a href="{{ route('admin.exports.index') }}" class="exports-reset-link"><x-icon name="close" size="15" />{{ __('Effacer les filtres') }}</a>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.exports.index') }}" class="exports-filter-form">
                    <div class="exports-filter-grid">
                        <div class="exports-field">
                            <label class="form-label" for="status">{{ __('Statut') }}</label>
                            <select id="status" name="status" class="form-select">
                                <option value="">{{ __('Tous les statuts') }}</option>
                                @foreach ($statuses as $st)
                                    <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="exports-field">
                            <label class="form-label" for="category_id">{{ __('Catégorie') }}</label>
                            <select id="category_id" name="category_id" class="form-select">
                                <option value="">{{ __('Toutes les catégories') }}</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected(($filters['category_id'] ?? '') == $cat->id)>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="exports-field">
                            <label class="form-label" for="city_id">{{ __('Ville') }}</label>
                            <select id="city_id" name="city_id" class="form-select">
                                <option value="">{{ __('Toutes les villes') }}</option>
                                @foreach ($cities as $city)
                                    <option value="{{ $city->id }}" @selected(($filters['city_id'] ?? '') == $city->id)>{{ $city->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="exports-field">
                            <label class="form-label" for="department_id">{{ __('Service municipal') }}</label>
                            <select id="department_id" name="department_id" class="form-select">
                                <option value="">{{ __('Tous les services') }}</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}" @selected(($filters['department_id'] ?? '') == $dept->id)>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="exports-field">
                            <label class="form-label" for="date_from">{{ __('Date de début') }}</label>
                            <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control">
                        </div>
                        <div class="exports-field">
                            <label class="form-label" for="date_to">{{ __('Date de fin') }}</label>
                            <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control">
                        </div>
                    </div>

                    <div class="exports-filter-footer">
                        <p><x-icon name="info" size="15" />{{ __('Le nombre de dossiers sera actualisé après aperçu.') }}</p>
                        <button type="submit" class="btn btn-primary exports-preview-button"><x-icon name="search" size="16" />{{ __('Aperçu des résultats') }}</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="exports-download-section" aria-labelledby="exports-download-title">
            <div class="exports-download-heading">
                <div>
                    <span class="exports-eyebrow">{{ __('Téléchargement') }}</span>
                    <h2 id="exports-download-title">{{ __('Choisissez votre format') }}</h2>
                    <p>{{ __('Le compteur ci-dessus correspond aux résultats de votre sélection.') }}</p>
                </div>
                @if ($previewCount > 250)
                    <div class="exports-pdf-limit-note"><x-icon name="info" size="16" /><span>{{ __('Le PDF contient au maximum 250 dossiers. Le CSV inclut tous les résultats.') }}</span></div>
                @endif
            </div>

            <div class="exports-download-grid">
                <a href="{{ route('admin.exports.csv', $filters) }}" class="exports-download-card is-csv">
                    <div class="exports-download-topline">
                        <span class="exports-format-tag">{{ __('CSV · UTF-8') }}</span>
                        <span class="exports-download-icon"><x-icon name="export" size="21" /></span>
                    </div>
                    <h3>{{ __('Tableur CSV') }}</h3>
                    <p>{{ __('Export complet, compatible avec Excel et les logiciels de tableur.') }}</p>
                    <div class="exports-download-footer">
                        <span>{{ number_format($previewCount, 0, ',', ' ') }} {{ __('dossier(s)') }}</span>
                        <span class="exports-download-action">{{ __('Télécharger') }}<x-icon name="arrow" size="16" /></span>
                    </div>
                </a>

                <a href="{{ route('admin.exports.pdf', $filters) }}" class="exports-download-card is-pdf">
                    <div class="exports-download-topline">
                        <span class="exports-format-tag">{{ __('PDF · A4 paysage') }}</span>
                        <span class="exports-download-icon"><x-icon name="reports" size="21" /></span>
                    </div>
                    <h3>{{ __('Rapport PDF') }}</h3>
                    <p>{{ __('Synthèse soignée avec indicateurs et liste des signalements filtrés.') }}</p>
                    <div class="exports-download-footer">
                        <span>{{ $previewCount > 250 ? __('Jusqu’à 250 dossiers') : number_format($previewCount, 0, ',', ' ').' '.__('dossier(s)') }}</span>
                        <span class="exports-download-action">{{ __('Télécharger') }}<x-icon name="arrow" size="16" /></span>
                    </div>
                </a>
            </div>
        </section>
    </div>
@endsection
