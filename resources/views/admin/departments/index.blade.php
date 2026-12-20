@extends('layouts.workspace')

@section('title', __('Services municipaux | Admin UrbanCare'))
@section('page_title', __('Services municipaux'))
@section('page_subtitle', __('Gérez les directions et services techniques en charge des interventions'))

@section('content')
<div class="services-management">
    <section class="card services-list-panel">
        <div class="card-header">
            <div class="services-panel-title">
                <span class="services-eyebrow">{{ __('Organisation municipale') }}</span>
                <h2 class="card-title">{{ __('Services enregistrés') }}</h2>
            </div>
            <span class="services-total">{{ $departments->count() }} {{ __('services') }}</span>
        </div>
        <div class="card-body services-list-body">
            @foreach ($departments as $dept)
                <form method="POST" action="{{ route('admin.departments.update', $dept) }}" class="service-record">
                    @csrf
                    @method('PUT')
                    <div class="service-record-heading">
                        <div class="service-record-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($dept->code, 0, 2)) }}</div>
                        <div class="service-record-title">
                            <span class="service-record-code">{{ $dept->code }}</span>
                            <h3>{{ $dept->name }}</h3>
                        </div>
                        <span class="service-state {{ $dept->is_active ? 'is-active' : 'is-inactive' }}">
                            <i aria-hidden="true"></i>{{ $dept->is_active ? __('Actif') : __('Inactif') }}
                        </span>
                    </div>
                    <div class="service-fields-grid">
                        <div class="form-group">
                            <label class="form-label" for="service-name-{{ $dept->id }}">{{ __('Nom') }}</label>
                            <input id="service-name-{{ $dept->id }}" type="text" name="name" value="{{ $dept->name }}" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="service-code-{{ $dept->id }}">{{ __('Code') }}</label>
                            <input id="service-code-{{ $dept->id }}" type="text" name="code" value="{{ $dept->code }}" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="service-email-{{ $dept->id }}">{{ __('Email') }}</label>
                            <input id="service-email-{{ $dept->id }}" type="email" name="email" value="{{ $dept->email }}" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="service-phone-{{ $dept->id }}">{{ __('Téléphone') }}</label>
                            <input id="service-phone-{{ $dept->id }}" type="text" name="phone" value="{{ $dept->phone }}" class="form-control">
                        </div>
                        <div class="form-group service-description-field">
                            <label class="form-label" for="service-description-{{ $dept->id }}">{{ __('Description') }}</label>
                            <textarea id="service-description-{{ $dept->id }}" name="description" class="form-control" rows="2">{{ $dept->description }}</textarea>
                        </div>
                    </div>
                    <div class="service-record-footer">
                        <div class="service-record-controls">
                            <label class="checkbox-row service-active-toggle">
                                <input type="checkbox" name="is_active" value="1" @checked($dept->is_active)>
                                <span>{{ __('Actif') }}</span>
                            </label>
                            <span class="service-metric"><strong>{{ $dept->agents_count }}</strong> {{ __('agent(s)') }}</span>
                            <span class="service-metric"><strong>{{ $dept->reports_count }}</strong> {{ __('dossier(s)') }}</span>
                        </div>
                        <button type="submit" class="btn btn-outline btn-sm service-save-btn">{{ __('Enregistrer') }}</button>
                    </div>
                </form>
            @endforeach
        </div>
    </section>

    <section class="card services-create-panel">
        <div class="card-header">
            <div class="services-panel-title">
                <span class="services-eyebrow">{{ __('Nouveau service') }}</span>
                <h2 class="card-title">{{ __('Ajouter un service municipal') }}</h2>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.departments.store') }}" data-loading-submit class="service-create-form">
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
    </section>
</div>
@endsection
