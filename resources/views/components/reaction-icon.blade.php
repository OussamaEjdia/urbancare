@props(['type'])
<svg class="reaction-emoji" viewBox="0 0 32 32" width="26" height="26" aria-hidden="true" focusable="false"
     xmlns="http://www.w3.org/2000/svg">
    @switch($type)
        @case('like')
            <path d="M12 14.5 16.7 9c1.1-1.3 1.5-3 1.6-4.4.1-1.2 1-1.8 2.1-1.4 2.5.8 3 3.2 2.4 5.7l-.8 3.4h4.7c2 0 3.1 1.5 2.7 3.3l-2 9.1c-.4 1.8-1.8 2.8-3.7 2.8H15l-3-1.6z"
                  fill="#F4C87E" stroke="#A96B35" stroke-width="1.5" stroke-linejoin="round"/>
            <path d="M15.1 15.2 19.3 10M23.4 17.5h4.8M22.8 21.3h4.6" fill="none" stroke="#C18A4D" stroke-width="1.2" stroke-linecap="round"/>
            <rect x="3" y="13.3" width="9.5" height="15.2" rx="2.2" fill="#37846E" stroke="#185747" stroke-width="1.5"/>
            <circle cx="7.7" cy="24.5" r="1.2" fill="#DDF3E9"/>
            @break
        @case('love')
            <path d="M16 27.5 5.1 17.2C-1 11.4 7.2 2.6 14 8.5l2 1.8 2-1.8c6.8-5.9 15 2.9 8.9 8.7z"
                  fill="#E66D70" stroke="#A83D4C" stroke-width="1.6" stroke-linejoin="round"/>
            <path d="M6.6 12.2c.7-2.3 3-3.4 5.2-2.8" fill="none" stroke="#FFC6BD" stroke-width="2" stroke-linecap="round"/>
            @break
        @case('sad')
            <circle cx="16" cy="16" r="12.2" fill="#F7B6AD" stroke="#B94A4C" stroke-width="1.6"/>
            <path d="m8.5 12 4-1.8m7 0 4 1.8" fill="none" stroke="#A63D46" stroke-width="1.7" stroke-linecap="round"/>
            <ellipse cx="11.8" cy="15.1" rx="1.35" ry="1.8" fill="#873743"/>
            <ellipse cx="20.2" cy="15.1" rx="1.35" ry="1.8" fill="#873743"/>
            <path d="M11.8 22c2.6-3.3 5.8-3.3 8.4 0" fill="none" stroke="#873743" stroke-width="1.8" stroke-linecap="round"/>
            <path d="M23.7 17.2c-.8 1.4-2.2 3-2.2 4.3a2.2 2.2 0 0 0 4.4 0c0-1.3-1.4-2.9-2.2-4.3z"
                  fill="#70B4CF" stroke="#397F9E" stroke-width="1"/>
            @break
        @case('angry')
            <circle cx="16" cy="16" r="12.2" fill="#F08D82" stroke="#B43F45" stroke-width="1.6"/>
            <path d="m8.6 11.2 4.5 2.1m10.3-2.1-4.5 2.1" fill="none" stroke="#95343E" stroke-width="2.1" stroke-linecap="round"/>
            <ellipse cx="11.9" cy="16" rx="1.4" ry="1.8" fill="#81323A"/>
            <ellipse cx="20.1" cy="16" rx="1.4" ry="1.8" fill="#81323A"/>
            <path d="M11.5 23c2.8-3.8 6.2-3.8 9 0" fill="none" stroke="#81323A" stroke-width="1.9" stroke-linecap="round"/>
            @break
        @case('support')
            <path d="m5 20 4.2-4.6-1.1-5.1c-.3-1.4 1.2-2 2-.8l2.4 3.8 3-5c.7-1.2 2.2-.5 1.7.8l-1.8 5.1 3.3-3.7c1-1.1 2.3-.1 1.5 1.1l-3.1 5.1 3.1-2.2c1.2-.9 2.2.4 1.2 1.4l-5 5.7c-1.4 1.6-3.4 2.5-5.4 2.2z"
                  fill="#E6A95F" stroke="#A86A37" stroke-width="1.3" stroke-linejoin="round"/>
            <path d="m10.6 23.8 4.6-5.1-1.3-4.2c-.4-1.3 1-2 1.9-.9l2.6 3.5 3.8-5.4c.8-1.2 2.3-.4 1.6.9l-2.6 5.3 3.7-3.8c1-1 2.3 0 1.4 1.2l-3.6 5 3.3-2c1.2-.7 2.1.6 1 1.6l-5.6 5.2c-1.7 1.5-3.7 2-5.8 1.5z"
                  fill="#F5CC87" stroke="#A86A37" stroke-width="1.3" stroke-linejoin="round"/>
            <path d="m5 6 2.4 2.2M12 3.6l.6 3M20 4.6l-1.7 2.8" fill="none" stroke="#C68735" stroke-width="1.7" stroke-linecap="round"/>
            @break
    @endswitch
</svg>
