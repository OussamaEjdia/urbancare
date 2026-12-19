@if ($report->internalComments->isNotEmpty())
    <section class="card report-discussion" style="margin-top:1rem;">
        <div class="card-header"><h2 class="card-title">{{ __('Notes internes') }}</h2></div>
        <div class="card-body discussion-list">
            @foreach ($report->internalComments as $comment)
                <article class="discussion-comment discussion-comment-internal">
                    <div class="discussion-comment-header">
                        <strong>{{ $comment->user?->name ?? __('Service municipal') }}</strong>
                        <time datetime="{{ $comment->created_at?->toIso8601String() }}">{{ $comment->created_at?->format('d/m/Y H:i') }}</time>
                    </div>
                    <p class="discussion-content" dir="auto">{{ $comment->content }}</p>
                </article>
            @endforeach
        </div>
    </section>
@endif
