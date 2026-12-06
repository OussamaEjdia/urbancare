import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile workspace sidebar drawer
    const sidebar = document.querySelector('[data-workspace-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');

    const closeSidebar = () => {
        sidebar?.classList.remove('is-open');
        backdrop?.classList.remove('is-open');
    };

    sidebarToggle?.addEventListener('click', () => {
        sidebar?.classList.toggle('is-open');
        backdrop?.classList.toggle('is-open');
    });

    backdrop?.addEventListener('click', closeSidebar);

    // 2. Mobile public navigation drawer
    const navToggle = document.querySelector('[data-nav-toggle]');
    const navLinks = document.querySelector('[data-public-nav-links]');
    navToggle?.addEventListener('click', () => {
        navLinks?.classList.toggle('is-open');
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
        form.addEventListener('submit', () => {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.dataset.originalText = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.textContent = 'Traitement en cours...';
            }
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
            container.innerHTML = '';
            const files = Array.from(input.files || []).slice(0, 6);
            files.forEach((file) => {
                if (!file.type.startsWith('image/')) return;
                const reader = new FileReader();
                reader.onload = (e) => {
                    const box = document.createElement('div');
                    box.className = 'upload-preview-item';
                    const img = document.createElement('img');
                    img.src = String(e.target?.result || '');
                    img.alt = file.name;
                    box.appendChild(img);
                    container.appendChild(box);
                };
                reader.readAsDataURL(file);
            });
        });
    });
});
