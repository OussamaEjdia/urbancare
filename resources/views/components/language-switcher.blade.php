@php($currentLocale = app()->getLocale())

<details class="language-switcher">
    <summary aria-label="{{ __('Changer la langue') }}" title="{{ __('Changer la langue') }}">
        <span class="language-switcher-symbol"><x-icon name="globe" size="16" /></span>
        <span class="language-switcher-current-code" lang="{{ $currentLocale }}" dir="ltr">{{ strtoupper($currentLocale) }}</span>
        <x-icon name="chevron-down" size="14" class="language-switcher-chevron" />
    </summary>
    <div class="language-options">
        @foreach (\App\Support\Locales::LABELS as $code => $label)
            <a class="language-option" href="{{ route('locale.switch', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}"
               @if ($currentLocale === $code) aria-current="true" @endif>
                <span class="language-option-label">{{ $label }}</span>
                <span class="language-option-meta">
                    <span class="language-option-code" dir="ltr">{{ strtoupper($code) }}</span>
                    @if ($currentLocale === $code)
                        <span class="language-option-current"><x-icon name="check" size="15" /></span>
                    @endif
                </span>
            </a>
        @endforeach
    </div>
</details>
