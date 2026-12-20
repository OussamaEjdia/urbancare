import { tr } from './i18n';

const authRootSelector = '[data-auth-switch-root]';
const authPaths = new Set(['/connexion', '/inscription']);

function reducedMotionIsEnabled() {
    return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
}

export function initializeAuthInteractions(scope = document) {
    const root = scope.matches?.(authRootSelector) ? scope : scope.querySelector?.(authRootSelector);
    if (!root) return;

    root.querySelectorAll('input[type="password"]').forEach((input) => {
        if (input.closest('.password-field')) return;

        const wrapper = document.createElement('div');
        wrapper.className = 'password-field';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'password-visibility-toggle';
        toggle.textContent = tr('Afficher');
        toggle.setAttribute('aria-label', tr('Afficher le mot de passe'));
        toggle.setAttribute('aria-controls', input.id);
        toggle.setAttribute('aria-pressed', 'false');
        toggle.addEventListener('click', () => {
            const isVisible = input.type === 'text';
            input.type = isVisible ? 'password' : 'text';
            toggle.textContent = isVisible ? tr('Afficher') : tr('Masquer');
            toggle.setAttribute('aria-label', `${isVisible ? tr('Afficher') : tr('Masquer')} le mot de passe`);
            toggle.setAttribute('aria-pressed', String(!isVisible));
            input.focus();
        });
        wrapper.appendChild(toggle);
    });

    root.querySelectorAll('form[data-loading-submit]').forEach((form) => {
        if (form.dataset.authLoadingBound === 'true') return;
        form.dataset.authLoadingBound = 'true';

        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) return;
            const submitButton = form.querySelector('button[type="submit"]');
            if (!submitButton || submitButton.disabled) return;

            submitButton.dataset.originalText = submitButton.innerHTML;
            submitButton.dataset.loading = 'true';
            submitButton.setAttribute('aria-busy', 'true');
            submitButton.disabled = true;
            submitButton.textContent = tr('Traitement en cours...');
        });
    });
}

function nextFrame() {
    return new Promise((resolve) => requestAnimationFrame(() => resolve()));
}

function wait(milliseconds) {
    return new Promise((resolve) => window.setTimeout(resolve, milliseconds));
}

async function fetchAuthView(url) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: {
            Accept: 'text/html',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });
    if (!response.ok) throw new Error(`Authentication view request failed (${response.status}).`);

    const markup = await response.text();
    const nextDocument = new DOMParser().parseFromString(markup, 'text/html');
    return {
        root: nextDocument.querySelector(authRootSelector),
        title: nextDocument.title.trim(),
    };
}

function updateAuthView(currentRoot, nextRoot, title, url, pushHistory) {
    nextRoot.dataset.authSwitchIncoming = 'true';
    currentRoot.replaceWith(nextRoot);
    if (title) document.title = title;
    if (pushHistory) window.history.pushState({ authMode: nextRoot.dataset.authMode }, '', url);
    initializeAuthInteractions(nextRoot);
}

async function switchAuthView(url, { pushHistory = true } = {}) {
    const currentRoot = document.querySelector(authRootSelector);
    if (!currentRoot) return false;

    const target = new URL(url, window.location.href);
    if (target.origin !== window.location.origin || !authPaths.has(target.pathname)) return false;
    const nextMode = target.pathname === '/inscription' ? 'register' : 'login';
    if (currentRoot.dataset.authMode === nextMode) return true;

    const { root: nextRoot, title } = await fetchAuthView(target.href);
    if (!nextRoot) return false;

    const update = () => updateAuthView(currentRoot, nextRoot, title, target.pathname + target.search, pushHistory);
    if (!reducedMotionIsEnabled() && typeof document.startViewTransition === 'function') {
        let updated = false;
        try {
            const transition = document.startViewTransition(() => {
                update();
                updated = true;
            });
            await transition.finished;
            return true;
        } catch {
            if (updated) return true;
        }
    }

    if (!reducedMotionIsEnabled()) {
        currentRoot.classList.add('is-switching-out');
        await wait(170);
    }
    update();

    if (!reducedMotionIsEnabled()) {
        const incomingRoot = document.querySelector(authRootSelector);
        incomingRoot?.classList.add('is-switching-in');
        await nextFrame();
        await wait(500);
        incomingRoot?.classList.remove('is-switching-in');
    }
    return true;
}

export function initializeAuthTransitions(scope = document) {
    if (!scope.querySelector?.(authRootSelector)) return;

    let switching = false;
    let queuedNavigation = null;
    const runNavigation = async (url, pushHistory = true) => {
        switching = true;
        document.querySelector(authRootSelector)?.setAttribute('aria-busy', 'true');
        try {
            const changed = await switchAuthView(url, { pushHistory });
            if (!changed) window.location.assign(url);
        } catch {
            window.location.assign(url);
        } finally {
            switching = false;
            document.querySelector(authRootSelector)?.removeAttribute('aria-busy');

            const pending = queuedNavigation;
            queuedNavigation = null;
            if (pending) {
                const pendingPath = new URL(pending.url, window.location.href).pathname;
                const pendingMode = pendingPath === '/inscription' ? 'register' : 'login';
                const currentMode = document.querySelector(authRootSelector)?.dataset.authMode;
                if (pendingMode !== currentMode) void runNavigation(pending.url, pending.pushHistory);
            }
        }
    };

    document.addEventListener('click', (event) => {
        const link = event.target.closest?.('a[data-auth-switch]');
        if (!link || event.defaultPrevented || event.button !== 0
            || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey
            || link.target || link.hasAttribute('download')) return;

        const target = new URL(link.href, window.location.href);
        if (target.origin !== window.location.origin || !authPaths.has(target.pathname)) return;

        event.preventDefault();
        if (switching) {
            queuedNavigation = { url: target.href, pushHistory: true };
            return;
        }
        if (target.pathname === window.location.pathname) return;
        void runNavigation(target.href);
    });

    window.addEventListener('popstate', () => {
        const path = window.location.pathname;
        const currentRoot = document.querySelector(authRootSelector);
        if (!authPaths.has(path)) {
            window.location.reload();
            return;
        }
        const nextMode = path === '/inscription' ? 'register' : 'login';
        if (switching) {
            queuedNavigation = { url: window.location.href, pushHistory: false };
            return;
        }
        if (nextMode === currentRoot?.dataset.authMode) return;
        void runNavigation(window.location.href, false);
    });
}
