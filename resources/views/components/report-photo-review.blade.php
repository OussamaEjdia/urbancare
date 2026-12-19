@props(['report', 'image', 'alt'])

<div>
    <a href="{{ $image->url }}" target="_blank" rel="noopener" class="photo-card">
        <img src="{{ $image->url }}" alt="{{ $alt }}">
    </a>
    <p class="form-hint">
        {{ $image->is_public ? ($report->isPubliclyVisible() ? __('Publique') : __('Privée tant que le dossier n’est pas publié')) : __('Privée') }}
    </p>
    @if ($image->is_public || $report->status !== \App\Enums\ReportStatus::REJECTED)
        <form method="POST" action="{{ route('admin.reports.photos.visibility', [$report, $image]) }}">
            @csrf
            <input type="hidden" name="is_public" value="{{ $image->is_public ? 0 : 1 }}">
            <button type="submit" class="btn btn-outline btn-sm">
                {{ $image->is_public ? __('Retirer du public') : __('Autoriser la publication') }}
            </button>
        </form>
    @endif
</div>
