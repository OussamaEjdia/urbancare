@extends('layouts.workspace')

@section('title', 'Catégories de signalements | Admin UrbanCare')
@section('page_title', 'Catégories d’anomalies urbaines')
@section('page_subtitle', 'Configurez les catégories et leur service technique par défaut')

@section('content')
<div class="admin-split-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Catégories existantes ({{ $categories->count() }})</h2>
        </div>
        <div class="card-body">
            @foreach ($categories as $category)
                <form method="POST" action="{{ route('admin.categories.update', $category) }}" style="border:1px solid var(--uc-border);border-radius:var(--uc-radius-sm);padding:1rem;margin-bottom:0.85rem;">
                    @csrf
                    @method('PUT')
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Nom</label>
                            <input type="text" name="name" value="{{ $category->name }}" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Service par défaut</label>
                            <select name="default_department_id" class="form-select">
                                <option value="">Aucun</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}" @selected($category->default_department_id == $dept->id)>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Couleur (Hex)</label>
                            <input type="text" name="color" value="{{ $category->color }}" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ordre</label>
                            <input type="number" name="sort_order" value="{{ $category->sort_order }}" class="form-control">
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;">
                        <div style="display:flex;gap:0.8rem;align-items:center;font-size:0.82rem;color:var(--uc-text-muted);">
                            <label class="checkbox-row">
                                <input type="checkbox" name="is_active" value="1" @checked($category->is_active)>
                                <span>Active</span>
                            </label>
                            <span>{{ $category->reports_count }} signalement(s)</span>
                        </div>
                        <button type="submit" class="btn btn-outline btn-sm">Mettre à jour</button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Nouvelle catégorie</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.categories.store') }}" data-loading-submit>
                @csrf
                <div class="form-group">
                    <label class="form-label" for="name">Nom <span class="required-mark">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="default_department_id">Service technique par défaut</label>
                    <select id="default_department_id" name="default_department_id" class="form-select">
                        <option value="">Aucun</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="color">Couleur</label>
                        <input type="text" id="color" name="color" value="#087F8C" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sort_order">Ordre</label>
                        <input type="number" id="sort_order" name="sort_order" value="10" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="description">Description</label>
                    <textarea id="description" name="description" class="form-control"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Ajouter la catégorie</button>
            </form>
        </div>
    </div>
</div>
@endsection
