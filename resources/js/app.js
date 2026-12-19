import './citizen-report-form';
import { tr } from './i18n';
import './bootstrap';
import './reactions';

document.addEventListener('DOMContentLoaded', () => {
    // One theme preference is shared across the public site and all three workspaces.
    const themeButtons = document.querySelectorAll('[data-theme-choice]');
    if (themeButtons.length) {
        const root = document.documentElement;
        const systemTheme = window.matchMedia?.('(prefers-color-scheme: dark)');
        let preference = ['light', 'dark', 'system'].includes(root.dataset.themePreference)
            ? root.dataset.themePreference
            : 'system';
        if (preference === 'system') {
            try {
                const previousAdminTheme = localStorage.getItem('urbancare-admin-theme');
                if (['light', 'dark'].includes(previousAdminTheme)) preference = previousAdminTheme;
            } catch {}
        }

        const applyTheme = (nextPreference, persist = false) => {
            preference = nextPreference;
            const resolved = preference === 'system'
                ? (systemTheme?.matches ? 'dark' : 'light')
                : preference;

            root.dataset.themePreference = preference;
            root.dataset.theme = resolved;
            root.style.colorScheme = resolved;
            themeButtons.forEach((button) => {
                button.setAttribute('aria-pressed', String(button.dataset.themeChoice === preference));
            });

            if (persist) {
                try { localStorage.setItem('urbancare-theme', preference); } catch {}
            }
            document.dispatchEvent(new CustomEvent('urbancare:theme-change', {
                detail: { preference, theme: resolved },
            }));
        };

        applyTheme(preference);
        themeButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const nextPreference = button.dataset.themeChoice;
                if (['light', 'dark', 'system'].includes(nextPreference)) applyTheme(nextPreference, true);
            });
        });

        const followSystem = () => {
            if (preference === 'system') applyTheme('system');
        };
        if (systemTheme?.addEventListener) systemTheme.addEventListener('change', followSystem);
        else systemTheme?.addListener?.(followSystem);
    }

    // Accessible password visibility control shared by sign-in and account forms.
    document.querySelectorAll('input[type="password"]').forEach((input) => {
        if (input.closest('.password-field')) return;
        const wrapper = document.createElement('div');
        wrapper.className = 'password-field';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'password-visibility-toggle';
        toggle.textContent = tr("Afficher");
        toggle.setAttribute('aria-label', tr("Afficher le mot de passe"));
        toggle.setAttribute('aria-controls', input.id);
        toggle.setAttribute('aria-pressed', 'false');
        toggle.addEventListener('click', () => {
            const isVisible = input.type === 'text';
            input.type = isVisible ? 'password' : 'text';
            toggle.textContent = isVisible ? tr("Afficher") : tr("Masquer");
            toggle.setAttribute('aria-label', `${isVisible ? tr("Afficher") : tr("Masquer")} le mot de passe`);
            toggle.setAttribute('aria-pressed', String(!isVisible));
            input.focus();
        });
        wrapper.appendChild(toggle);
    });

    // 1. Mobile workspace sidebar drawer
    const sidebar = document.querySelector('[data-workspace-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');

    const setSidebarOpen = (isOpen) => {
        sidebar?.classList.toggle('is-open', isOpen);
        backdrop?.classList.toggle('is-open', isOpen);
        sidebarToggle?.setAttribute('aria-expanded', String(isOpen));
        sidebarToggle?.setAttribute('aria-label', isOpen ? tr('Fermer le menu de l’espace') : tr('Ouvrir le menu de l’espace'));
        document.body.classList.toggle('workspace-menu-open', isOpen);
    };

    const closeSidebar = (restoreFocus = false) => {
        const wasOpen = sidebar?.classList.contains('is-open') || false;
        setSidebarOpen(false);
        if (restoreFocus && wasOpen) sidebarToggle?.focus();
    };

    sidebarToggle?.addEventListener('click', () => {
        setSidebarOpen(!sidebar?.classList.contains('is-open'));
    });

    backdrop?.addEventListener('click', () => closeSidebar(true));

    // 2. Mobile public navigation drawer
    const navToggle = document.querySelector('[data-nav-toggle]');
    const navLinks = document.querySelector('[data-public-nav-links]');
    const setPublicNavOpen = (isOpen) => {
        navLinks?.classList.toggle('is-open', isOpen);
        navToggle?.setAttribute('aria-expanded', String(isOpen));
        navToggle?.setAttribute('aria-label', isOpen ? tr('Fermer le menu de navigation') : tr('Ouvrir le menu de navigation'));
    };

    navToggle?.addEventListener('click', () => {
        setPublicNavOpen(!navLinks?.classList.contains('is-open'));
    });

    navLinks?.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setPublicNavOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        closeSidebar(true);
        const publicMenuWasOpen = navLinks?.classList.contains('is-open') || false;
        setPublicNavOpen(false);
        if (publicMenuWasOpen) navToggle?.focus();
    });

    // 3. Dismissible alerts
    document.querySelectorAll('[data-alert-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            btn.closest('.alert')?.remove();
        });
    });

    // 4. Confirmation prompts for sensitive operations
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const msg = form.getAttribute('data-confirm');
            if (msg && !window.confirm(msg)) {
                event.preventDefault();
            }
        });
    });

    // 5. Loading indicator on submit
    document.querySelectorAll('form[data-loading-submit]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) return;
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.dataset.originalText = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.textContent = tr('Traitement en cours...');
            }
        });
    });

    // 6. Cascading City -> Neighborhood select
    document.querySelectorAll('[data-city-select]').forEach((citySelect) => {
        const targetSelector = citySelect.getAttribute('data-neighborhood-target');
        if (!targetSelector) return;

        const neighborhoodSelect = document.querySelector(targetSelector);
        if (!neighborhoodSelect) return;

        const emptyLabel = neighborhoodSelect.getAttribute('data-empty-label') || tr('Tous les quartiers');

        citySelect.addEventListener('change', async () => {
            const cityId = citySelect.value;
            const currentValue = neighborhoodSelect.value;

            neighborhoodSelect.innerHTML = '';
            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = emptyLabel;
            neighborhoodSelect.appendChild(defaultOpt);

            if (!cityId) {
                neighborhoodSelect.dispatchEvent(new Event('change'));
                return;
            }

            try {
                const res = await fetch(`/api/locations/neighborhoods?city_id=${encodeURIComponent(cityId)}`, {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) return;
                const data = await res.json();
                (data.neighborhoods || []).forEach((n) => {
                    const opt = document.createElement('option');
                    opt.value = String(n.id);
                    opt.textContent = n.name;
                    if (n.latitude && n.longitude) {
                        opt.dataset.lat = String(n.latitude);
                        opt.dataset.lng = String(n.longitude);
                    }
                    if (String(n.id) === String(currentValue)) {
                        opt.selected = true;
                    }
                    neighborhoodSelect.appendChild(opt);
                });
                neighborhoodSelect.dispatchEvent(new Event('change'));
            } catch {
                // Keep empty default if offline
            }
        });
    });

    // 7. Image upload preview
    document.querySelectorAll('input[type="file"][data-image-preview]').forEach((input) => {
        const targetId = input.getAttribute('data-image-preview');
        const container = targetId ? document.getElementById(targetId) : null;
        if (!container) return;

        input.addEventListener('change', () => {
            (container.__previewUrls || []).forEach((url) => URL.revokeObjectURL(url));
            container.__previewUrls = [];
            container.innerHTML = '';
            const files = Array.from(input.files || []);
            files.forEach((file) => {
                if (!file.type.startsWith('image/')) return;
                const box = document.createElement('figure');
                box.className = 'upload-preview-item';
                const img = document.createElement('img');
                const previewUrl = URL.createObjectURL(file);
                container.__previewUrls.push(previewUrl);
                img.src = previewUrl;
                img.alt = tr("Aperçu : :v0", {v0: (file.name)});
                const caption = document.createElement('figcaption');
                caption.className = 'upload-preview-caption';
                caption.textContent = file.name;
                box.append(img, caption);
                container.appendChild(box);
            });
            const count = files.filter((file) => file.type.startsWith('image/')).length;
            container.setAttribute('aria-label', count === 1 ? tr("1 image sélectionnée") : tr(":v0 images sélectionnées", {v0: (count)}));
        });
    });
});
