@extends('layouts.workspace')

@section('title', __('Category Management | UrbanCare'))
@section('page_title', __('Category Management'))
@section('page_subtitle', __('Find and manage report categories'))

@section('content')
<div class="category-management-page">
    <header class="category-management-heading">
        <div>
            <h1>{{ __('Category Management') }}</h1>
            <p>{{ __('Find and manage report categories.') }}</p>
        </div>
        <button type="button" class="btn btn-primary" data-category-add-toggle aria-expanded="{{ old('_category_form') === 'create' && $errors->any() ? 'true' : 'false' }}" aria-controls="category-create-panel">
            <x-icon name="plus" size="17" />
            <span>{{ __('Add Category') }}</span>
        </button>
    </header>

    <section id="category-create-panel" class="category-create-panel" @if (!(old('_category_form') === 'create' && $errors->any())) hidden @endif aria-labelledby="category-create-title">
        <h2 id="category-create-title">{{ __('Add a category') }}</h2>
        <form method="POST" action="{{ route('admin.categories.store') }}" data-loading-submit class="category-short-form">
            @csrf
            <input type="hidden" name="_category_form" value="create">
            <div class="category-short-form-fields">
                <div class="form-group">
                    <label class="form-label" for="new-category-name">{{ __('Name') }} <span class="required-mark">*</span></label>
                    <input type="text" id="new-category-name" name="name" value="{{ old('_category_form') === 'create' ? old('name') : '' }}" class="form-control" maxlength="120" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="new-category-description">{{ __('Description') }}</label>
                    <input type="text" id="new-category-description" name="description" value="{{ old('_category_form') === 'create' ? old('description') : '' }}" class="form-control" maxlength="1000">
                </div>
            </div>

            <details class="category-advanced-settings">
                <summary>{{ __('More settings') }}</summary>
                <div class="category-advanced-fields">
                    <div class="form-group">
                        <label class="form-label" for="new-category-department">{{ __('Default service') }}</label>
                        <select id="new-category-department" name="default_department_id" class="form-select">
                            <option value="">{{ __('None') }}</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected(old('_category_form') === 'create' && old('default_department_id') == $department->id)>{{ \App\Support\CatalogText::label($department->name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="new-category-color">{{ __('Color') }}</label>
                        <input type="text" id="new-category-color" name="color" value="{{ old('_category_form') === 'create' ? old('color', '#087F8C') : '#087F8C' }}" class="form-control" maxlength="20" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="new-category-order">{{ __('Display order') }}</label>
                        <input type="number" id="new-category-order" name="sort_order" value="{{ old('_category_form') === 'create' ? old('sort_order', 10) : 10 }}" class="form-control" min="0" max="999">
                    </div>
                </div>
            </details>

            <div class="category-form-actions">
                <button type="submit" class="btn btn-primary">{{ __('Add Category') }}</button>
                <button type="button" class="btn btn-outline" data-category-create-cancel>{{ __('Cancel') }}</button>
            </div>
        </form>
    </section>

    <div class="category-list-toolbar">
        <h2>{{ __('Categories') }} <span>({{ $categories->count() }})</span></h2>
        <label class="category-search">
            <x-icon name="search" size="18" />
            <span class="sr-only">{{ __('Search categories') }}</span>
            <input type="search" data-category-search placeholder="{{ __('Search categories…') }}" autocomplete="off">
        </label>
    </div>

    <div class="table-responsive category-table-responsive">
        <table class="uc-table category-management-table">
            <thead>
                <tr>
                    <th scope="col">{{ __('Name') }}</th>
                    <th scope="col">{{ __('Description') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                    <th scope="col">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody data-category-table-body>
                @forelse ($categories as $category)
                    @php
                        $editFormMatchesOld = old('_category_form') === 'edit' && old('_category_id') == $category->id;
                        $searchText = \Illuminate\Support\Str::lower($category->name.' '.$category->description);
                    @endphp
                    <tr data-category-main-row data-category-key="{{ $category->id }}" data-search-text="{{ $searchText }}">
                        <td data-label="{{ __('Name') }}"><strong class="category-name">{{ \App\Support\CatalogText::label($category->name) }}</strong></td>
                        <td data-label="{{ __('Description') }}"><span class="category-description">{{ \App\Support\CatalogText::label($category->description) ?: '—' }}</span></td>
                        <td data-label="{{ __('Status') }}"><span class="category-status {{ $category->is_active ? 'is-active' : 'is-inactive' }}">{{ $category->is_active ? __('Active') : __('Inactive') }}</span></td>
                        <td data-label="{{ __('Actions') }}">
                            <div class="category-row-actions">
                                <button type="button" class="category-icon-button" data-category-edit-toggle aria-controls="category-edit-{{ $category->id }}" aria-expanded="{{ $editFormMatchesOld ? 'true' : 'false' }}" title="{{ __('Modifier :category', ['category' => \App\Support\CatalogText::label($category->name)]) }}" aria-label="{{ __('Modifier :category', ['category' => \App\Support\CatalogText::label($category->name)]) }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5 4 4M4 20l4.5-1 11-11a2.1 2.1 0 0 0-3-3l-11 11L4 20Z"/><path d="M13.5 6.5 17.5 10.5"/></svg>
                                </button>
                                @if ($category->reports_count > 0)
                                    <span class="category-delete-wrap" title="{{ __('Cette catégorie est utilisée par :count signalement(s). Réaffectez-les avant de la supprimer.', ['count' => $category->reports_count]) }}">
                                        <button type="button" class="category-icon-button is-danger" aria-label="{{ __('Supprimer :category', ['category' => \App\Support\CatalogText::label($category->name)]) }} unavailable" disabled>
                                            <x-icon name="trash" size="17" />
                                        </button>
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="{{ __('Supprimer « :category » ? Cette action est irréversible.', ['category' => \App\Support\CatalogText::label($category->name)]) }}" data-loading-submit>
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="category-icon-button is-danger" title="{{ __('Supprimer :category', ['category' => \App\Support\CatalogText::label($category->name)]) }}" aria-label="{{ __('Supprimer :category', ['category' => \App\Support\CatalogText::label($category->name)]) }}">
                                            <x-icon name="trash" size="17" />
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    <tr id="category-edit-{{ $category->id }}" class="category-edit-row" data-category-detail-row data-category-key="{{ $category->id }}" @if (!$editFormMatchesOld) hidden @endif>
                        <td colspan="4" data-label="{{ __('Edit category') }}">
                            <form method="POST" action="{{ route('admin.categories.update', $category) }}" data-loading-submit class="category-short-form">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="_category_form" value="edit">
                                <input type="hidden" name="_category_id" value="{{ $category->id }}">
                                <input type="hidden" name="is_active" value="0">
                                @php($editValue = fn (string $key, mixed $fallback) => $editFormMatchesOld ? old($key, $fallback) : $fallback)
                                <div class="category-short-form-fields">
                                    <div class="form-group">
                                        <label class="form-label" for="category-name-{{ $category->id }}">{{ __('Name') }} <span class="required-mark">*</span></label>
                                        <input type="text" id="category-name-{{ $category->id }}" name="name" value="{{ $editValue('name', \App\Support\CatalogText::label($category->name)) }}" class="form-control" maxlength="120" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="category-description-{{ $category->id }}">{{ __('Description') }}</label>
                                        <input type="text" id="category-description-{{ $category->id }}" name="description" value="{{ $editValue('description', \App\Support\CatalogText::label($category->description)) }}" class="form-control" maxlength="1000">
                                    </div>
                                    <label class="category-active-toggle" for="category-active-{{ $category->id }}">
                                        <input type="checkbox" id="category-active-{{ $category->id }}" name="is_active" value="1" @checked($editValue('is_active', $category->is_active ? '1' : '0'))>
                                        <span>{{ __('Active') }}</span>
                                    </label>
                                </div>

                                <details class="category-advanced-settings">
                                    <summary>{{ __('More settings') }}</summary>
                                    <div class="category-advanced-fields">
                                        <div class="form-group">
                                            <label class="form-label" for="category-department-{{ $category->id }}">{{ __('Default service') }}</label>
                                            <select id="category-department-{{ $category->id }}" name="default_department_id" class="form-select">
                                                <option value="">{{ __('None') }}</option>
                                                @foreach ($departments as $department)
                                                    <option value="{{ $department->id }}" @selected($editValue('default_department_id', $category->default_department_id) == $department->id)>{{ \App\Support\CatalogText::label($department->name) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label" for="category-color-{{ $category->id }}">{{ __('Color') }}</label>
                                            <input type="text" id="category-color-{{ $category->id }}" name="color" value="{{ $editValue('color', $category->color) }}" class="form-control" maxlength="20" required>
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label" for="category-order-{{ $category->id }}">{{ __('Display order') }}</label>
                                            <input type="number" id="category-order-{{ $category->id }}" name="sort_order" value="{{ $editValue('sort_order', $category->sort_order) }}" class="form-control" min="0" max="999">
                                        </div>
                                    </div>
                                </details>

                                <div class="category-form-actions">
                                    <button type="submit" class="btn btn-primary">{{ __('Save changes') }}</button>
                                    <button type="button" class="btn btn-outline" data-category-edit-cancel>{{ __('Cancel') }}</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr data-category-empty>
                        <td colspan="4" class="category-empty-state">{{ __('No categories yet. Add one to get started.') }}</td>
                    </tr>
                @endforelse
                @if ($categories->isNotEmpty())
                    <tr data-category-no-results hidden>
                        <td colspan="4" class="category-empty-state">{{ __('No categories match your search.') }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const addToggle = document.querySelector('[data-category-add-toggle]');
    const createPanel = document.getElementById('category-create-panel');
    const search = document.querySelector('[data-category-search]');
    const tableBody = document.querySelector('[data-category-table-body]');
    if (!tableBody) return;

    const mainRows = [...tableBody.querySelectorAll('[data-category-main-row]')];
    const noResults = tableBody.querySelector('[data-category-no-results]');
    const normalize = (value) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase();
    const closeEditRows = () => {
        tableBody.querySelectorAll('[data-category-detail-row]').forEach((row) => {
            row.hidden = true;
            row.dataset.open = 'false';
        });
        tableBody.querySelectorAll('[data-category-edit-toggle]').forEach((button) => button.setAttribute('aria-expanded', 'false'));
    };

    if (addToggle && createPanel) {
        addToggle.addEventListener('click', () => {
            const open = createPanel.hidden;
            createPanel.hidden = !open;
            addToggle.setAttribute('aria-expanded', String(open));
            if (open) createPanel.querySelector('input[name="name"]')?.focus();
        });
        createPanel.querySelector('[data-category-create-cancel]')?.addEventListener('click', () => {
            createPanel.hidden = true;
            addToggle.setAttribute('aria-expanded', 'false');
            addToggle.focus();
        });
    }

    tableBody.addEventListener('click', (event) => {
        const editButton = event.target.closest('[data-category-edit-toggle]');
        if (editButton) {
            const row = document.getElementById(editButton.getAttribute('aria-controls'));
            const open = row?.hidden ?? false;
            closeEditRows();
            if (row && open) {
                row.hidden = false;
                row.dataset.open = 'true';
                editButton.setAttribute('aria-expanded', 'true');
                row.querySelector('input[name="name"]')?.focus();
            }
            return;
        }

        if (event.target.closest('[data-category-edit-cancel]')) {
            const row = event.target.closest('[data-category-detail-row]');
            if (row) {
                row.hidden = true;
                row.dataset.open = 'false';
                tableBody.querySelector(`[aria-controls="${row.id}"]`)?.setAttribute('aria-expanded', 'false');
                tableBody.querySelector(`[aria-controls="${row.id}"]`)?.focus();
            }
        }
    });

    search?.addEventListener('input', () => {
        const query = normalize(search.value.trim());
        let visible = 0;
        mainRows.forEach((row) => {
            const matches = normalize(row.dataset.searchText).includes(query);
            const detailRow = tableBody.querySelector(`[data-category-detail-row][data-category-key="${row.dataset.categoryKey}"]`);
            row.hidden = !matches;
            if (detailRow?.matches('[data-category-detail-row]')) detailRow.hidden = !matches || detailRow.dataset.open !== 'true';
            if (matches) visible++;
        });
        if (noResults) noResults.hidden = visible > 0;
    });
});
</script>
@endpush
