import './bootstrap';
import './reactions';

document.addEventListener('DOMContentLoaded', () => {
    const root = document.documentElement;
    const themeSelects = document.querySelectorAll('[data-theme-select]');
    const themeButtons = document.querySelectorAll('[data-theme-choice]');
    const systemTheme = matchMedia('(prefers-color-scheme: dark)');
    const applyTheme = (preference) => {
        root.dataset.themePreference = preference;
        root.dataset.theme = preference === 'system' ? (systemTheme.matches ? 'dark' : 'light') : preference;
        themeSelects.forEach((select) => { select.value = preference; });
        themeButtons.forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.themeChoice === preference));
        });
        document.dispatchEvent(new CustomEvent('urbancare:themechange', { detail: root.dataset.theme }));
    };
    applyTheme(root.dataset.themePreference || 'system');
    themeSelects.forEach((select) => select.addEventListener('change', () => {
        try { localStorage.setItem('urbancare-theme', select.value); } catch {}
        applyTheme(select.value);
    }));
    themeButtons.forEach((button) => button.addEventListener('click', () => {
        const preference = button.dataset.themeChoice;
        try { localStorage.setItem('urbancare-theme', preference); } catch {}
        applyTheme(preference);
    }));
    systemTheme.addEventListener('change', () => {
        if (root.dataset.themePreference === 'system') applyTheme('system');
    });

    const sidebar = document.querySelector('[data-workspace-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    const drawerWidth = matchMedia('(max-width: 60rem)');
    let sidebarOpen = false;
    let collapsed = false;
    try { collapsed = localStorage.getItem('urbancare-sidebar-collapsed') === 'true'; } catch {}

    sidebar?.querySelectorAll('.sidebar-link').forEach((link) => {
        link.title = link.textContent.trim();
    });

    const syncSidebar = () => {
        if (!sidebar) return;
        const drawer = drawerWidth.matches;
        document.body.classList.toggle('workspace-sidebar-collapsed', !drawer && collapsed);
        document.body.classList.toggle('workspace-menu-open', drawer && sidebarOpen);
        sidebar?.classList.toggle('is-open', drawer && sidebarOpen);
        backdrop?.classList.toggle('is-open', drawer && sidebarOpen);
        if (sidebar) sidebar.inert = drawer && !sidebarOpen;
        const expanded = drawer ? sidebarOpen : !collapsed;
        sidebarToggle?.setAttribute('aria-expanded', String(expanded));
        sidebarToggle?.setAttribute('aria-label', drawer
            ? (expanded ? 'Fermer le menu de l’espace' : 'Ouvrir le menu de l’espace')
            : (expanded ? 'Réduire la navigation' : 'Développer la navigation'));
        const label = sidebarToggle?.querySelector('.workspace-menu-label');
        if (label) label.textContent = drawer ? 'Menu' : (expanded ? 'Réduire' : 'Développer');
    };
    const closeSidebar = (restoreFocus = false) => {
        const wasOpen = sidebarOpen;
        sidebarOpen = false;
        syncSidebar();
        if (restoreFocus && wasOpen) sidebarToggle?.focus();
    };
    sidebarToggle?.addEventListener('click', () => {
        if (drawerWidth.matches) {
            sidebarOpen = !sidebarOpen;
            syncSidebar();
            if (sidebarOpen) sidebar?.querySelector('[data-sidebar-close]')?.focus();
        } else {
            collapsed = !collapsed;
            try { localStorage.setItem('urbancare-sidebar-collapsed', String(collapsed)); } catch {}
            syncSidebar();
        }
    });
    backdrop?.addEventListener('click', () => closeSidebar(true));
    document.querySelector('[data-sidebar-close]')?.addEventListener('click', () => closeSidebar(true));
    drawerWidth.addEventListener('change', () => closeSidebar());
    syncSidebar();

    const navToggle = document.querySelector('[data-nav-toggle]');
    const navPanel = document.querySelector('[data-public-nav-panel]');
    const publicWidth = matchMedia('(max-width: 75rem)');
    const setPublicNavOpen = (isOpen) => {
        navPanel?.classList.toggle('is-open', isOpen);
        navToggle?.setAttribute('aria-expanded', String(isOpen));
        navToggle?.setAttribute('aria-label', isOpen ? 'Fermer le menu de navigation' : 'Ouvrir le menu de navigation');
    };
    navToggle?.addEventListener('click', () => setPublicNavOpen(!navPanel?.classList.contains('is-open')));
    navPanel?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setPublicNavOpen(false)));
    publicWidth.addEventListener('change', () => setPublicNavOpen(false));
    document.addEventListener('click', (event) => {
        if (navPanel?.classList.contains('is-open') && !navPanel.contains(event.target) && !navToggle?.contains(event.target)) {
            setPublicNavOpen(false);
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            if (sidebarOpen) closeSidebar(true);
            if (navPanel?.classList.contains('is-open')) {
                setPublicNavOpen(false);
                navToggle?.focus();
            }
        }
        if (event.key === 'Tab' && sidebarOpen && sidebar) {
            const items = [...sidebar.querySelectorAll('a[href], button:not([disabled])')].filter((item) => item.getClientRects().length);
            if (!items.length) return;
            if (event.shiftKey && document.activeElement === items[0]) {
                event.preventDefault();
                items.at(-1).focus();
            } else if (!event.shiftKey && document.activeElement === items.at(-1)) {
                event.preventDefault();
                items[0].focus();
            }
        }
    });

    const compactActions = matchMedia('(max-width: 36rem)');
    const actionsPanel = document.querySelector('[data-workspace-actions]');
    if (actionsPanel) {
        const syncActions = () => { actionsPanel.open = !compactActions.matches; };
        syncActions();
        compactActions.addEventListener('change', syncActions);
    }

    const compactFilters = matchMedia('(max-width: 36rem)');
    document.querySelectorAll('[data-map-filter-panel]').forEach((panel) => {
        const sync = () => { panel.open = !compactFilters.matches; };
        sync();
        compactFilters.addEventListener('change', sync);
    });

    // Make horizontally scrollable tables reachable by keyboard when needed.
    document.querySelectorAll('.table-responsive').forEach((table) => {
        const update = () => {
            const scrollable = table.scrollWidth > table.clientWidth + 1;
            if (scrollable) {
                table.tabIndex = 0;
                table.setAttribute('role', 'region');
                table.setAttribute('aria-label', 'Tableau défilant horizontalement');
            } else {
                table.removeAttribute('tabindex');
                table.removeAttribute('role');
                table.removeAttribute('aria-label');
            }
        };
        if ('ResizeObserver' in window) new ResizeObserver(update).observe(table);
        else window.addEventListener('resize', update);
        update();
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
            if (form.hasAttribute('data-comment-form') && submitBtn?.disabled) {
                event.preventDefault();
                return;
            }
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.dataset.originalText = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.textContent = form.hasAttribute('data-comment-form') ? 'Publication en cours...' : 'Traitement en cours...';
            }
        });
    });

    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-comment-form] button[type="submit"][data-original-text]').forEach((button) => {
            button.innerHTML = button.dataset.originalText;
            button.disabled = false;
            delete button.dataset.originalText;
        });
    });

    // 6. Cascading City -> Neighborhood select
    document.querySelectorAll('[data-city-select]').forEach((citySelect) => {
        const targetSelector = citySelect.getAttribute('data-neighborhood-target');
        if (!targetSelector) return;

        const neighborhoodSelect = document.querySelector(targetSelector);
        if (!neighborhoodSelect) return;

        const emptyLabel = neighborhoodSelect.getAttribute('data-empty-label') || 'Tous les quartiers';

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
                img.alt = `Aperçu : ${file.name}`;
                const caption = document.createElement('figcaption');
                caption.className = 'upload-preview-caption';
                caption.textContent = file.name;
                box.append(img, caption);
                container.appendChild(box);
            });
            const count = files.filter((file) => file.type.startsWith('image/')).length;
            container.setAttribute('aria-label', count === 1 ? '1 image sélectionnée' : `${count} images sélectionnées`);
        });
    });
});
