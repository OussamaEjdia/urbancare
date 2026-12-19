# UrbanCare translation audit

## Scope and findings

The audit covered the Blade views, shared components, controllers, request validation, enums, notifications, email templates, map and chart scripts, and locale selection. French was the source language. Arabic existed, but much of the interface still contained French. English was not available in the selector.

## Implementation plan and changes

1. Keep Laravel localization as the source of interface translations and add English alongside French and Arabic.
2. Move interface labels and messages into the shared catalogs. Use the same catalogs in JavaScript for maps, charts and interactive controls.
3. Localize known category and department labels at display time. Preserve custom database values, report descriptions, comments and other user-entered text.
4. Persist the selected language in the session and, for signed-in users, their existing account preference. Provide the selector in public and workspace layouts.
5. Set document language and direction, mirror directional arrows, retain geographic map orientation, and adjust Arabic typography.
6. Exercise the public and role-specific pages, validation, notifications, language persistence and responsive layouts.

## Verification

The Laravel suite passed with 46 tests and 825 assertions. The production frontend build passed. Browser smoke checks passed for 34 routes in French, English and Arabic at widths of 390, 768 and 1440 pixels, for 306 page and viewport combinations. Checks verified HTTP success, selected language, document direction, horizontal overflow and browser page errors. The browser checks used an isolated seeded database and blocked external map tiles and fonts.

### Browser routes

All routes below were checked in all three languages and at all three widths. Report and agent IDs refer to the isolated fixture.

| Area | Routes |
| --- | --- |
| Public | `/`, `/a-propos`, `/carte`, `/signalements`, `/connexion`, `/inscription`, `/mot-de-passe-oublie`, `/signalements/{report}`, `/agents/{agent}` |
| Administrator | `/admin/tableau-de-bord`, `/admin/utilisateurs`, `/admin/evaluations`, `/admin/signalements`, `/admin/signalements/{report}`, `/admin/carte`, `/admin/categories`, `/admin/services`, `/admin/territoires`, `/admin/exports`, `/admin/parametres`, `/profil`, `/notifications` |
| Agent | `/agent/tableau-de-bord`, `/agent/signalements`, `/agent/historique`, `/agent/signalements/{report}`, `/profil`, `/notifications` |
| Citizen | `/citoyen/tableau-de-bord`, `/citoyen/mes-signalements`, `/citoyen/mes-signalements/{report}`, `/citoyen/signaler`, `/profil`, `/notifications` |

Feature tests also checked translated validation, status and catalog labels, stored notification rendering, and account language persistence. The browser smoke test did not submit every form or exercise every interactive state. External geocoding, live map tiles, email clients and PDF rendering require separate environment-specific verification.

## Remaining review

Some longer catalog entries were machine-assisted drafts. Common interface terms and workflows received additional corrections, but a native-language review of the full Arabic and English catalogs is still recommended. User-authored content and unrecognized custom labels remain in their original language. The audit does not establish that every possible dynamic state or third-party message has been translated.
