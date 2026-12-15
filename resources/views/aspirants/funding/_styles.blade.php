<style>
@import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;600;700&family=Barlow:ital,wght@0,400;0,500;0,600;1,400&display=swap');
:root { --kenya-red:#BB0000; --kenya-white:var(--lt-fg-f5f5f0, #F5F5F0); --green-bright:#00A86B; --kenya-green:#006600; }
body { font-family: 'Barlow', sans-serif; background: var(--lt-bg-0a0a0a, #0a0a0a); color: var(--kenya-white); }
h1, h2, h3 { font-family: 'Oswald', sans-serif; }
.flag-stripe { height: 4px; background: linear-gradient(90deg, var(--kenya-green) 33%, var(--lt-bg-1a1a1a, #1a1a1a) 33% 66%, var(--kenya-red) 66%); }

.fs-hero { position: relative; padding: 26px var(--site-pad) 22px; border-bottom: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.06 * var(--lt-line, 1))); overflow: hidden; }
.fs-hero::before { content: ''; position: absolute; inset: 0; pointer-events: none;
    background: radial-gradient(ellipse 60% 90% at 15% 50%, rgba(0,102,0,0.16) 0%, transparent 60%), radial-gradient(ellipse 60% 90% at 85% 50%, rgba(187,0,0,0.12) 0%, transparent 60%); }
.fs-hero-inner { position: relative; max-width: var(--site-max); margin: 0 auto; display: flex; align-items: center; gap: 18px; }
.fs-avatar { width: 76px; height: 76px; flex: 0 0 auto; border-radius: 50%; overflow: hidden; border: 2px solid rgba(0,168,107,0.6); background: var(--lt-bg-151515, #151515); display: grid; place-items: center; font: 700 28px 'Oswald', sans-serif; color: #00A86B; }
.fs-avatar img { width: 100%; height: 100%; object-fit: cover; }
.fs-eyebrow { display: inline-flex; align-items: center; gap: 7px; font-size: 10px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: var(--lt-fg-34d399, #34d399); }
.fs-hero h1 { font-size: clamp(26px, 3vw, 40px); line-height: 1.1; margin: 4px 0; }
.fs-hero p { color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.6 * var(--lt-text-k, 1))); font-size: 15px; margin: 0; }
.fs-hero a { color: inherit; }

.fs-top { max-width: var(--site-max); margin: 0 auto; padding: 22px var(--site-pad) 0; display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); gap: 22px; align-items: stretch; }
.fs-top .fs-card + .fs-card { margin-top: 0; }
.fs-top:has(> .fs-card:only-child) { grid-template-columns: 1fr; }
.fs-top + .fs-shell { padding-top: 22px; }
.fs-shell { max-width: var(--site-max); margin: 0 auto; padding: 22px var(--site-pad) 80px; display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); gap: 22px; align-items: start; }
.fs-shell.single { grid-template-columns: minmax(0, 760px); justify-content: center; }
.fs-card { border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1))); border-radius: 18px; background: var(--lt-bg-111111, #111111); padding: 22px; }
.fs-card + .fs-card { margin-top: 18px; }
.fs-card h2 { font-size: 20px; margin: 0 0 10px; }
.fs-muted { color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.6 * var(--lt-text-k, 1))); font-size: 14px; line-height: 1.6; }
.fs-small { font-size: 12px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1))); }

