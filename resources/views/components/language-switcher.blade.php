<details class="language-switcher">
    <summary aria-label="{{ __('Changer la langue') }}">
        <span aria-hidden="true">◎</span>
        {{ strtoupper(app()->getLocale()) }}
    </summary>
    <div class="language-options">
        @foreach (\App\Support\Locales::LABELS as $code => $label)
            <a href="{{ route('locale.switch', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}"
               @if (app()->getLocale() === $code) aria-current="true" @endif>
                {{ $label }}
            </a>
        @endforeach
    </div>
</details>
