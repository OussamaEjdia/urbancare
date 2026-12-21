<details class="language-switcher">
    <summary aria-label="{{ __('Changer la langue') }}">
        <span class="language-switcher-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9" />
                <path d="M3 12h18M12 3c2.3 2.5 3.4 5.5 3.4 9s-1.1 6.5-3.4 9c-2.3-2.5-3.4-5.5-3.4-9S9.7 5.5 12 3Z" />
            </svg>
        </span>
        <span class="language-switcher-code">{{ strtoupper(app()->getLocale()) }}</span>
        <svg class="language-switcher-chevron" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m5 7.5 5 5 5-5" />
        </svg>
    </summary>
    <div class="language-options" role="group" aria-label="{{ __('Langues disponibles') }}">
        @foreach (\App\Support\Locales::LABELS as $code => $label)
            <a href="{{ route('locale.switch', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}"
               @if (app()->getLocale() === $code) aria-current="true" @endif>
                <span class="language-option-name" dir="auto">{{ $label }}</span>
                <span class="language-option-code" aria-hidden="true">{{ strtoupper($code) }}</span>
                @if (app()->getLocale() === $code)
                    <svg class="language-option-check" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m5 10.5 3.2 3.2L15.5 6.5" />
                    </svg>
                @else
                    <span class="language-option-check" aria-hidden="true"></span>
                @endif
            </a>
        @endforeach
    </div>
</details>