.fs-alert { border-radius: 12px; padding: 12px 14px; font-size: 14px; margin-bottom: 14px; }
.fs-alert.ok { background: rgba(16,185,129,0.12); color: var(--lt-fg-a7f3d0, #a7f3d0); }
.fs-alert.err { background: rgba(239,68,68,0.12); color: var(--lt-fg-fecaca, #fecaca); }
.fs-alert.warn { background: rgba(245,158,11,0.12); color: var(--lt-fg-fde68a, #fde68a); }

.fs-label { display: block; font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.55 * var(--lt-text-k, 1))); margin: 16px 0 8px; }
.fs-presets { display: grid; grid-template-columns: repeat(auto-fill, minmax(92px, 1fr)); gap: 8px; }
.fs-chip { position: relative; }
.fs-chip input { position: absolute; opacity: 0; pointer-events: none; }
.fs-chip span { display: block; text-align: center; border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.12 * var(--lt-line, 1))); border-radius: 11px; padding: 10px 8px; font-weight: 700; cursor: pointer; background: rgba(var(--lt-ink, 255,255,255),calc(0.03 * var(--lt-tint, 1))); transition: border-color .15s, background .15s; }
.fs-chip input:checked + span { border-color: #00A86B; background: rgba(0,168,107,0.14); color: var(--lt-fg-6ee7b7, #6ee7b7); }
.fs-chip input:focus-visible + span { outline: 2px solid #00A86B; outline-offset: 2px; }
.fs-input { width: 100%; border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.12 * var(--lt-line, 1))); border-radius: 11px; background: var(--lt-bg-0a0a0a, #0a0a0a); padding: 11px 13px; color: var(--lt-fg-f5f5f0, #F5F5F0); font: inherit; }
.fs-input:focus { outline: none; border-color: #00A86B; }
.fs-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.fs-channels { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
.fs-check { display: flex; gap: 9px; align-items: flex-start; margin-top: 14px; font-size: 14px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.75 * var(--lt-text-k, 1))); }
.fs-breakdown { margin-top: 16px; border-radius: 12px; background: rgba(var(--lt-ink, 255,255,255),calc(0.03 * var(--lt-tint, 1))); border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.06 * var(--lt-line, 1))); padding: 12px 14px; font-size: 13px; }
.fs-breakdown div { display: flex; justify-content: space-between; gap: 10px; padding: 3px 0; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.6 * var(--lt-text-k, 1))); }
.fs-breakdown div.total { color: var(--lt-fg-6ee7b7, #6ee7b7); font-weight: 700; border-top: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1))); margin-top: 4px; padding-top: 7px; }
.fs-submit { margin-top: 18px; width: 100%; border: 0; border-radius: 12px; background: #00A86B; color: #fff; padding: 14px; font: 700 15px 'Oswald', sans-serif; letter-spacing: 1px; text-transform: uppercase; cursor: pointer; }
.fs-submit:hover { background: #009560; }
.fs-account { margin-top: 16px; border-radius: 12px; border: 1px dashed rgba(var(--lt-ink, 255,255,255),calc(0.14 * var(--lt-line, 1))); padding: 12px 14px; font-size: 13px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.7 * var(--lt-text-k, 1))); }
.fs-account button, .fs-account a { color: var(--lt-fg-34d399, #34d399); background: none; border: 0; padding: 0; font: inherit; font-weight: 700; cursor: pointer; text-decoration: underline; }

.fs-progress { height: 10px; border-radius: 999px; background: rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-tint, 1))); overflow: hidden; margin: 10px 0 6px; }
.fs-limit { border-color: rgba(212,175,55,.35); }
.fs-limit h2 i { color: var(--gold, #D4AF37); margin-right: 6px; }
.fs-limit .fs-progress span { background: linear-gradient(90deg, #a88a20, #D4AF37); }
.fs-progress span { display: block; height: 100%; background: linear-gradient(90deg, #006600, #00A86B); }
.fs-figures { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-top: 12px; }
.fs-figure { border-radius: 12px; background: rgba(var(--lt-ink, 255,255,255),calc(0.03 * var(--lt-tint, 1))); padding: 12px; }
.fs-figure strong { display: block; font: 700 18px 'Oswald', sans-serif; }
.fs-figure span { font-size: 11px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1))); text-transform: uppercase; letter-spacing: 1px; }
.fs-list { display: grid; gap: 10px; margin: 0; padding: 0; list-style: none; }
.fs-list li { display: flex; justify-content: space-between; gap: 12px; font-size: 14px; padding: 8px 0; border-bottom: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.05 * var(--lt-line, 1))); }
.fs-list li:last-child { border-bottom: 0; }
.fs-list em { display: block; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1))); font-size: 13px; }
.fs-usage { border-left: 3px solid #00A86B; padding: 10px 14px; background: rgba(var(--lt-ink, 255,255,255),calc(0.03 * var(--lt-tint, 1))); border-radius: 0 12px 12px 0; margin-top: 10px; }
.fs-usage strong { display: block; font-size: 15px; }
.fs-usage p { margin: 6px 0 0; font-size: 14px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.75 * var(--lt-text-k, 1))); white-space: pre-line; }
.fs-receipts { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
.fs-receipts a, .fs-receipts span { border-radius: 9px; background: rgba(var(--lt-ink, 255,255,255),calc(0.06 * var(--lt-tint, 1))); padding: 5px 9px; font-size: 12px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.8 * var(--lt-text-k, 1))); text-decoration: none; }

