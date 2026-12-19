/* Public report cards */
body.public-site .report-cards-grid:has(> .report-card.report-card--modern) {
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 1.1rem;
}

body.public-site .report-card.report-card--modern {
    --card-paper: var(--uc-surface, #fffdf7);
    --card-paper-end: #f4f4e9;
    --card-ink: var(--uc-text, #20342d);
    --card-muted: var(--uc-text-muted, #5a6e63);
    --card-border: var(--uc-border, #d9d9ca);
    --card-green: #245e4b;
    --card-green-soft: #e4eee5;
    --card-action: #245e4b;
    --card-action-hover: #153b32;
    --card-action-text: #fffdf7;
    --card-accent: var(--uc-terracotta, #bd5d3d);
    --card-accent-soft: #f6e6dc;
    --card-accent-ink: #91452f;
    --card-image: #e9eee3;
    --card-image-end: #dce7d9;
    --card-wave-one: #e4eee5;
    --card-wave-two: #d4e5d7;
    --card-new-bg: #e1eceb;
    --card-new-ink: #315b65;
    --card-valid-bg: #f5e8cb;
    --card-valid-ink: #745019;
    --card-progress-bg: #f6e2dc;
    --card-progress-ink: #913e32;
    min-width: 0;
    position: relative;
    isolation: isolate;
    padding: 0.85rem;
    overflow: hidden;
    background: linear-gradient(145deg, var(--card-paper) 48%, var(--card-paper-end));
    color: var(--card-ink);
    border: 1px solid var(--card-border);
    border-radius: 22px;
    box-shadow: 0 5px 18px rgb(23 48 39 / 8%);
    transition: transform 250ms ease, box-shadow 250ms ease, border-color 250ms ease;
}

html[data-theme="dark"] body.public-site .report-card.report-card--modern {
    --card-paper: #192c23;
    --card-paper-end: #14231b;
    --card-ink: #e0e9e1;
    --card-muted: #afc0b3;
    --card-border: #395244;
    --card-green: #a8d9bb;
    --card-green-soft: #263e31;
    --card-action: #86c4a2;
    --card-action-hover: #a8d9bb;
    --card-action-text: #102b23;
    --card-accent: #f1a07d;
    --card-accent-soft: #493327;
    --card-accent-ink: #ffd2ba;
    --card-image: #253c30;
    --card-image-end: #1c3026;
    --card-wave-one: #20382b;
    --card-wave-two: #294435;
    --card-new-bg: #243a3a;
    --card-new-ink: #aed4d1;
    --card-valid-bg: #46391f;
    --card-valid-ink: #f2ce87;
    --card-progress-bg: #462b2a;
    --card-progress-ink: #ffb5a8;
    box-shadow: 0 8px 22px rgb(0 0 0 / 22%);
}

body.public-site .report-card.report-card--modern:hover {
    transform: translateY(-4px);
    border-color: var(--card-accent);
    box-shadow: 0 12px 28px rgb(23 48 39 / 16%);
}

html[data-theme="dark"] body.public-site .report-card.report-card--modern:hover {
    box-shadow: 0 14px 30px rgb(0 0 0 / 32%);
}

body.public-site .report-card.report-card--modern .report-card-wave {
    position: absolute;
    inset-inline: 0;
    inset-block-end: 0;
    width: 100%;
    height: 78px;
    z-index: -1;
    pointer-events: none;
}

body.public-site .report-card.report-card--modern .report-card-wave path:first-child { fill: var(--card-wave-one); }
body.public-site .report-card.report-card--modern .report-card-wave path:last-child { fill: var(--card-wave-two); }

body.public-site .report-card.report-card--modern .report-card-heading,
body.public-site .report-card.report-card--modern .report-card-media,
body.public-site .report-card.report-card--modern .report-card-body { position: relative; }

body.public-site .report-card.report-card--modern .report-card-heading {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    margin-bottom: 0.65rem;
    min-width: 0;
}

body.public-site .report-card.report-card--modern .report-card-status,
body.public-site .report-card.report-card--modern .report-card-date,
body.public-site .report-card.report-card--modern .report-card-arrow,
body.public-site .report-card.report-card--modern .report-card-author,
body.public-site .report-card.report-card--modern .report-card-updated,
body.public-site .report-card.report-card--modern .report-card-consult {
    display: inline-flex;
    align-items: center;
}

body.public-site .report-card.report-card--modern .report-card-status {
    flex: 0 0 auto;
    gap: 0.35rem;
    padding: 0.35rem 0.7rem;
    border-radius: 999px;
    font-size: 0.88rem;
    font-weight: 700;
    line-height: 1.3;
    background: var(--card-new-bg);
    color: var(--card-new-ink);
}

body.public-site .report-card.report-card--modern .report-card-status.badge-resolved {
    background: var(--card-green-soft);
    color: var(--card-green);
}

body.public-site .report-card.report-card--modern .report-card-status.badge-validated {
    background: var(--card-valid-bg);
    color: var(--card-valid-ink);
}

body.public-site .report-card.report-card--modern .report-card-status.badge-in-progress,
body.public-site .report-card.report-card--modern .report-card-status.badge-rejected {
    background: var(--card-progress-bg);
    color: var(--card-progress-ink);
}

body.public-site .report-card.report-card--modern .report-card-date {
    gap: 0.35rem;
    min-width: 0;
    color: var(--card-muted);
    font-size: 0.85rem;
    line-height: 1.3;
    white-space: nowrap;
}

body.public-site .report-card.report-card--modern .report-card-arrow {
    flex: 0 0 36px;
    width: 36px;
    height: 36px;
    justify-content: center;
    margin-inline-start: auto;
    border: 1px solid var(--card-border);
    border-radius: 50%;
    color: var(--card-green);
    background: var(--card-paper);
    text-decoration: none;
    transition: background-color 250ms ease, color 250ms ease;
}

body.public-site .report-card.report-card--modern .report-card-arrow:hover {
    background: var(--card-green-soft);
    color: var(--card-green);
}

body.public-site .report-card.report-card--modern .report-card-thumb {
    width: 100%;
    height: auto;
    aspect-ratio: 5 / 2;
    overflow: hidden;
    border-radius: 14px;
    background: var(--card-image);
}

body.public-site .report-card.report-card--modern .report-card-thumb img,
body.public-site .report-card.report-card--modern:hover .report-card-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transform: none;
}

body.public-site .report-card.report-card--modern .report-card-no-image {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    width: 100%;
    height: 100%;
    padding: 0.75rem;
    background:
        repeating-radial-gradient(ellipse at 100% 0%, transparent 0 24px, rgb(116 146 119 / 10%) 25px 27px, transparent 28px 39px),
        linear-gradient(145deg, var(--card-image), var(--card-image-end));
    color: var(--card-muted);
    font-size: 0.85rem;
    text-align: center;
}

body.public-site .report-card.report-card--modern .report-card-no-image > .uc-icon {
    box-sizing: content-box;
    padding: 0.3rem;
    border: 1px solid var(--card-border);
    border-radius: 10px;
    color: var(--card-green);
    background: var(--card-paper);
}

body.public-site .report-card.report-card--modern .report-card-category-icon {
    position: absolute;
    inset-inline-start: 0.8rem;
    inset-block-end: -18px;
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border: 3px solid var(--card-paper);
    border-radius: 50%;
    background: var(--card-accent-soft);
    color: var(--card-accent-ink);
    box-shadow: 0 3px 8px rgb(23 48 39 / 14%);
}

html[data-theme="dark"] body.public-site .report-card.report-card--modern .report-card-category-icon {
    border-color: var(--card-paper);
}

body.public-site .report-card.report-card--modern .report-card-body {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 0.6rem;
    padding: 1.55rem 0 0;
}

body.public-site .report-card.report-card--modern .report-card-title {
    margin: 0;
    color: var(--card-ink);
    font-family: var(--uc-font);
    font-size: 1.2rem;
    font-weight: 700;
    line-height: 1.3;
    letter-spacing: normal;
    text-align: left;
    overflow-wrap: anywhere;
}

body.public-site .report-card.report-card--modern .report-card-title a {
    display: -webkit-box;
    overflow: hidden;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
    color: var(--card-ink);
    text-decoration: none;
}

body.public-site .report-card.report-card--modern .report-card-title a:hover { color: var(--card-green); }

body.public-site .report-card.report-card--modern .report-card-location {
    display: flex;
    align-items: flex-start;
    gap: 0.4rem;
    color: var(--card-muted);
    font-size: 0.9rem;
    line-height: 1.45;
    overflow-wrap: anywhere;
}

body.public-site .report-card.report-card--modern .report-card-location .uc-icon {
    flex: 0 0 auto;
    margin-top: 0.1rem;
    color: var(--card-accent);
}

body.public-site .report-card.report-card--modern .report-card-location strong {
    color: var(--card-green);
    font-weight: 700;
}

body.public-site .report-card.report-card--modern .report-card-excerpt {
    display: -webkit-box;
    overflow: hidden;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 3;
    margin: 0 0 0.2rem;
    color: var(--card-muted);
    font-size: 0.9rem;
    line-height: 1.6;
    text-align: left;
    overflow-wrap: anywhere;
}

[dir="rtl"] body.public-site .report-card.report-card--modern .report-card-title,
[dir="rtl"] body.public-site .report-card.report-card--modern .report-card-excerpt { text-align: right; }

body.public-site .report-card.report-card--modern .report-card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.6rem;
    margin-top: auto;
    padding-top: 0.8rem;
    border-top: 1px solid var(--card-border);
}

body.public-site .report-card.report-card--modern .report-card-details {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.4rem 0.7rem;
    min-width: 0;
    color: var(--card-muted);
    font-size: 0.8rem;
}

body.public-site .report-card.report-card--modern .report-card-author,
body.public-site .report-card.report-card--modern .report-card-updated { gap: 0.3rem; }
body.public-site .report-card.report-card--modern .report-card-author bdi { overflow-wrap: anywhere; }
body.public-site .report-card.report-card--modern .report-card-details .uc-icon { flex: 0 0 auto; }

body.public-site .report-card.report-card--modern .report-card-consult {
    justify-content: center;
    gap: 0.45rem;
    min-height: 38px;
    padding: 0.5rem 0.95rem;
    border-radius: 999px;
    background: var(--card-action);
    color: var(--card-action-text);
    font-size: 0.9rem;
    font-weight: 700;
    text-decoration: none;
    transition: background-color 250ms ease;
}

body.public-site .report-card.report-card--modern .report-card-consult:hover {
    background: var(--card-action-hover);
    color: var(--card-action-text);
}

body.public-site .report-card.report-card--modern .report-card-consult .uc-icon { transition: transform 250ms ease; }
body.public-site .report-card.report-card--modern .report-card-consult:hover .uc-icon { transform: translateX(3px); }
[dir="rtl"] body.public-site .report-card.report-card--modern .report-card-consult:hover .uc-icon { transform: translateX(-3px); }

body.public-site .report-card.report-card--modern .report-card-reference {
    color: var(--card-muted);
    font-size: 0.75rem;
    line-height: 1.3;
    overflow-wrap: anywhere;
}

body.public-site .report-card.report-card--modern .report-card-demo {
    border-radius: 999px;
    background: var(--card-accent-soft);
    color: var(--card-accent-ink);
}

body.public-site .report-card.report-card--modern a:focus-visible {
    outline: 2px solid var(--card-accent);
    outline-offset: 2px;
}

@media (max-width: 1199px) {
    body.public-site .report-cards-grid:has(> .report-card.report-card--modern) { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}

@media (max-width: 900px) {
    body.public-site .report-cards-grid:has(> .report-card.report-card--modern) { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 600px) {
    body.public-site .report-cards-grid:has(> .report-card.report-card--modern) { grid-template-columns: minmax(0, 1fr); }
}

@media (prefers-reduced-motion: reduce) {
    body.public-site .report-card.report-card--modern,
    body.public-site .report-card.report-card--modern .report-card-arrow,
    body.public-site .report-card.report-card--modern .report-card-consult,
    body.public-site .report-card.report-card--modern .report-card-consult .uc-icon { transition: none; }
    body.public-site .report-card.report-card--modern:hover,
    body.public-site .report-card.report-card--modern .report-card-consult:hover .uc-icon { transform: none; }
}
