@props(['name', 'size' => 18, 'strokeWidth' => 1.8])

<svg
    xmlns="http://www.w3.org/2000/svg"
    width="{{ $size }}"
    height="{{ $size }}"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="{{ $strokeWidth }}"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
    {{ $attributes->class(['uc-icon', 'is-directional' => $name === 'arrow']) }}
>
    @switch($name)
        @case('star')
            <path d="m12 3 2.8 5.7 6.3.9-4.6 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2-4.6-4.4 6.3-.9z" />
            @break
        @case('dashboard')
            <rect x="3.5" y="3.5" width="7" height="7" rx="1.5" />
            <rect x="13.5" y="3.5" width="7" height="5" rx="1.5" />
            <rect x="13.5" y="11.5" width="7" height="9" rx="1.5" />
            <rect x="3.5" y="13.5" width="7" height="7" rx="1.5" />
            @break
        @case('map')
            <path d="m3.5 6 5-2.5 7 2.5 5-2.5v14l-5 2.5-7-2.5-5 2.5z" />
            <path d="M8.5 3.5v14M15.5 6v14" />
            @break
        @case('reports')
            <path d="M7 3.5h7l4 4v13H7a2 2 0 0 1-2-2v-13a2 2 0 0 1 2-2z" />
            <path d="M14 3.5v4h4M8.5 12h7M8.5 16h7" />
            @break
        @case('export')
            <path d="M12 3.5v11m0 0 4-4m-4 4-4-4" />
            <path d="M5 15.5v4a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-4" />
            @break
        @case('users')
            <path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20" />
            <circle cx="10" cy="7.5" r="3.5" />
            <path d="M16 4.4a3.5 3.5 0 0 1 0 6.8M17 15h1.5a2.5 2.5 0 0 1 2.5 2.5V20" />
            @break
        @case('services')
            <path d="M14.5 6.5a4 4 0 0 0-5.3 5.3L4 17l3 3 5.2-5.2a4 4 0 0 0 5.3-5.3l-2.4 2.4-3-3z" />
            @break
        @case('categories')
            <rect x="3.5" y="3.5" width="7" height="7" rx="1.5" />
            <rect x="13.5" y="3.5" width="7" height="7" rx="1.5" />
            <rect x="3.5" y="13.5" width="7" height="7" rx="1.5" />
            <rect x="13.5" y="13.5" width="7" height="7" rx="1.5" />
            @break
        @case('locations')
            <path d="M19 10c0 5-7 10.5-7 10.5S5 15 5 10a7 7 0 1 1 14 0Z" />
            <circle cx="12" cy="10" r="2.3" />
            @break
        @case('settings')
            <circle cx="12" cy="12" r="3" />
            <path d="m19.4 15 .1.1a1.7 1.7 0 1 1-2.4 2.4l-.1-.1a1.7 1.7 0 0 0-2.9 1.2v.2a1.7 1.7 0 1 1-3.4 0v-.2a1.7 1.7 0 0 0-2.9-1.2l-.1.1a1.7 1.7 0 1 1-2.4-2.4l.1-.1a1.7 1.7 0 0 0-1.2-2.9H4a1.7 1.7 0 1 1 0-3.4h.2a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a1.7 1.7 0 1 1 2.4-2.4l.1.1a1.7 1.7 0 0 0 2.9-1.2V4a1.7 1.7 0 1 1 3.4 0v.2a1.7 1.7 0 0 0 2.9 1.2l.1-.1a1.7 1.7 0 1 1 2.4 2.4l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.2a1.7 1.7 0 1 1 0 3.4h-.2a1.7 1.7 0 0 0-1.2 2.9Z" />
            @break
        @case('notifications')
            <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" />
            @break
        @case('sun')
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42" />
            @break
        @case('moon')
            <path d="M20.5 14.4A8.4 8.4 0 0 1 9.6 3.5 8.5 8.5 0 1 0 20.5 14.4Z" />
            @break
        @case('info')
            <circle cx="12" cy="12" r="8.5" />
            <path d="M12 11v5m0-8h.01" stroke-width="2.2" />
            @break
        @case('close')
            <circle cx="12" cy="12" r="9" />
            <path d="m9 9 6 6m0-6-6 6" />
            @break
        @case('search')
            <circle cx="10.8" cy="10.8" r="6.8" />
            <path d="m16 16 4.5 4.5" />
            @break
        @case('chevron-down')
            <path d="m6 9 6 6 6-6" />
            @break
        @case('logout')
            <path d="M10 17l5-5-5-5M15 12H3" />
            <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" />
            @break
        @case('trophy')
            <path d="M8 21h8m-4-4v4M7 4h10v5a5 5 0 0 1-10 0V4Z" />
            <path d="M7 6H4v2a4 4 0 0 0 4 4m9-6h3v2a4 4 0 0 1-4 4" />
            @break
        @case('expand')
            <path d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3m13-5v3a2 2 0 0 1-2 2h-3" />
            <path d="M8 8 3 3m13 5 5-5M8 16l-5 5m13-5 5 5" />
            @break
        @case('profile')
            <circle cx="12" cy="8" r="3.5" />
            <path d="M5 20a7 7 0 0 1 14 0" />
            @break
        @case('history')
            <circle cx="12" cy="12" r="8.5" />
            <path d="M12 7v5l3.5 2" />
            @break
        @case('calendar')
            <rect x="3.5" y="5" width="17" height="15.5" rx="2" />
            <path d="M7.5 3v4m9-4v4M3.5 9.5h17M8 13h.01M12 13h.01M16 13h.01M8 16.5h.01M12 16.5h.01" />
            @break
        @case('globe')
            <circle cx="12" cy="12" r="8.5" />
            <path d="M3.8 12h16.4M12 3.5a13 13 0 0 1 0 17M12 3.5a13 13 0 0 0 0 17" />
            @break
        @case('road')
            <path d="M8 3 4 21M16 3l4 18" />
            <path d="M12 4v3m0 4v3m0 4v2" stroke-dasharray="2 2" />
            @break
        @case('light')
            <path d="M8 20h8m-7-3h6" />
            <path d="M9 17a6 6 0 1 1 6 0" />
            <path d="M12 3v2m7 1.5-1.4 1.4M5.4 6.5 7 8M3 12h2m14 0h2" />
            @break
        @case('trash')
            <path d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3" />
            @break
        @case('water')
            <path d="M12 3s6 6.7 6 11a6 6 0 1 1-12 0c0-4.3 6-11 6-11Z" />
            <path d="M9 15a3 3 0 0 0 3 3" />
            @break
        @case('tree')
            <path d="M12 21v-7m0 0c-3 0-5-2-5-4a4 4 0 0 1 5-4 4 4 0 0 1 7 2c2 2 0 6-4 6" />
            <path d="M12 10c-2-4-6-3-7-1-2 3 0 6 4 6" />
            @break
        @case('wrench')
            <path d="M14.5 6.5a4 4 0 0 0-5.3 5.3L4 17l3 3 5.2-5.2a4 4 0 0 0 5.3-5.3l-2.4 2.4-3-3z" />
            @break
        @case('sign')
            <path d="M12 21V9m0 0H5l2.5-3L5 3h14l-2.5 3L19 9h-7Z" />
            @break
        @case('pin')
            <path d="M19 10c0 5-7 10.5-7 10.5S5 15 5 10a7 7 0 1 1 14 0Z" />
            <circle cx="12" cy="10" r="2.3" />
            @break
        @case('check')
            <circle cx="12" cy="12" r="9" />
            <path d="m8 12 2.5 2.5L16.5 9" />
            @break
        @case('city')
            <path d="M3 21h18M5 21V9l7-5 7 5v12M9 12h1m4 0h1m-6 4h1m4 0h1m-3 5v-4" />
            @break
        @case('arrow')
            <path d="M5 12h14m-6-6 6 6-6 6" />
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break
        @case('priority-low')
            <path d="M4 19h4v-5H4zM10 19h4V9h-4zM16 19h4V4h-4z" opacity=".28" />
            <path d="M4 19h4v-5H4z" fill="currentColor" />
            @break
        @case('priority-normal')
            <path d="M4 19h4v-5H4zM10 19h4V9h-4zM16 19h4V4h-4z" opacity=".28" />
            <path d="M4 19h4v-5H4zM10 19h4V9h-4z" fill="currentColor" />
            @break
        @case('priority-high')
            <path d="M4 19h4v-5H4zM10 19h4V9h-4zM16 19h4V4h-4z" fill="currentColor" />
            @break
        @case('priority-urgent')
            <path d="M10.4 4.6 2.8 18a1.7 1.7 0 0 0 1.5 2.5h15.4a1.7 1.7 0 0 0 1.5-2.5L13.6 4.6a1.8 1.8 0 0 0-3.2 0Z" />
            <path d="M12 9v4.5m0 3.2h.01" stroke-width="2.2" />
            @break
        @default
            <circle cx="12" cy="12" r="8.5" />
    @endswitch
</svg>
