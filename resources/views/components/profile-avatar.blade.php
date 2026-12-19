@props(['user', 'size' => ''])
<span class="profile-avatar {{ $size }}" aria-hidden="true">
    @if ($user->profile_photo_path)
        <img src="{{ route('profiles.photo', $user) }}" alt="">
    @else
        {{ collect(preg_split('/\s+/', trim($user->name)))->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->join('') }}
    @endif
</span>
