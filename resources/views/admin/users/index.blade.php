@extends('layouts.workspace')

@section('title', __('Gestion des utilisateurs | UrbanCare'))
@section('page_title', __('Utilisateurs et agents'))
@section('page_subtitle', __('Gestion des comptes de la plateforme'))

@section('content')
<div class="users-management">
    <header class="users-hero">
        <div class="users-hero-icon"><x-icon name="users" size="27" /></div>
        <div class="users-hero-copy">
            <span class="users-eyebrow">{{ __('Administration') }}</span>
            <h1>{{ __('Utilisateurs et agents') }}</h1>
            <p>{{ __('Consultez les comptes, leurs rôles et leur activité sur UrbanCare.') }}</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary users-create">
            <x-icon name="plus" size="18" /> {{ __('Nouvel utilisateur') }}
        </a>
    </header>

    <section class="users-stats" aria-label="{{ __('Vue d’ensemble des comptes') }}">
        <a class="users-stat {{ empty($filters['role']) ? 'is-selected' : '' }}" href="{{ route('admin.users.index') }}">
            <span class="users-stat-icon"><x-icon name="users" size="20" /></span>
            <span class="users-stat-copy">
                <span>{{ __('Tous les comptes') }}</span>
                <strong>{{ $roleStats->sum('total') }}</strong>
                <small>{{ $roleStats->sum('active') }} {{ __('Actifs') }}</small>
            </span>
        </a>
        @foreach ($roles as $role)
            <a class="users-stat users-role-{{ $role->value }} {{ ($filters['role'] ?? '') === $role->value ? 'is-selected' : '' }}"
               href="{{ route('admin.users.index', ['role' => $role->value]) }}">
                <span class="users-stat-icon">
                    <x-icon :name="match ($role) {
                        \App\Enums\UserRole::ADMIN => 'settings',
                        \App\Enums\UserRole::AGENT => 'services',
                        default => 'profile',
                    }" size="20" />
                </span>
                <span class="users-stat-copy">
                    <span>{{ $role->label() }}</span>
                    <strong>{{ $roleStats->get($role->value)?->total ?? 0 }}</strong>
                    <small>{{ $roleStats->get($role->value)?->active ?? 0 }} {{ __('Actifs') }}</small>
                </span>
            </a>
        @endforeach
    </section>

    <section class="users-panel" aria-labelledby="users-list-title">
        <div class="users-panel-heading">
            <div>
                <span class="users-eyebrow">{{ __('Annuaire') }}</span>
                <h2 id="users-list-title">{{ __('Liste des comptes') }}</h2>
            </div>
            <span class="users-result-count">{{ __('Résultats') }} ({{ $users->total() }})</span>
        </div>

        <form method="GET" action="{{ route('admin.users.index') }}" class="users-filters">
            <div class="users-search-field">
                <label class="form-label" for="search">{{ __('Recherche') }}</label>
                <div class="users-search-input">
                    <x-icon name="search" size="18" />
                    <input type="search" id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="{{ __('Nom ou e-mail') }}">
                </div>
            </div>
            <div>
                <label class="form-label" for="role">{{ __('Rôle') }}</label>
                <select id="role" name="role" class="form-select">
                    <option value="">{{ __('Tous les rôles') }}</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="department_id">{{ __('Service') }}</label>
                <select id="department_id" name="department_id" class="form-select">
                    <option value="">{{ __('Tous les services') }}</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(($filters['department_id'] ?? '') == $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="status">{{ __('État') }}</label>
                <select id="status" name="status" class="form-select">
                    <option value="">{{ __('Tous les états') }}</option>
                    <option value="1" @selected(($filters['status'] ?? '') === '1')>{{ __('Actif') }}</option>
                    <option value="0" @selected(($filters['status'] ?? '') === '0')>{{ __('Désactivé') }}</option>
                </select>
            </div>
            <div class="users-filter-actions">
                <button type="submit" class="btn btn-primary">{{ __('Filtrer') }}</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline">{{ __('Effacer') }}</a>
            </div>
        </form>

        <div class="users-table-wrap">
            <table class="users-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Compte') }}</th>
                        <th scope="col">{{ __('Rôle') }}</th>
                        <th scope="col">{{ __('Service / Ville') }}</th>
                        <th scope="col">{{ __('Activité') }}</th>
                        <th scope="col">{{ __('État') }}</th>
                        <th scope="col">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $account)
                        <tr>
                            <td class="users-account-cell" data-label="{{ __('Compte') }}">
                                <div class="users-account">
                                    <span class="users-avatar users-role-{{ $account->role->value }}" aria-hidden="true">
                                        {{ collect(preg_split('/\s+/', trim($account->name)))->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->join('') }}
                                    </span>
                                    <span class="users-account-text">
                                        <strong>{{ $account->name }}</strong>
                                        <small>{{ $account->email }}</small>
                                    </span>
                                </div>
                            </td>
                            <td data-label="{{ __('Rôle') }}">
                                <span class="users-role-badge users-role-{{ $account->role->value }}">{{ $account->role->label() }}</span>
                            </td>
                            <td data-label="{{ __('Service / Ville') }}">
                                <div class="users-cell-main">{{ \App\Support\CatalogText::label($account->department?->name) ?? '—' }}</div>
                                <small>{{ $account->city?->name ?? __('Maroc') }}</small>
                            </td>
                            <td data-label="{{ __('Activité') }}">
                                <span class="users-cell-main">{{ $account->isAgent() ? $account->assigned_reports_count : $account->reports_count }}</span>
                                <small>{{ $account->isAgent() ? __('Affectation(s)') : __('Signalement(s)') }}</small>
                            </td>
                            <td data-label="{{ __('État') }}">
                                <span class="users-status {{ $account->is_active ? 'is-active' : 'is-inactive' }}">
                                    <i aria-hidden="true"></i>{{ $account->is_active ? __('Actif') : __('Désactivé') }}
                                </span>
                            </td>
                            <td class="users-actions-cell" data-label="{{ __('Actions') }}">
                                <div class="users-row-actions">
                                    <a href="{{ route('admin.users.edit', $account) }}" class="btn btn-outline btn-sm">{{ __('Modifier') }}</a>
                                    @if ($account->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.toggle-active', $account) }}">
                                            @csrf
                                            <button type="submit" class="users-toggle {{ $account->is_active ? 'is-deactivate' : 'is-activate' }}">
                                                {{ $account->is_active ? __('Désactiver') : __('Activer') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="users-empty-row">
                            <td colspan="6">
                                <div class="users-empty">
                                    <x-icon name="search" size="24" />
                                    <strong>{{ __('Aucun compte trouvé') }}</strong>
                                    <span>{{ __('Modifiez vos filtres ou affichez tous les comptes.') }}</span>
                                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline btn-sm">{{ __('Effacer les filtres') }}</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="users-pagination">{{ $users->links() }}</div>
    </section>
</div>
@endsection
