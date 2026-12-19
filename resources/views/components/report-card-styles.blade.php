/* Report cards */
body.public-site .report-cards-grid:has(> .report-card.report-card--modern) {
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 1.1rem;
}

body.public-site .report-card.report-card--modern {
    min-width: 0;
    position: relative;
    isolation: isolate;
    padding: 0.8rem;
    overflow: hidden;
    background: linear-gradient(145deg, #FFFFFF 40%, #F2F8F5 100%);
    color: #142B28;
    border: 2px solid #009E4D;
    border-radius: 24px;
    box-shadow: 0 5px 24px rgba(0, 126, 70, 0.19);
    transition: transform 250ms ease, box-shadow 250ms ease, border-color 250ms ease;
}

body.public-site .report-card.report-card--modern:hover {
    transform: translateY(-4px);
    border-color: #087A4B;
    box-shadow: 0 12px 28px rgba(0, 126, 70, 0.23);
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

body.public-site .report-card.report-card--modern .report-card-heading,
body.public-site .report-card.report-card--modern .report-card-media,
body.public-site .report-card.report-card--modern .report-card-body {
    position: relative;
}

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
    font-weight: 600;
    line-height: 1.3;
    background: #EAF2F7;
    color: #1F5672;
}

body.public-site .report-card.report-card--modern .report-card-status.badge-resolved { background: #B8EF85; color: #087A36; }
body.public-site .report-card.report-card--modern .report-card-status.badge-validated { background: #FFF2CC; color: #946200; }
body.public-site .report-card.report-card--modern .report-card-status.badge-in-progress,
body.public-site .report-card.report-card--modern .report-card-status.badge-rejected { background: #FCE4E4; color: #C62828; }

body.public-site .report-card.report-card--modern .report-card-date {
    gap: 0.35rem;
    min-width: 0;
    color: #52645F;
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
    border: 1px solid #E2EBE6;
    border-radius: 50%;
    color: #087A4B;
    background: #FFFFFF;
    box-shadow: 0 3px 12px rgba(20, 58, 43, 0.12);
    text-decoration: none;
    transition: background-color 250ms ease, color 250ms ease;
}

body.public-site .report-card.report-card--modern .report-card-arrow:hover {
    background: #E5F5EC;
    color: #064E3B;
}

body.public-site .report-card.report-card--modern .report-card-media { position: relative; }

body.public-site .report-card.report-card--modern .report-card-thumb {
    width: 100%;
    height: auto;
    aspect-ratio: 5 / 2;
    overflow: hidden;
    border-radius: 14px;
    background: #E5F5EC;
}

body.public-site .report-card.report-card--modern .report-card-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transform: none;
}

body.public-site .report-card.report-card--modern:hover .report-card-thumb img { transform: none; }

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
        repeating-linear-gradient(135deg, transparent 0 29px, rgba(8, 122, 75, 0.06) 30px 32px, transparent 33px 62px),
        linear-gradient(145deg, #F1F8F3, #DDEEE3);
    color: #426B56;
    font-size: 0.85rem;
    text-align: center;
}

body.public-site .report-card.report-card--modern .report-card-no-image > .uc-icon {
    box-sizing: content-box;
    padding: 0.3rem;
    border: 1px solid #BDDCCB;
    border-radius: 10px;
    background: #F5FAF6;
}

body.public-site .report-card.report-card--modern .report-card-category-icon {
    position: absolute;
    inset-inline-start: 0.8rem;
    inset-block-end: -18px;
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border: 3px solid #FFFFFF;
    border-radius: 50%;
    background: #087A4B;
    color: #FFFFFF;
    box-shadow: 0 3px 8px rgba(20, 58, 43, 0.2);
}

body.public-site .report-card.report-card--modern .report-card-body {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 0.6rem;
    padding: 1.55rem 0 0;
}

body.public-site .report-card.report-card--modern .report-card-demo { align-self: flex-start; border-radius: 999px; }

body.public-site .report-card.report-card--modern .report-card-title {
    margin: 0;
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
    color: #142B28;
    text-decoration: none;
}

body.public-site .report-card.report-card--modern .report-card-title a:hover { color: #087A4B; }

body.public-site .report-card.report-card--modern .report-card-location {
    display: flex;
    align-items: flex-start;
    gap: 0.4rem;
    color: #52645F;
    font-size: 0.9rem;
    line-height: 1.45;
    overflow-wrap: anywhere;
}

body.public-site .report-card.report-card--modern .report-card-location .uc-icon {
    flex: 0 0 auto;
    margin-top: 0.1rem;
    color: #087A4B;
}

body.public-site .report-card.report-card--modern .report-card-location strong { color: #142B28; font-weight: 600; }

body.public-site .report-card.report-card--modern .report-card-excerpt {
    display: -webkit-box;
    overflow: hidden;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 3;
    margin: 0 0 0.2rem;
    color: #52645F;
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
    border-top: 1px solid #D3E5DC;
}

body.public-site .report-card.report-card--modern .report-card-details {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.4rem 0.7rem;
    min-width: 0;
    color: #52645F;
    font-size: 0.8rem;
}

body.public-site .report-card.report-card--modern .report-card-author,
body.public-site .report-card.report-card--modern .report-card-updated { gap: 0.3rem; }

body.public-site .report-card.report-card--modern .report-card-author { min-width: 0; }
body.public-site .report-card.report-card--modern .report-card-author bdi { overflow-wrap: anywhere; }
body.public-site .report-card.report-card--modern .report-card-details .uc-icon { flex: 0 0 auto; }

body.public-site .report-card.report-card--modern .report-card-consult {
    justify-content: center;
    gap: 0.45rem;
    min-height: 38px;
    padding: 0.5rem 0.95rem;
    border-radius: 999px;
    background: #10783E;
    color: #FFFFFF;
    font-size: 0.9rem;
    font-weight: 600;
    text-decoration: none;
    transition: background-color 250ms ease;
}

body.public-site .report-card.report-card--modern .report-card-consult:hover { background: #064E3B; color: #FFFFFF; }
body.public-site .report-card.report-card--modern .report-card-consult .uc-icon { transition: transform 250ms ease; }
body.public-site .report-card.report-card--modern .report-card-consult:hover .uc-icon { transform: translateX(3px); }
[dir="rtl"] body.public-site .report-card.report-card--modern .report-card-consult:hover .uc-icon { transform: translateX(-3px); }

body.public-site .report-card.report-card--modern .report-card-reference {
    color: #71817D;
    font-size: 0.75rem;
    line-height: 1.3;
    overflow-wrap: anywhere;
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
