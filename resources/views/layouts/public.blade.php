<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ __('UrbanCare relie les citoyens marocains aux services municipaux pour signaler et suivre les problèmes urbains.') }}">
    <meta name="theme-color" content="#f3f0e6">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/urbancare.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Instrument+Serif:ital@0;1&family=Noto+Sans+Arabic:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <x-theme-bootstrap />
    <title>@yield('title', __('UrbanCare — Plateforme Smart City du Maroc'))</title>
    @vite(['resources/css/base.css', 'resources/css/public.css', 'resources/css/experience.css', 'resources/js/app.js'])
    @stack('styles')
    @vite(['resources/css/field-atlas.css'])
</head>
    <body class="public-site">
    <a class="skip-link" href="#main-content">{{ __('Aller au contenu principal') }}</a>
    <header class="public-header">
        <div class="container public-nav-inner">
            <a href="{{ route('home') }}" class="brand-lockup">
                <img class="uc-brand-symbol" src="{{ asset('images/urbancare.svg') }}" alt="" width="40" height="40">
                <span class="brand-wordmark">UrbanCare <span class="brand-region">{{ __('Maroc') }}</span></span>
            </a>

            <button type="button" class="btn btn-outline public-menu-toggle" data-nav-toggle aria-label="{{ __('Ouvrir le menu de navigation') }}" aria-controls="public-navigation" aria-expanded="false">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                {{ __('Menu') }}
            </button>

            <div id="public-navigation" class="public-nav-panel" data-public-nav-links>
                <nav class="public-nav-links" aria-label="{{ __('Navigation principale') }}">
                    <a href="{{ route('home') }}" class="public-nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}" aria-current="{{ request()->routeIs('home') ? 'page' : 'false' }}">
                        <span class="public-nav-icon"><x-icon name="city" size="17" /></span>
                        <span>{{ __('urbancare.nav.home') }}</span>
                    </a>
                    <a href="{{ route('public.map') }}" class="public-nav-link {{ request()->routeIs('public.map') ? 'is-active' : '' }}" aria-current="{{ request()->routeIs('public.map') ? 'page' : 'false' }}">
                        <span class="public-nav-icon"><x-icon name="map" size="17" /></span>
                        <span>{{ __('urbancare.nav.map') }}</span>
                    </a>
                    <a href="{{ route('public.reports.index') }}" class="public-nav-link {{ request()->routeIs('public.reports.*') ? 'is-active' : '' }}" aria-current="{{ request()->routeIs('public.reports.*') ? 'page' : 'false' }}">
                        <span class="public-nav-icon"><x-icon name="reports" size="17" /></span>
                        <span>{{ __('urbancare.nav.reports') }}</span>
                    </a>
                    <a href="{{ route('public.about') }}" class="public-nav-link {{ request()->routeIs('public.about') ? 'is-active' : '' }}" aria-current="{{ request()->routeIs('public.about') ? 'page' : 'false' }}">
                        <span class="public-nav-icon"><x-icon name="info" size="17" /></span>
                        <span>{{ __('urbancare.nav.about') }}</span>
                    </a>
                </nav>

                <div class="public-nav-actions">
                    <x-theme-switcher />
                    <x-language-switcher />

                    @auth
                        <a href="{{ route('notifications.index') }}" class="btn btn-outline btn-sm public-notifications-link">
                            <x-icon name="notifications" size="16" />
                            {{ __('Notifications') }}
                            @php $unread = auth()->user()->unreadNotifications()->count(); @endphp
                            @if ($unread > 0)
                                <span class="badge badge-in-progress">{{ $unread }}</span>
                            @endif
                        </a>
                        <a href="{{ route(auth()->user()->role->dashboardRoute()) }}" class="btn btn-primary btn-sm public-dashboard-link">
                            <x-icon name="dashboard" size="16" />
                            {{ __('urbancare.nav.dashboard') }}
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="public-logout-form">
                            @csrf
                            <button type="submit" class="btn btn-outline btn-sm public-logout-link">
                                {{ __('urbancare.nav.logout') }}
                                <x-icon name="logout" size="15" />
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-outline btn-sm public-login-link" {{ request()->routeIs('login', 'register') ? 'data-auth-switch' : '' }}>{{ __('urbancare.nav.login') }}</a>
                        @if (\App\Models\SystemSetting::isEnabled('allow_public_registration'))
                            <a href="{{ route('register') }}" class="btn btn-primary btn-sm public-register-link" {{ request()->routeIs('login', 'register') ? 'data-auth-switch' : '' }}>{{ __('urbancare.nav.register') }}</a>
                        @endif
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <main id="main-content" tabindex="-1">
        <div class="container public-flash-wrap">
            <x-alert-flash />
        </div>
        @yield('content')
    </main>

    @php
        $footerCategories = isset($categories)
            ? $categories->take(5)
            : \App\Models\Category::query()->active()->orderBy('sort_order')->limit(5)->get();
        $footerSupportEmail = \App\Models\SystemSetting::getValue('support_email');
    @endphp
    <footer class="public-footer">
        <div class="container">
            <div class="public-footer-grid">
                <div class="public-footer-brand">
                    <a href="{{ route('home') }}" class="footer-brand-lockup">
                        <img class="uc-brand-symbol" src="{{ asset('images/urbancare.svg') }}" alt="" width="38" height="38">
                        <span>UrbanCare <small>{{ __('Maroc') }}</small></span>
                    </a>
                    <p>{{ __('La plateforme citoyenne pour signaler, localiser et suivre les problèmes urbains.') }}</p>
                    <span class="footer-brand-note"><x-icon name="pin" size="14" /> {{ __('Au service des villes marocaines') }}</span>
                </div>

                <div class="public-footer-column">
                    <h2>{{ __('Découvrir') }}</h2>
                    <a href="{{ route('public.map') }}">{{ __('Carte du Maroc') }}</a>
                    <a href="{{ route('public.reports.index') }}">{{ __('Signalements publics') }}</a>
                    <a href="{{ route('public.about') }}">{{ __('À propos d’UrbanCare') }}</a>
                </div>

                <div class="public-footer-column">
                    <h2>{{ __('Catégories') }}</h2>
                    @forelse ($footerCategories as $category)
                        <a href="{{ route('public.reports.index', ['category_id' => $category->id]) }}">{{ \App\Support\CatalogText::label($category->name) }}</a>
                    @empty
                        <span class="footer-muted">{{ __('Les catégories seront bientôt disponibles.') }}</span>
                    @endforelse
                </div>

                <div class="public-footer-column public-footer-contact">
                    <h2>{{ __('Participer') }}</h2>
                    @guest
                        <a href="{{ route('login') }}">{{ __('Se connecter') }}</a>
                        @if (\App\Models\SystemSetting::isEnabled('allow_public_registration'))
                            <a href="{{ route('register') }}">{{ __('Créer un compte') }}</a>
                        @endif
                    @else
                        <a href="{{ route(auth()->user()->role->dashboardRoute()) }}">{{ __('Mon espace') }}</a>
                    @endguest
                    @if ($footerSupportEmail)
                        <a class="footer-support-email" href="mailto:{{ $footerSupportEmail }}">{{ $footerSupportEmail }}</a>
                    @endif
                </div>
            </div>

            <div class="public-footer-bottom">
                <span>© {{ now()->year }} UrbanCare Maroc</span>
                <span>{{ __('Une ville plus attentive commence avec vous.') }}</span>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
