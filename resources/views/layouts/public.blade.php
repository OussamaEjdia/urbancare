<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'UrbanCare — Plateforme Smart City du Maroc')</title>
    @vite(['resources/css/base.css', 'resources/css/public.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="public-site">
    <header class="public-header">
        <div class="container public-nav-inner">
            <a href="{{ route('home') }}" class="brand-lockup">
                <span class="brand-mark">U<span class="brand-mark-accent">C</span></span>
                <span>UrbanCare</span>
            </a>

            <button type="button" class="btn btn-outline btn-sm mobile-menu-btn" data-nav-toggle aria-label="Menu">
                Menu
            </button>

            <nav class="public-nav-links" data-public-nav-links>
                <a href="{{ route('home') }}" class="public-nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}">
                    {{ __('urbancare.nav.home') }}
                </a>
                <a href="{{ route('public.map') }}" class="public-nav-link {{ request()->routeIs('public.map') ? 'is-active' : '' }}">
                    {{ __('urbancare.nav.map') }}
                </a>
                <a href="{{ route('public.reports.index') }}" class="public-nav-link {{ request()->routeIs('public.reports.*') ? 'is-active' : '' }}">
                    {{ __('urbancare.nav.reports') }}
                </a>
                <a href="{{ route('public.about') }}" class="public-nav-link {{ request()->routeIs('public.about') ? 'is-active' : '' }}">
                    {{ __('urbancare.nav.about') }}
                </a>
            </nav>

            <div class="public-nav-actions">
                <a href="{{ route('locale.switch', app()->getLocale() === 'ar' ? 'fr' : 'ar') }}"
                   class="btn btn-outline btn-sm language-toggle"
                   title="Changer la langue (architecture FR / AR)">
                    {{ app()->getLocale() === 'ar' ? 'FR' : 'AR' }}
                </a>

                @auth
                    <a href="{{ route('notifications.index') }}" class="btn btn-outline btn-sm public-notifications-link">
                        Notifications
                        @php $unread = auth()->user()->unreadNotifications()->count(); @endphp
                        @if ($unread > 0)
                            <span class="badge badge-in-progress">{{ $unread }}</span>
                        @endif
                    </a>
                    <a href="{{ route(auth()->user()->role->dashboardRoute()) }}" class="btn btn-primary btn-sm">
                        {{ __('urbancare.nav.dashboard') }}
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="public-logout-form">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-sm">{{ __('urbancare.nav.logout') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline btn-sm">{{ __('urbancare.nav.login') }}</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">{{ __('urbancare.nav.register') }}</a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        <div class="container public-flash-wrap">
            <x-alert-flash />
        </div>
        @yield('content')
    </main>

    <footer class="public-footer">
        <div class="container public-footer-grid">
            <div class="public-footer-brand">
                <strong>UrbanCare Maroc</strong>
                <div>Plateforme citoyenne de signalement et de suivi des infrastructures urbaines.</div>
            </div>
            <div class="public-footer-links">
                <a href="{{ route('public.map') }}">Carte du Maroc</a>
                <a href="{{ route('public.reports.index') }}">Signalements publics</a>
                <a href="{{ route('public.about') }}">À propos</a>
                @guest
                    <a href="{{ route('login') }}">Espace membre</a>
                @endguest
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
