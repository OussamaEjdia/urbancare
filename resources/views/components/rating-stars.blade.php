@props(['value' => 0])
<span class="rating-stars" aria-label="{{ __(':value sur 5', ['value' => \Illuminate\Support\Number::format((float) $value, precision: 1, locale: app()->getLocale())]) }}">
    @for ($i = 1; $i <= 5; $i++)
        <svg viewBox="0 0 24 24" aria-hidden="true" class="{{ (float) $value >= $i - 0.5 ? 'is-filled' : '' }}">
            <path d="m12 2.8 2.8 5.7 6.3.9-4.6 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.4l6.2-.9z"/>
        </svg>
    @endfor
</span>
