@php
    $allowInternal = $allowInternal ?? false;
    $commentUrl = $commentUrl ?? null;
    $comments = $report->publicComments;
@endphp

@include('reports.partials.report-reactions')

<section class="card report-discussion" aria-labelledby="report-discussion-title">
    <div class="card-header">
        <h2 class="card-title" id="report-discussion-title">{{ __('Commentaires publics') }} <span class="discussion-count">{{ $comments->count() }}</span></h2>
    </div>
    <div class="card-body">
        <div class="discussion-list">
            @forelse ($comments as $comment)
                @php
                    $author = $comment->user;
                    $isReporter = $comment->user_id === $report->reporter_id;
                    $role = $author?->role;
                    $roleClass = $role?->value ?? 'unknown';
                @endphp
                <article class="discussion-comment">
                    <div class="discussion-comment-header">
                        <div class="discussion-author">
                            <strong>{{ $author?->publicCommentName() ?? __('Service municipal') }}</strong>
                            @if ($isReporter)
                                <span class="discussion-role discussion-role-reporter">{{ __('Reporter') }}</span>
                            @endif
                            @if (! $isReporter || ($role && ! $author->isDeclarant()))
                                <span class="discussion-role discussion-role-{{ $roleClass }}">
                                    {{ match ($role) {
                                        \App\Enums\UserRole::DECLARANT => 'Citoyen',
                                        \App\Enums\UserRole::ADMIN => 'Administrateur',
                                        \App\Enums\UserRole::AGENT => 'Agent municipal',
                                        default => 'Service municipal',
                                    } }}
                                </span>
                            @endif
                        </div>
                        <time datetime="{{ $comment->created_at?->toIso8601String() }}">{{ $comment->created_at?->format('d/m/Y H:i') }}</time>
                    </div>
                    <p class="discussion-content" dir="auto">{{ $comment->content }}</p>
                    @include('reports.partials.reaction-picker', ['targetType' => 'comment', 'targetId' => $comment->id])
                </article>
            @empty
                <p class="discussion-empty">{{ __('Aucun commentaire public pour le moment.') }}</p>
            @endforelse
        </div>

        @auth
            @if ($commentUrl)
                <form method="POST" action="{{ $commentUrl }}" class="discussion-form" data-comment-form data-loading-submit>
                    @csrf
                    <input type="hidden" name="submission_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <div class="form-group">
                        <label class="form-label" for="discussion-content">{{ __('Ajouter un commentaire') }}</label>
                        <textarea id="discussion-content" name="content" class="form-control" placeholder="{{ __('Écrire un commentaire...') }}" minlength="2" maxlength="2000" rows="4" required dir="auto">{{ old('content') }}</textarea>
                        @error('content') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    @if ($allowInternal)
                        <label class="checkbox-row discussion-internal-option">
                            <input type="checkbox" name="is_internal" value="1">
                            <span>{{ __('Note interne (invisible pour le citoyen)') }}</span>
                        </label>
                    @endif
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('Publier le commentaire') }}</button>
                </form>
            @endif
        @else
            @if ($commentUrl)
                <p class="discussion-empty"><a href="{{ route('login') }}" class="btn btn-outline btn-sm">{{ __('Connectez-vous pour commenter') }}</a></p>
            @endif
        @endauth
    </div>
</section>
