@extends('layouts.workspace')

@section('title', 'Gestion des utilisateurs | Admin UrbanCare')
@section('page_title', 'Utilisateurs, Agents et Administrateurs')
@section('page_subtitle', 'Créez, modifiez, activez ou suspendez les comptes de la plateforme')

@section('topbar_actions')
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">+ Nouvel utilisateur</a>
@endsection

@section('content')
<form method="GET" action="{{ route('admin.users.index') }}" class="filter-bar">
    <div>
        <label class="form-label" for="search">Recherche</label>
        <input type="text" id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Nom ou e-mail...">
    </div>
    <div>
        <label class="form-label" for="role">Rôle</label>
        <select id="role" name="role" class="form-select">
            <option value="">Tous les rôles</option>
            @foreach ($roles as $role)
                <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="department_id">Service</label>
        <select id="department_id" name="department_id" class="form-select">
            <option value="">Tous</option>
            @foreach ($departments as $dept)
                <option value="{{ $dept->id }}" @selected(($filters['department_id'] ?? '') == $dept->id)>{{ $dept->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="status">État du compte</label>
        <select id="status" name="status" class="form-select">
            <option value="">Tous</option>
            <option value="1" @selected(($filters['status'] ?? '') === '1')>Actif</option>
            <option value="0" @selected(($filters['status'] ?? '') === '0')>Désactivé</option>
        </select>
    </div>
    <div style="display:flex;gap:0.45rem;">
        <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline btn-sm">Réinitialiser</a>
    </div>
</form>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="uc-table">
                <thead>
                    <tr>
                        <th>Nom & E-mail</th>
                        <th>Rôle</th>
                        <th>Service / Ville</th>
                        <th>Activité</th>
                        <th>État</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $account)
                        <tr>
                            <td>
                                <div style="font-weight:600;">{{ $account->name }}</div>
                                <div style="font-size:0.78rem;color:var(--uc-text-subtle);">{{ $account->email }}</div>
                            </td>
                            <td><span class="badge badge-neutral">{{ $account->role->label() }}</span></td>
                            <td>
                                <div>{{ $account->department?->name ?? '-' }}</div>
                                <div style="font-size:0.78rem;color:var(--uc-text-subtle);">{{ $account->city?->name ?? 'Maroc' }}</div>
                            </td>
                            <td>
                                @if ($account->isAgent())
                                    {{ $account->assigned_reports_count }} affecté(s)
                                @else
                                    {{ $account->reports_count }} signalement(s)
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $account->is_active ? 'badge-resolved' : 'badge-rejected' }}">
                                    {{ $account->is_active ? 'Actif' : 'Désactivé' }}
                                </span>
                            </td>
                            <td style="display:flex;gap:0.4rem;flex-wrap:wrap;">
                                <a href="{{ route('admin.users.edit', $account) }}" class="btn btn-outline btn-sm">Modifier</a>
                                @if ($account->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.toggle-active', $account) }}" style="margin:0;">
                                        @csrf
                                        <button type="submit" class="btn {{ $account->is_active ? 'btn-danger' : 'btn-success' }} btn-sm">
                                            {{ $account->is_active ? 'Désactiver' : 'Activer' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </div>
</div>
@endsection