.fs-status { display: flex; align-items: center; gap: 14px; }
.fs-status-icon { width: 54px; height: 54px; border-radius: 50%; display: grid; place-items: center; font-size: 22px; flex: 0 0 auto; }
.fs-status-icon.pending { background: rgba(245,158,11,0.14); color: var(--lt-fg-fcd34d, #fcd34d); }
.fs-status-icon.paid { background: rgba(16,185,129,0.14); color: var(--lt-fg-6ee7b7, #6ee7b7); }
.fs-status-icon.failed { background: rgba(239,68,68,0.14); color: var(--lt-fg-fca5a5, #fca5a5); }
.fs-table { width: 100%; border-collapse: collapse; font-size: 14px; }
.fs-table th { text-align: left; font-size: 11px; letter-spacing: 1px; text-transform: uppercase; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1))); padding: 8px 6px; border-bottom: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1))); }
.fs-table td { padding: 12px 6px; border-bottom: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.05 * var(--lt-line, 1))); vertical-align: top; }
.fs-table .num { text-align: right; white-space: nowrap; }
.fs-pill { display: inline-block; border-radius: 999px; padding: 3px 9px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
.fs-pill.paid { background: rgba(16,185,129,0.14); color: var(--lt-fg-6ee7b7, #6ee7b7); }
.fs-pill.pending { background: rgba(245,158,11,0.14); color: var(--lt-fg-fcd34d, #fcd34d); }
.fs-pill.failed { background: rgba(239,68,68,0.14); color: var(--lt-fg-fca5a5, #fca5a5); }
.fs-copy { display: flex; gap: 8px; margin-top: 10px; }
.fs-copy input { flex: 1; min-width: 0; }
.fs-copy button { border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.14 * var(--lt-line, 1))); border-radius: 11px; background: rgba(var(--lt-ink, 255,255,255),calc(0.05 * var(--lt-tint, 1))); color: var(--lt-fg-f5f5f0, #F5F5F0); padding: 0 14px; cursor: pointer; font-weight: 700; }

@media (max-width: 960px) {
    .fs-shell, .fs-top { grid-template-columns: 1fr; }
    .fs-row, .fs-channels { grid-template-columns: 1fr; }
    .fs-figures { grid-template-columns: 1fr 1fr; }
    .fs-hero-inner { align-items: flex-start; }
    .fs-avatar { width: 58px; height: 58px; font-size: 22px; }
}

/* CONTRIBUTION HISTORY: a month timeline down the left; each day's
   contributions hang off one horizontal line, like the video library. */
.fs-shell:has(+ .fs-history) { padding-bottom: 30px; }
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
@media (max-width: 600px) {
    .fs-history-timeline { padding-left: 20px; }
    .fs-history-month h3::before { left: -19px; }
    .fs-thread-rail::before { left: -12px; width: 12px; }
    .fs-thread-item { flex-basis: 200px; }
}

/* ADOPT + NOT TAKING SUPPORT */
.fs-adopt h2 i { color: var(--green-bright); margin-right: 6px; }
.fs-adopt-button, .fs-closed-link {
    display: inline-flex; align-items: center; gap: 8px; margin-top: 14px; padding: 11px 18px; border-radius: 10px;
    font-weight: 700; font-size: 14px; text-decoration: none;
}
.fs-adopt-button { background: rgba(0,168,107,0.12); border: 1px solid rgba(0,168,107,0.45); color: var(--green-bright); }
.fs-adopt-button:hover { background: rgba(0,168,107,0.2); }
.fs-closed { max-width: 760px; margin: 0 auto; padding: 32px var(--site-pad) 80px; }
.fs-closed-card { text-align: center; padding: 36px 28px; }
.fs-closed-icon {
    display: inline-flex; width: 56px; height: 56px; border-radius: 50%; align-items: center; justify-content: center; margin-bottom: 14px;
    background: rgba(184,150,46,0.15); color: #b8962e; font-size: 22px;
}
.fs-closed-card h2 { font-size: 24px; margin-bottom: 8px; }
.fs-closed-link { color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.7 * var(--lt-text-k, 1))); border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.14 * var(--lt-line, 1))); }
</style>
