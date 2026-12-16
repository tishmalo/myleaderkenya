{{-- One moderate size for the title band at the top of public listing and
     content pages, so the page content starts near the top of the screen.
     "body" raises specificity above each page's own hero rules. --}}
<style>
body :is(.vid-hero, .events-hero, .news-hero, .party-hero, .ct-hero, .fp-hero, .cg-hero) {
    padding: clamp(14px, 2.4vh, 26px) var(--site-pad, 20px) clamp(12px, 2vh, 22px);
}
body .county-directory-hero { padding-top: clamp(14px, 2.4vh, 26px); }
body :is(.vid-hero-eyebrow, .news-hero-eyebrow, .party-eyebrow, .ct-eyebrow, .fp-kicker, .cg-kicker, .county-directory-kicker) {
    margin-bottom: 8px;
    padding-top: 3px; padding-bottom: 3px;
    font-size: 10px; letter-spacing: 2px;
}
body :is(.vid-hero, .events-hero, .news-hero, .party-hero, .ct-hero) h1,
body :is(.fp-title, .cg-title, .county-directory-title) {
    font-size: clamp(24px, 2.6vw, 36px);
    line-height: 1.1;
    letter-spacing: 0;
    margin-bottom: 6px;
}
body :is(.vid-hero, .events-hero, .news-hero, .party-hero, .ct-hero) p,
body :is(.fp-excerpt, .cg-excerpt, .county-directory-sub) {
    font-size: 15px;
    line-height: 1.5;
    margin-top: 0;
}
@media (max-width: 640px) {
    body :is(.vid-hero, .events-hero, .news-hero, .party-hero, .ct-hero) p,
    body :is(.fp-excerpt, .cg-excerpt, .county-directory-sub) { font-size: 14px; }
}
</style>
