import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright-core');
const base = process.env.BASE_URL;
const accounts = JSON.parse(process.env.TEST_ACCOUNTS || '{}');
const reportId = process.env.REPORT_ID;
const agentId = process.env.AGENT_ID;
assert(base && accounts.citizen && accounts.agent && accounts.admin && reportId && agentId,
    'Provide BASE_URL, TEST_ACCOUNTS, REPORT_ID and AGENT_ID for an isolated test database.');

const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH, headless: true });
let checks = 0;
try {
    for (const role of ['citizen', 'agent', 'admin', 'public']) {
        const context = await browser.newContext();
        const page = await context.newPage();
        if (role !== 'public') {
            await page.goto(base + '/connexion');
            await page.locator('#email').fill(accounts[role].email);
            await page.locator('#password').fill(accounts[role].password);
            await Promise.all([
                page.waitForURL('**/tableau-de-bord'),
                page.locator('button[type=submit]').click(),
            ]);
        }
        const paths = role === 'public' ? ['/agents/' + agentId]
            : role === 'citizen' ? ['/profil', '/citoyen/mes-signalements/' + reportId]
            : role === 'admin' ? ['/profil', '/admin/evaluations'] : ['/profil'];
        for (const path of paths) {
            const response = await page.goto(base + path);
            assert.equal(response.status(), 200, role + ' ' + path);
            const ratingForm = page.locator('#evaluation details');
            if (await ratingForm.count()) {
                await ratingForm.locator('summary').click();
            }
            for (const theme of ['light', 'dark', 'system']) {
                await page.locator('[data-theme-choice="' + theme + '"]').first().click();
                if (theme !== 'system') {
                    await page.waitForFunction((value) => document.documentElement.dataset.theme === value, theme);
                }
                for (const width of [320, 390, 768, 1024, 1440]) {
                    await page.setViewportSize({ width, height: 850 });
                    const fits = await page.evaluate(() =>
                        document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1);
                    assert(fits, role + ' ' + path + ' ' + theme + ' ' + width + ' overflows');
                    checks++;
                }
            }
        }
        await context.close();
    }
    console.log('Passed ' + checks + ' responsive layout checks.');
} finally {
    await browser.close();
}
