{{-- Month/day thread timeline used for contributions and spending, on the
     support page and the aspirant profile. Included once per page. --}}
@once
<style>
/* CONTRIBUTION HISTORY: a month timeline down the left; each day's
   contributions hang off one horizontal line, like the video library. */
.fs-history { max-width: var(--site-max); margin: 0 auto; padding: 0 var(--site-pad) 80px; }
.fs-history-head { display: flex; align-items: baseline; flex-wrap: wrap; gap: 6px 14px; margin-bottom: 14px; }
.fs-history-head h2 { font-family: 'Oswald', sans-serif; font-size: 24px; font-weight: 600; }
.fs-history-head span { font-size: 13px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1))); }
.fs-history-timeline { position: relative; padding-left: 26px; }
.fs-history-timeline::before {
    content: ''; position: absolute; left: 7px; top: 6px; bottom: 0; width: 2px;
    background: linear-gradient(180deg, var(--green-bright, #00a86b), rgba(187,0,0,0.5) 60%, transparent);
}
.fs-history-month { position: relative; margin-bottom: 24px; }
.fs-history-month h3 { position: relative; font-size: 18px; font-weight: 700; margin-bottom: 10px; }
.fs-history-month h3::before {
    content: ''; position: absolute; left: -25px; top: 4px; width: 14px; height: 14px; border-radius: 50%;
    background: var(--lt-bg-0a0a0a, #0a0a0a); border: 3px solid var(--green-bright, #00a86b);
}
.fs-thread { margin-bottom: 18px; }
.fs-thread-label { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 12px; margin-bottom: 6px; font-size: 12px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.55 * var(--lt-text-k, 1))); }
.fs-thread-label i { margin-right: 3px; }
.fs-thread-label strong { color: var(--green-bright, #00a86b); }
.fs-usage-thread .fs-thread-label strong { color: #e0a44a; }
.fs-thread-card .fs-receipts { display: flex; flex-wrap: wrap; gap: 6px; margin: 0 0 6px; }
.fs-thread-card .fs-receipts a { border-radius: 9px; background: rgba(var(--lt-ink, 255,255,255),calc(0.06 * var(--lt-tint, 1))); padding: 4px 8px; font-size: 12px; text-decoration: none;
    color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.8 * var(--lt-text-k, 1))); }
.fs-thread-card .fs-small { font-size: 12px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1))); }
.fs-thread-note { font-size: 13px; margin: 0 0 6px; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
    color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.7 * var(--lt-text-k, 1))); }
.fs-thread-more { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: var(--green-bright, #00a86b); text-decoration: none; }
.fs-thread-more:hover { text-decoration: underline; }
.fs-thread-empty { font-size: 14px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.55 * var(--lt-text-k, 1))); }
.fs-thread-track { position: relative; display: flex; gap: 14px; overflow-x: auto; padding: 22px 2px 8px 0; scroll-snap-type: x proximity; }
.fs-thread-rail { position: relative; }
.fs-thread-rail::before { /* stub from the month timeline to the rail */
    content: ''; position: absolute; left: -18px; top: 0; width: 18px; height: 2px; background: rgba(0,168,107,0.55);
}
.fs-thread-item { position: relative; flex: 0 0 220px; scroll-snap-align: start; }
.fs-thread-item::before { content: ''; position: absolute; top: -22px; left: -14px; right: 0; height: 2px; background: rgba(0,168,107,0.55); }
.fs-thread-item:first-child::before { left: 0; }
.fs-thread-item:last-child::before { right: 50%; }
.fs-thread-item::after { content: ''; position: absolute; top: -22px; left: 50%; width: 2px; height: 22px; background: rgba(0,168,107,0.55); }
.fs-thread-card {
    height: 100%; padding: 14px 16px; border-radius: 14px;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1))); background: var(--lt-bg-141414, #141414);
}
.fs-thread-who { font-weight: 600; font-size: 14px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.fs-thread-who i { color: var(--green-bright, #00a86b); margin-right: 4px; }
.fs-thread-amount { font-family: 'Oswald', sans-serif; font-size: 20px; margin: 4px 0; }
.fs-thread-card p { font-size: 13px; font-style: italic; margin: 0 0 6px; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
    color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.65 * var(--lt-text-k, 1))); }
.fs-usage-thread .fs-thread-item::before, .fs-usage-thread .fs-thread-item::after, .fs-usage-thread .fs-thread-rail::before { background: rgba(224,164,74,0.6); }
.fs-usage-thread .fs-thread-who i { color: #e0a44a; }
/* Inside a card the timeline sits in a narrower column and scrolls on its own,
   so a long history never pushes the rest of the page down. */
.fs-in-card { min-width: 0; }
.fs-in-card .fs-thread-scroll { max-height: 460px; overflow-y: auto; overscroll-behavior: contain; padding-right: 6px; scrollbar-width: thin; }
.fs-in-card .fs-thread-scroll:focus-visible { outline: 2px solid var(--green-bright, #00a86b); outline-offset: 4px; border-radius: 8px; }
.fs-in-card .fs-history-head h2 { font-size: 20px; margin: 0; }
.fs-in-card .fs-usage-totals { margin-bottom: 16px; }
.fs-in-card .fs-history-month:last-child, .fs-in-card .fs-thread:last-child { margin-bottom: 0; }
.fs-in-card .fs-thread-item { flex-basis: 190px; }
.fs-in-card .fs-history-month h3 { font-size: 15px; }
.fs-in-card .fs-thread-amount { font-size: 18px; }
@media (max-width: 600px) {
    .fs-history-timeline { padding-left: 20px; }
    .fs-history-month h3::before { left: -19px; }
    .fs-thread-rail::before { left: -12px; width: 12px; }
    .fs-thread-item { flex-basis: 200px; }
}
</style>
@endonce
