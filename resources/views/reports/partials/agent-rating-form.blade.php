<section id="evaluation" class="card rating-form-card">
    <div class="card-body">
        <div class="rating-agent-heading">
            <x-profile-avatar :user="$ratingAgent" />
            <div>
                <span class="profile-eyebrow">{{ __('Retour sur intervention') }}</span>
                <h2>{{ $rating ? __('Modifier mon évaluation') : __('Évaluer l’agent') }}</h2>
                <a href="{{ route('public.agents.show', $ratingAgent) }}">{{ $ratingAgent->name }}</a>
                <span class="profile-muted"> · {{ \App\Support\CatalogText::label($ratingAgent->department?->name) }}</span>
            </div>
        </div>
        <p class="profile-muted">{{ __('Votre retour aide à améliorer les interventions municipales.') }}</p>
        @if ($rating)
            <p class="rating-saved">{{ __('Votre évaluation est enregistrée. Vous pouvez la mettre à jour.') }}</p>
        @endif
        <details class="rating-form-details" @if ($errors->any()) open @endif>
            <summary class="btn btn-primary">{{ $rating ? __('Modifier mon évaluation') : __('Évaluer l’agent') }}</summary>
            <form action="{{ route('citizen.reports.rating.store', $report) }}" method="POST" data-loading-submit>
                @csrf
                @foreach (\App\Models\AgentRating::CRITERIA as $field => $label)
                    <fieldset class="rating-choice">
                        <legend>{{ $label }}</legend>
                        <div class="rating-options">
                            @for ($n = 1; $n <= 5; $n++)
                                <label>
                                    <input type="radio" name="{{ $field }}" value="{{ $n }}" required
                                        @checked((string) old($field, $rating?->$field) === (string) $n)>
                                        <span aria-hidden="true">★</span>
                                        <span class="sr-only">{{ __('Étoile :number', ['number' => $n]) }}</span>
                                </label>
                            @endfor
                        </div>
                        @error($field) <span class="field-error">{{ $message }}</span> @enderror
                    </fieldset>
                @endforeach
                <div class="form-group">
                    <label class="form-label" for="rating-comment">{{ __('Commentaire facultatif') }}</label>
                    <textarea id="rating-comment" name="comment" class="form-control" rows="4" maxlength="2000" dir="auto" placeholder="{{ __('Partagez votre expérience, sans données personnelles.') }}">{{ old('comment', $rating?->comment) }}</textarea>
                    @error('comment') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <p class="profile-muted">{{ __('La note finale est la moyenne des cinq critères.') }}</p>
                <button class="btn btn-primary" type="submit">{{ __('Enregistrer l’évaluation') }}</button>
            </form>
        </details>
    </div>
</section>
