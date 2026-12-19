@extends('layouts.workspace')

@section('title', __('Services municipaux | Admin UrbanCare'))
@section('page_title', __('Services municipaux'))
@section('page_subtitle', __('Gérez les directions et services techniques en charge des interventions'))

@section('content')
<div class="admin-split-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"> {{ __('Services enregistrés') }} ({{ $departments->count() }})</h2>
        </div>
        <div class="card-body">
            @foreach ($departments as $dept)
                <form method="POST" action="{{ route('admin.departments.update', $dept) }}" style="border:1px solid var(--uc-border);border-radius:var(--uc-radius-sm);padding:1rem;margin-bottom:0.85rem;">
                    @csrf
                    @method('PUT')
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">{{ __('Nom') }}</label>
                            <input type="text" name="name" value="{{ $dept->name }}" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('Code') }}</label>
                            <input type="text" name="code" value="{{ $dept->code }}" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('Email') }}</label>
                            <input type="email" name="email" value="{{ $dept->email }}" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('Téléphone') }}</label>
                            <input type="text" name="phone" value="{{ $dept->phone }}" class="form-control">
                        </div>
                        <div class="form-group form-group-full">
                            <label class="form-label">{{ __('Description') }}</label>
                            <input type="text" name="description" value="{{ $dept->description }}" class="form-control">
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;">
                        <div style="display:flex;gap:0.8rem;align-items:center;font-size:0.82rem;color:var(--uc-text-muted);">
                            <label class="checkbox-row">
                                <input type="checkbox" name="is_active" value="1" @checked($dept->is_active)>
                                <span>{{ __('Actif') }}</span>
                            </label>
                            <span>{{ $dept->agents_count }} agent(s) &bull; {{ $dept->reports_count }} dossier(s)</span>
                        </div>
                        <button type="submit" class="btn btn-outline btn-sm">{{ __('Enregistrer') }}</button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">{{ __('Ajouter un service municipal') }}</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.departments.store') }}" data-loading-submit>
                @csrf
                <div class="form-group">
                    <label class="form-label" for="name">{{ __('Nom du service') }} <span class="required-mark">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" required placeholder="{{ __('Ex : Service d’urbanisme') }}">
                </div>
                <div class="form-group">
                    <label class="form-label" for="code">{{ __('Code unique') }} <span class="required-mark">*</span></label>
                    <input type="text" id="code" name="code" class="form-control" required placeholder="{{ __('URBANISME') }}">
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">{{ __('E-mail de contact') }}</label>
                    <input type="email" id="email" name="email" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label" for="phone">{{ __('Téléphone') }}</label>
                    <input type="text" id="phone" name="phone" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label" for="description">{{ __('Description des missions') }}</label>
                    <textarea id="description" name="description" class="form-control"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">{{ __('Créer le service') }}</button>
            </form>
        </div>
    </div>
</div>
@endsection
