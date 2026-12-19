# Responsive browser checks

For agent-rating layout checks, run `node tests/browser/agent-ratings.mjs` against an isolated test database with a resolved, assigned report. Set `BASE_URL`, `TEST_ACCOUNTS`, `REPORT_ID`, and `AGENT_ID` alongside the Playwright settings below. The checks cover the profile, public agent page, rating form, and administrator view at five widths in each theme.

The browser checks use Playwright Core and a locally running UrbanCare instance. Use an isolated, seeded test database. The checks do not submit application forms.

Install Playwright Core outside the application dependencies or use an existing installation. Set `PLAYWRIGHT_MODULE` to its package path if it is not installed locally. Set `CHROME_PATH` to a Chromium or Chrome executable if needed. On other platforms Playwright's installed Chromium is used by default.

Set `BASE_URL` to the local application URL. Set `TEST_ACCOUNTS` to a JSON object containing `admin`, `agent`, and `citizen` entries, each with `email` and `password` fields. The seeded fixture expects report IDs 1 and 5. Omit accounts to run only public pages.

Run `node tests/browser/responsive.mjs`. Set `QUICK=1` for a smaller width matrix or `TOUCH_ONLY=1` for the high-DPI touch smoke test. The full run checks the requested widths plus an intermediate width, three theme settings, RTL, landscape layout, navigation, map backgrounds, filters and the location picker. External fonts and map tiles are blocked during these checks, and geocoding search is mocked.

For localization checks, run `node tests/browser/localization.mjs` against an isolated seeded database. Set `BASE_URL`, `TEST_ACCOUNTS`, `REPORT_ID` and `AGENT_ID` along with the browser settings above. The script switches languages through the interface and checks public, citizen, agent and administrator pages at mobile, tablet and desktop widths.
