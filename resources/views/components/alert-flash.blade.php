@if (session('success'))
    <div class="alert alert-success" role="status">
        <div>{{ session('success') }}</div>
        <button type="button" class="alert-close" data-alert-close aria-label="{{ __('Fermer') }}">{{ __('×') }}</button>
    </div>
@endif

@if (session('status'))
    <div class="alert alert-info" role="status">
        <div>{{ session('status') }}</div>
        <button type="button" class="alert-close" data-alert-close aria-label="{{ __('Fermer') }}">{{ __('×') }}</button>
    </div>
@endif

@if (session('warning'))
    <div class="alert alert-warning" role="alert">
        <div>{{ session('warning') }}</div>
        <button type="button" class="alert-close" data-alert-close aria-label="{{ __('Fermer') }}">{{ __('×') }}</button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <div>
            <strong>{{ __('Veuillez corriger les erreurs suivantes :') }}</strong>
            <ul style="margin:0.4rem 0 0;padding-inline-start:1.25rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        <button type="button" class="alert-close" data-alert-close aria-label="{{ __('Fermer') }}">{{ __('×') }}</button>
    </div>
@endif
