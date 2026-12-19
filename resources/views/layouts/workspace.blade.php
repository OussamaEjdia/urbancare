<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'UrbanCare — Espace de gestion')</title>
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
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;500;600;700&family=Source+Serif+4:opsz,wght@8..60,500;8..60,600;8..60,700&family=Noto+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('components.theme-init')
    @vite(['resources/css/base.css', $roleCss, 'resources/css/experience.css', 'resources/css/responsive.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="workspace-body workspace-body-{{ auth()->user()->role->value }}">
    <a class="skip-link" href="#main-content">Aller au contenu principal</a>
    <div class="sidebar-backdrop" data-sidebar-backdrop></div>

    <div class="workspace-shell">
        <aside id="workspace-sidebar" class="workspace-sidebar" data-workspace-sidebar aria-label="Navigation principale">
            <button type="button" class="btn btn-outline drawer-close" data-sidebar-close aria-label="Fermer le menu">Fermer</button>
            <a href="{{ route('home') }}" class="sidebar-brand" aria-label="UrbanCare">
                <span class="sidebar-brand-mark">UC</span>
                <div>
                    <div class="sidebar-brand-name">UrbanCare</div>
                    <div class="sidebar-brand-role">{{ auth()->user()->role->label() }}</div>
                </div>
            </a>

            <nav class="sidebar-nav">
                @if (auth()->user()->isAdmin())
                    <div class="sidebar-section-label">Pilotage & Statistiques</div>
                    <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="dashboard" />Tableau de bord</span>
                    </a>
                    <a href="{{ route('admin.reports.map') }}" class="sidebar-link {{ request()->routeIs('admin.reports.map') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="map" />Carte du Maroc</span>
                    </a>
                    <a href="{{ route('admin.reports.index') }}" class="sidebar-link {{ request()->routeIs('admin.reports.*') && !request()->routeIs('admin.reports.map') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="reports" />Tous les signalements</span>
                    </a>
                    <a href="{{ route('admin.exports.index') }}" class="sidebar-link {{ request()->routeIs('admin.exports.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="export" />Exports CSV & PDF</span>
                    </a>

                    <div class="sidebar-section-label">Administration</div>
                    <a href="{{ route('admin.users.index') }}" class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="users" />Utilisateurs & Agents</span>
                    </a>
                    <a href="{{ route('admin.departments.index') }}" class="sidebar-link {{ request()->routeIs('admin.departments.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="services" />Services municipaux</span>
                    </a>
                    <a href="{{ route('admin.categories.index') }}" class="sidebar-link {{ request()->routeIs('admin.categories.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="categories" />Catégories</span>
                    </a>
                    <a href="{{ route('admin.locations.index') }}" class="sidebar-link {{ request()->routeIs('admin.locations.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="locations" />Villes & Quartiers</span>
                    </a>
                    <a href="{{ route('admin.settings.index') }}" class="sidebar-link {{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="settings" />Paramètres & Audit</span>
                    </a>
                @elseif (auth()->user()->isAgent())
                    <div class="sidebar-section-label">Espace Technique</div>
                    <a href="{{ route('agent.dashboard') }}" class="sidebar-link {{ request()->routeIs('agent.dashboard') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="dashboard" />Tableau de bord</span>
                    </a>
                    <a href="{{ route('agent.reports.index') }}" class="sidebar-link {{ request()->routeIs('agent.reports.index') || request()->routeIs('agent.reports.show') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="reports" />Mes interventions</span>
                    </a>
                    <a href="{{ route('agent.reports.history') }}" class="sidebar-link {{ request()->routeIs('agent.reports.history') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="history" />Historique traité</span>
                    </a>
                @else
                    <div class="sidebar-section-label">Espace Citoyen</div>
                    <a href="{{ route('citizen.dashboard') }}" class="sidebar-link {{ request()->routeIs('citizen.dashboard') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="dashboard" />Tableau de bord</span>
                    </a>
                    <a href="{{ route('citizen.reports.create') }}" class="sidebar-link {{ request()->routeIs('citizen.reports.create') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="plus" />Nouveau signalement</span>
                    </a>
                    <a href="{{ route('citizen.reports.index') }}" class="sidebar-link {{ request()->routeIs('citizen.reports.index') || request()->routeIs('citizen.reports.show') || request()->routeIs('citizen.reports.edit') ? 'is-active' : '' }}">
                        <span class="sidebar-link-content"><x-icon name="reports" />Mes signalements</span>
                    </a>
                @endif

                <div class="sidebar-section-label">Compte & Portail</div>
                <a href="{{ route('notifications.index') }}" class="sidebar-link {{ request()->routeIs('notifications.*') ? 'is-active' : '' }}">
                    <span class="sidebar-link-content"><x-icon name="notifications" />Notifications</span>
                    @if ($unreadNotifications > 0)
                        <span class="sidebar-pill">{{ $unreadNotifications }}</span>
                    @endif
                </a>
                <a href="{{ route('profile.edit') }}" class="sidebar-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}">
                    <span class="sidebar-link-content"><x-icon name="profile" />Mon profil</span>
                </a>
                <a href="{{ route('public.map') }}" class="sidebar-link">
                    <span class="sidebar-link-content"><x-icon name="globe" />Carte publique</span>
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
                    <button type="submit" class="btn sidebar-logout-button" aria-label="Se déconnecter">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 4H5v16h5M9 12h12m-5-5 5 5-5 5"/></svg>
                        <span class="sidebar-logout-label">Se déconnecter</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="workspace-main">
            <header class="workspace-topbar">
                <div class="workspace-topbar-heading">
                    <button type="button" class="btn btn-outline btn-sm workspace-menu-toggle" data-sidebar-toggle aria-controls="workspace-sidebar" aria-expanded="false" aria-label="Ouvrir le menu de l’espace">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                        <span class="workspace-menu-label">Menu</span>
                    </button>
                    <div>
                        <h1 class="workspace-page-title">@yield('page_title', 'Tableau de bord')</h1>
                        @hasSection('page_subtitle')
                            <div class="workspace-page-subtitle">@yield('page_subtitle')</div>
                        @endif
                    </div>
                </div>

                <details class="workspace-actions-panel" data-workspace-actions open>
                    <summary>Actions</summary>
                    <div class="workspace-topbar-actions">
                        @include('components.theme-select')
                        <a href="{{ route('locale.switch', app()->getLocale() === 'ar' ? 'fr' : 'ar') }}" class="btn btn-outline btn-sm">
                            {{ app()->getLocale() === 'ar' ? 'FR' : 'AR' }}
                        </a>
                        <a href="{{ route('notifications.index') }}" class="btn btn-outline btn-sm">
                            Notifications
                            @if ($unreadNotifications > 0)
                                <span class="badge badge-in-progress">{{ $unreadNotifications }}</span>
                            @endif
                        </a>
                        @yield('topbar_actions')
                    </div>
                </details>
            </header>

            <main id="main-content" class="workspace-content" tabindex="-1">
                <x-alert-flash />
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
