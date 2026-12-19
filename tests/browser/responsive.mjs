import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright-core');
const base = process.env.BASE_URL || 'http://127.0.0.1:8765';
const accounts = JSON.parse(process.env.TEST_ACCOUNTS || '{}');
const widths = process.env.QUICK
    ? [320, 390, 768, 960, 1024, 1440, 3440]
    : [320, 360, 375, 390, 414, 430, 480, 576, 640, 701, 768, 820, 900, 960, 1024, 1101, 1280, 1366, 1440, 1600, 1920, 2560, 3440, 3840];
const publicPages = ['/', '/a-propos', '/carte', '/signalements', '/signalements/1', '/connexion', '/inscription', '/mot-de-passe-oublie', '/reinitialiser-mot-de-passe/test-token'];
const sharedPages = ['/profil', '/notifications'];
const rolePages = {
    admin: ['/admin/tableau-de-bord', '/admin/carte', '/admin/signalements', '/admin/signalements/1',
        '/admin/utilisateurs', '/admin/utilisateurs/creer', '/admin/utilisateurs/1/modifier',
        '/admin/services', '/admin/categories', '/admin/territoires', '/admin/exports', '/admin/parametres'],
    agent: ['/agent/tableau-de-bord', '/agent/signalements', '/agent/historique', '/agent/signalements/1'],
    citizen: ['/citoyen/tableau-de-bord', '/citoyen/mes-signalements', '/citoyen/signaler',
        '/citoyen/mes-signalements/1', '/citoyen/mes-signalements/5/modifier'],
};
const browser = await chromium.launch({
    executablePath: process.env.CHROME_PATH || (process.platform === 'win32' ? 'C:/Program Files/Google/Chrome/Application/chrome.exe' : undefined),
    headless: true,
});
const failures = [];
let checks = 0;

