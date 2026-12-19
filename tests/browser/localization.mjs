import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright-core');
const base = process.env.BASE_URL;
const accounts = JSON.parse(process.env.TEST_ACCOUNTS || '{}');
const report = process.env.REPORT_ID;
const agent = process.env.AGENT_ID;
assert(base && accounts.admin && accounts.agent && accounts.citizen && report && agent,
    'Set BASE_URL, TEST_ACCOUNTS, REPORT_ID and AGENT_ID for an isolated test database.');

const paths = {
    public: ['/', '/a-propos', '/carte', '/signalements', '/connexion', '/inscription', '/mot-de-passe-oublie', '/signalements/' + report, '/agents/' + agent],
    admin: ['/admin/tableau-de-bord', '/admin/utilisateurs', '/admin/evaluations', '/admin/signalements', '/admin/signalements/' + report, '/admin/carte', '/admin/categories', '/admin/services', '/admin/territoires', '/admin/exports', '/admin/parametres', '/profil', '/notifications'],
    agent: ['/agent/tableau-de-bord', '/agent/signalements', '/agent/historique', '/agent/signalements/' + report, '/profil', '/notifications'],
    citizen: ['/citoyen/tableau-de-bord', '/citoyen/mes-signalements', '/citoyen/mes-signalements/' + report, '/citoyen/signaler', '/profil', '/notifications'],
};

const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH, headless: true });
const failures = [];
let checks = 0;
try {
    for (const role of Object.keys(paths)) {
        const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
        await context.route('**/*', route => {
            const url = new URL(route.request().url());
            return url.origin === new URL(base).origin ? route.continue() : route.abort();
        });
        const page = await context.newPage();
        page.on('pageerror', error => failures.push(role + ' browser error: ' + error.message));
        if (role !== 'public') {
            await page.goto(base + '/connexion');
            await page.locator('#email').fill(accounts[role].email);
            await page.locator('#password').fill(accounts[role].password);
            await Promise.all([
                page.waitForURL('**/tableau-de-bord'),
                page.locator('button[type=submit]').click(),
            ]);
        }
        for (const locale of ['fr', 'en', 'ar']) {
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.goto(base + '/');
            await page.locator('.language-switcher summary').click();
            await Promise.all([
                page.waitForLoadState('load'),
                page.locator('.language-switcher a[lang="' + locale + '"]').click(),
            ]);
            await page.waitForFunction(l => document.documentElement.lang === l, locale);
            for (const path of paths[role]) {
                for (const width of [390, 768, 1440]) {
                    await page.setViewportSize({ width, height: 900 });
                    const response = await page.goto(base + path);
                    const state = await page.evaluate(() => ({
                        lang: document.documentElement.lang,
                        dir: document.documentElement.dir,
                        overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
                    }));
                    if (response.status() !== 200 || state.lang !== locale ||
                        state.dir !== (locale === 'ar' ? 'rtl' : 'ltr') || state.overflow > 1) {
                        failures.push(role + ' ' + locale + ' ' + width + ' ' + path + ' ' + JSON.stringify({ status: response.status(), ...state }));
                    }
                    checks++;
                }
            }
        }
        await context.close();
    }
} finally {
    await browser.close();
}
console.log('Completed ' + checks + ' page and viewport checks.');
if (failures.length) {
    console.error(failures.join('\n'));
    process.exitCode = 1;
}
