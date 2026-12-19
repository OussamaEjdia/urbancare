<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/urbancare.svg') }}">
    <title>@yield('title', __('UrbanCare — Espace de gestion'))</title>
    @php
        $roleCss = match (auth()->user()?->role) {
            \App\Enums\UserRole::ADMIN => 'resources/css/admin.css',
            \App\Enums\UserRole::AGENT => 'resources/css/agent.css',
            default => 'resources/css/citizen.css',
        };
        $unreadNotifications = auth()->user()?->unreadNotifications()->count() ?? 0;
    @endphp
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Instrument+Serif:ital@0;1&family=Noto+Sans+Arabic:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <x-theme-bootstrap />
    @vite(['resources/css/base.css', $roleCss, 'resources/css/experience.css', 'resources/js/app.js'])
    @stack('styles')
    @vite(['resources/css/field-atlas.css'])
</head>
<body class="workspace-body workspace-body-{{ auth()->user()->role->value }} {{ auth()->user()->isAdmin() && request()->routeIs('admin.dashboard') ? 'workspace-body-admin-dashboard' : '' }}">
    <a class="skip-link" href="#main-content">{{ __('Aller au contenu principal') }}</a>
    <div class="sidebar-backdrop" data-sidebar-backdrop></div>

    <div class="workspace-shell">
        <aside id="workspace-sidebar" class="workspace-sidebar" data-workspace-sidebar aria-label="{{ __('Navigation principale') }}">
            <a href="{{ route('home') }}" class="sidebar-brand">
                <img class="uc-brand-symbol" src="{{ asset('images/urbancare.svg') }}" alt="" width="40" height="40">
                <div>
                    <div class="sidebar-brand-name">UrbanCare</div>
                    <div class="sidebar-brand-role">{{ auth()->user()->role->label() }}</div>
                </div>
            </a>

            <nav class="sidebar-nav">
                @if (auth()->user()->isAdmin())
                    <div class="sidebar-section-label">{{ __('Pilotage & Statistiques') }}</div>
                    <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                        <span class="sidebar-link-content"><x-icon name="dashboard" />{{ __('Tableau de bord') }}</span>
                    </a>
                    <a href="{{ route('admin.reports.map') }}" class="sidebar-link {{ request()->routeIs('admin.reports.map') ? 'is-active' : '' }}" @if (request()->routeIs('admin.reports.map')) aria-current="page" @endif>
                        <span class="sidebar-link-content"><x-icon name="map" />{{ __('Carte du Maroc') }}</span>
                    </a>
                    <a href="{{ route('admin.reports.index') }}" class="sidebar-link {{ request()->routeIs('admin.reports.index', 'admin.reports.show', 'admin.reports.update', 'admin.reports.assign', 'admin.reports.validate', 'admin.reports.reject') ? 'is-active' : '' }}" @if (request()->routeIs('admin.reports.index', 'admin.reports.show', 'admin.reports.update', 'admin.reports.assign', 'admin.reports.validate', 'admin.reports.reject')) aria-current="page" @endif>
                        <span class="sidebar-link-content"><x-icon name="reports" />{{ __('Tous les signalements') }}</span>
                    </a>
                    <a href="{{ route('admin.exports.index') }}" class="sidebar-link {{ request()->routeIs('admin.exports.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="export" />{{ __('Exports CSV & PDF') }}</span>
                    </a>

                    <div class="sidebar-section-label">{{ __('Administration') }}</div>
                    <a href="{{ route('admin.users.index') }}" class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="users" />{{ __('Utilisateurs & Agents') }}</span>
                    </a>
                    <a href="{{ route('admin.ratings.index') }}" class="sidebar-link {{ request()->routeIs('admin.ratings.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="star" />{{ __('Évaluations des agents') }}</span>
                    </a>
                    <a href="{{ route('admin.departments.index') }}" class="sidebar-link {{ request()->routeIs('admin.departments.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="services" />{{ __('Services municipaux') }}</span>
                    </a>
                    <a href="{{ route('admin.categories.index') }}" class="sidebar-link {{ request()->routeIs('admin.categories.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="categories" />{{ __('Catégories') }}</span>
                    </a>
                    <a href="{{ route('admin.locations.index') }}" class="sidebar-link {{ request()->routeIs('admin.locations.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="locations" />{{ __('Villes & Quartiers') }}</span>
                    </a>
                    <a href="{{ route('admin.settings.index') }}" class="sidebar-link {{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="settings" />{{ __('Paramètres & Audit') }}</span>
                    </a>
                @elseif (auth()->user()->isAgent())
                    <div class="sidebar-section-label">{{ __('Espace Technique') }}</div>
                    <a href="{{ route('agent.dashboard') }}" class="sidebar-link {{ request()->routeIs('agent.dashboard') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="dashboard" />{{ __('Tableau de bord') }}</span>
                    </a>
                    <a href="{{ route('agent.reports.index') }}" class="sidebar-link {{ request()->routeIs('agent.reports.index') || request()->routeIs('agent.reports.show') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="reports" />{{ __('Mes interventions') }}</span>
                    </a>
                    <a href="{{ route('agent.reports.history') }}" class="sidebar-link {{ request()->routeIs('agent.reports.history') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="history" />{{ __('Historique traité') }}</span>
                    </a>
                @else
                    <div class="sidebar-section-label">{{ __('Espace Citoyen') }}</div>
                    <a href="{{ route('citizen.dashboard') }}" class="sidebar-link {{ request()->routeIs('citizen.dashboard') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="dashboard" />{{ __('Tableau de bord') }}</span>
                    </a>
                    <a href="{{ route('citizen.reports.create') }}" class="sidebar-link {{ request()->routeIs('citizen.reports.create') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="plus" />{{ __('Nouveau signalement') }}</span>
                    </a>
                    <a href="{{ route('citizen.reports.index') }}" class="sidebar-link {{ request()->routeIs('citizen.reports.index') || request()->routeIs('citizen.reports.show') || request()->routeIs('citizen.reports.edit') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="reports" />{{ __('Mes signalements') }}</span>
                    </a>
                @endif

                <div class="sidebar-section-label">{{ __('Compte & Portail') }}</div>
                <a href="{{ route('notifications.index') }}" class="sidebar-link {{ request()->routeIs('notifications.*') ? 'is-active' : '' }}">
                    <span class="sidebar-link-content"><x-icon name="notifications" />{{ __('Notifications') }}</span>
                    @if ($unreadNotifications > 0)
                        <span class="sidebar-pill">{{ $unreadNotifications }}</span>
                    @endif
                </a>
                <a href="{{ route('profile.edit') }}" class="sidebar-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}">
                    <span class="sidebar-link-content"><x-icon name="profile" />{{ __('Mon profil') }}</span>
                </a>
                <a href="{{ route('public.map') }}" class="sidebar-link {{ request()->routeIs('public.map') ? 'is-active' : '' }}" @if (request()->routeIs('public.map')) aria-current="page" @endif>
                    <span class="sidebar-link-content"><x-icon name="globe" />{{ __('Carte publique') }}</span>
                </a>
            </nav>

            <div class="sidebar-account-card">
                <span class="sidebar-account-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <div class="sidebar-account-details">
                    <div class="sidebar-account-name">{{ auth()->user()->name }}</div>
                    <div class="sidebar-account-email">{{ auth()->user()->email }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="sidebar-logout-form">
                    @csrf
                    <button type="submit" class="btn sidebar-logout-button">
                        {{ __('Se déconnecter') }}
                    </button>
                </form>
            </div>
        </aside>

        <div class="workspace-main">
            @if (auth()->user()->isAdmin())
                <header class="workspace-topbar admin-workspace-topbar">
                    <div class="admin-topbar-leading">
                        <button type="button" class="btn btn-outline btn-sm mobile-menu-btn admin-menu-toggle" data-sidebar-toggle aria-controls="workspace-sidebar" aria-expanded="false" aria-label="{{ __('Ouvrir le menu de l’espace') }}">
                            <x-icon name="dashboard" size="18" />
                            <span class="sr-only">{{ __('Menu') }}</span>
                        </button>
                        <div class="workspace-topbar-heading admin-page-heading sr-only">
                            <div>
                                <h1 class="workspace-page-title">@yield('page_title', __('Tableau de bord'))</h1>
                                @hasSection('page_subtitle')
                                    <div class="workspace-page-subtitle">@yield('page_subtitle')</div>
                                @endif
                            </div>
                        </div>
                        <form method="GET" action="{{ route('admin.reports.index') }}" class="admin-global-search" role="search">
                            <label class="sr-only" for="admin-report-search">{{ __('Rechercher un signalement') }}</label>
                            <x-icon name="search" size="19" />
                            <input id="admin-report-search" type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Rechercher un signalement…') }}" autocomplete="off">
                            <button type="submit" aria-label="{{ __('Lancer la recherche') }}"><x-icon name="arrow" size="17" /></button>
                        </form>
                    </div>

                    <div class="admin-workspace-topbar-actions">
                        @yield('topbar_actions')
                        <a href="{{ route('notifications.index') }}" class="admin-icon-action" aria-label="{{ $unreadNotifications > 0 ? __('Notifications, :count non lues', ['count' => $unreadNotifications]) : __('Notifications') }}" title="{{ __('Notifications') }}">
                            <x-icon name="notifications" size="19" />
                            @if ($unreadNotifications > 0)
                                <span class="admin-notification-count">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
                            @endif
                        </a>
                        <x-language-switcher />
                        <x-theme-switcher />
                    </div>
                </header>
            @else
                <header class="workspace-topbar {{ request()->routeIs('citizen.dashboard') ? 'citizen-dashboard-topbar' : '' }}">
                    <div class="workspace-topbar-heading">
                        <button type="button" class="btn btn-outline btn-sm mobile-menu-btn" data-sidebar-toggle aria-controls="workspace-sidebar" aria-expanded="false" aria-label="{{ __('Ouvrir le menu de l’espace') }}">
                            {{ __('Menu') }}
                        </button>
                        @if (request()->routeIs('citizen.dashboard'))
                            <a href="{{ route('home') }}" class="workspace-mobile-brand" aria-label="{{ __('UrbanCare, accueil') }}">
                                <img src="{{ asset('images/urbancare.svg') }}" alt="" width="36" height="36">
                                <span>UrbanCare</span>
                            </a>
                        @else
                            <div>
                                <h1 class="workspace-page-title">@yield('page_title', __('Tableau de bord'))</h1>
                                @hasSection('page_subtitle')
                                    <div class="workspace-page-subtitle">@yield('page_subtitle')</div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="workspace-topbar-actions">
                        <x-language-switcher />
                        <x-theme-switcher />
                        <a href="{{ route('notifications.index') }}" class="btn btn-outline btn-sm">
                            Notifications
                            @if ($unreadNotifications > 0)
                                <span class="badge badge-in-progress">{{ $unreadNotifications }}</span>
                            @endif
                        </a>
                        @yield('topbar_actions')
                    </div>
                </header>
            @endif

            <main id="main-content" class="workspace-content" tabindex="-1">
                <x-alert-flash />
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