async function runRole(role, pages) {
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    // External fonts and map tiles are unnecessary for layout checks.
    await context.route('**/*', (route) => {
        const url = new URL(route.request().url());
        if (url.pathname === '/api/geocode/search') {
            return route.fulfill({ json: { results: [{ label: 'Rabat, Maroc', latitude: 34.02, longitude: -6.84 }] } });
        }
        return url.origin === new URL(base).origin ? route.continue() : route.abort();
    });
    const page = await context.newPage();
    page.on('pageerror', (error) => failures.push(role + ' page error: ' + error.message));
    if (role !== 'public') {
        assert(accounts[role], 'Missing test account for ' + role);
        await page.goto(base + '/connexion');
        await page.locator('#email').fill(accounts[role].email);
        await page.locator('#password').fill(accounts[role].password);
        await Promise.all([page.waitForURL('**/tableau-de-bord'), page.locator('button[type=submit]').click()]);
    }
    for (const path of pages) {
        await page.setViewportSize({ width: 1440, height: 900 });
        const response = await page.goto(base + path, { waitUntil: 'domcontentloaded' });
        if (!response || response.status() >= 400 || new URL(page.url()).pathname !== path) {
            failures.push(role + ' ' + path + ' navigation ' + (response?.status() ?? 'none') + ' ' + page.url());
            continue;
        }
        await page.emulateMedia({ colorScheme: 'dark' });
        await page.locator('[data-theme-select]').selectOption('system');
        await page.waitForFunction(() => document.documentElement.dataset.theme === 'dark');
        await page.emulateMedia({ colorScheme: 'light' });
        await page.waitForFunction(() => document.documentElement.dataset.theme === 'light');
        for (const theme of ['light', 'dark', 'system']) {
            await page.locator('[data-theme-select]').selectOption(theme);
            for (const width of widths) {
                const height = width <= 480 ? 740 : 900;
                await page.setViewportSize({ width, height });
                const result = await page.evaluate(() => {
                    const root = document.documentElement;
                    return {
                        width: root.clientWidth,
                        scroll: root.scrollWidth,
                        theme: root.dataset.theme,
                        offenders: root.scrollWidth > root.clientWidth + 1
                            ? [...document.querySelectorAll('body *')].filter((el) => {
                                const rect = el.getBoundingClientRect();
                                return rect.width && rect.right > root.clientWidth + 2 &&
                                    !el.closest('.leaflet-container, .table-responsive, .workspace-sidebar');
                            }).slice(0, 5).map((el) => el.tagName + '.' + String(el.className).slice(0, 75))
                            : [],
                    };
                });
                checks++;
                if (result.scroll > result.width + 1) {
                    failures.push(role + ' ' + path + ' ' + width + ' ' + theme + ' overflow ' + result.scroll + ' ' + result.offenders.join(','));
                }
                if (theme !== 'system' && result.theme !== theme) failures.push('Theme mismatch ' + path);
            }
        }
        for (const viewport of [{ width: 740, height: 390 }, { width: 1024, height: 768 }]) {
            await page.setViewportSize(viewport);
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), true, 'Landscape overflow ' + path);
        }
        await page.setViewportSize({ width: 375, height: 667 });
        if (await page.locator('[data-urbancare-map]').count()) {
            await page.locator('.leaflet-container').first().waitFor();
            const layers = page.locator('.leaflet-control-layers').first();
            await layers.hover();
            if (await layers.locator('.leaflet-control-layers-toggle').isVisible()) {
                await layers.locator('.leaflet-control-layers-toggle').click();
            }
            await layers.getByText('Satellite', { exact: true }).click();
            await layers.getByText('Carte', { exact: true }).click();
        }
        const filters = page.locator('[data-map-filter-panel]');
        if (await filters.count()) {
            assert.equal(await filters.evaluate((el) => el.open), false);
            await filters.locator('summary').click();
            await filters.locator('input[name="search"]').fill('Rabat');
            await filters.locator('[data-map-reset]').click();
            assert.equal(await filters.locator('input[name="search"]').inputValue(), '');
            await filters.locator('button[type="submit"]').click();
            assert.equal(await filters.evaluate((el) => el.open), false);
        }
        if (await page.locator('[data-map-search-input]').count()) {
            await page.locator('[data-map-search-input]').fill('Rabat');
            await page.locator('[data-map-search-btn]').click();
            await page.locator('.search-result-btn').first().click();
            assert.ok(await page.locator('input[name="latitude"]').inputValue());
        }
        if (await page.locator('input[name="title"]').count()) {
            await page.locator('input[name="title"]').first().fill('Essai de mise en page');
        }
        if (role === 'public') {
            await page.locator('[data-nav-toggle]').click();
            assert.equal(await page.locator('[data-nav-toggle]').getAttribute('aria-expanded'), 'true');
            await page.keyboard.press('Escape');
            assert.equal(await page.locator('[data-nav-toggle]').getAttribute('aria-expanded'), 'false');
        } else {
            const actions = page.locator('[data-workspace-actions]');
            await actions.locator('summary').click();
            assert.equal(await actions.locator('[data-theme-select]').isVisible(), true);
            await actions.locator('summary').click();
            await page.locator('[data-sidebar-toggle]').click();
            assert.equal(await page.locator('[data-sidebar-toggle]').getAttribute('aria-expanded'), 'true');
            await page.keyboard.press('Escape');
            assert.equal(await page.locator('[data-sidebar-toggle]').getAttribute('aria-expanded'), 'false');
            await page.setViewportSize({ width: 1366, height: 900 });
            await page.locator('[data-sidebar-toggle]').click();
            assert.equal(await page.locator('body').evaluate((el) => el.classList.contains('workspace-sidebar-collapsed')), true);
            await page.locator('[data-sidebar-toggle]').click();
        }
    }
    await page.setViewportSize({ width: 320, height: 740 });
    await page.goto(base + '/langue/ar');
    await page.goto(base + '/');
    assert.equal(await page.locator('html').getAttribute('dir'), 'rtl');
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), true, 'RTL overflow');
    await page.locator('[data-nav-toggle]').click();
    if (role !== 'public') {
        assert.equal(await page.locator('.public-logout-form button').isVisible(), true);
        assert.equal(await page.locator('.public-notifications-link').isVisible(), true);
    }
    await page.keyboard.press('Escape');
    await page.goto(base + '/langue/fr');
    await context.close();
}

try {
    if (!process.env.TOUCH_ONLY) {
        await runRole('public', publicPages);
        for (const [role, pages] of Object.entries(rolePages)) {
            if (accounts[role]) await runRole(role, [...pages, ...sharedPages]);
        }
    }
    const touch = await browser.newContext({
        viewport: { width: 390, height: 844 }, deviceScaleFactor: 3, isMobile: true, hasTouch: true,
    });
    await touch.route('**/*', (route) => new URL(route.request().url()).origin === new URL(base).origin
        ? route.continue() : route.abort());
    const touchPage = await touch.newPage();
    await touchPage.goto(base + '/carte');
    await touchPage.locator('[data-nav-toggle]').tap();
    await touchPage.locator('[data-nav-toggle]').tap();
    await touchPage.locator('[data-map-filter-panel] summary').tap();
    assert.equal(await touchPage.locator('[data-map-filter-panel]').evaluate((el) => el.open), true);
    assert.equal(await touchPage.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), true);
    assert.equal(await touchPage.evaluate(() => devicePixelRatio), 3);
    await touch.close();
} finally {
    await browser.close();
}
console.log('Viewport checks:', checks, 'Failures:', failures.length);
for (const failure of [...new Set(failures)].slice(0, 100)) console.log(failure);
if (failures.length) process.exitCode = 1;
