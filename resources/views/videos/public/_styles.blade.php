<style>
@import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;600;700&family=Barlow:ital,wght@0,400;0,500;0,600;1,400&display=swap');

:root {
    --kenya-red:    #BB0000;
    --kenya-white:  var(--lt-fg-f5f5f0, #F5F5F0);
    --green-bright: #00A86B;
    --kenya-green:  #006600;
}
body { font-family: 'Barlow', sans-serif; background: var(--lt-bg-0a0a0a, #0a0a0a); color: var(--kenya-white); }
h1, h2, h3 { font-family: 'Oswald', sans-serif; }

.flag-stripe { height: 4px; background: linear-gradient(90deg, var(--kenya-green) 33%, var(--lt-bg-1a1a1a, #1a1a1a) 33% 66%, var(--kenya-red) 66%); }

.vid-hero {
    position: relative; text-align: center;
    padding: 22px var(--site-pad) 18px;
    border-bottom: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.06 * var(--lt-line, 1)));
    overflow: hidden;
}
.vid-hero::before {
    content: ''; position: absolute; inset: 0; pointer-events: none;
    background:
        radial-gradient(ellipse 70% 80% at 20% 50%, rgba(187,0,0,0.14) 0%, transparent 60%),
        radial-gradient(ellipse 70% 80% at 80% 50%, rgba(0,102,0,0.14) 0%, transparent 60%);
}
.vid-hero-eyebrow {
    position: relative; display: inline-flex; align-items: center; gap: 8px;
    border: 1px solid rgba(187,0,0,0.4); background: rgba(187,0,0,0.08);
    padding: 4px 12px; border-radius: 40px; margin-bottom: 10px;
    font-size: 10px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: var(--lt-fg-ff6666, #ff6666);
}
.vid-hero h1 { position: relative; font-size: clamp(26px, 3vw, 40px); line-height: 1.1; margin-bottom: 6px; }
.vid-hero p {
    position: relative; margin: 0 auto; font-size: 15px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1)));
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}

.vid-shell { max-width: var(--site-max); margin: 0 auto; padding: 14px var(--site-pad) 80px; }

.vid-filters {
    display: grid; gap: 10px; align-items: end;
    grid-template-columns: minmax(180px, 1.4fr) repeat(4, minmax(0, 1fr)) auto;
    padding: 12px 14px; margin-bottom: 18px;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.09 * var(--lt-line, 1))); border-radius: 18px; background: var(--lt-bg-121212, #121212);
}
.vid-filters label {
    display: block; margin: 0 0 4px;
    color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1))); font-size: 10px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase;
}
.vid-control {
    width: 100%; height: 40px; padding: 0 12px;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.1 * var(--lt-line, 1))); border-radius: 10px; outline: none;
    background: var(--lt-bg-1b1b1d, #1b1b1d); color: var(--kenya-white); font: inherit; font-size: 14px;
}
.vid-control:focus { border-color: var(--green-bright); }
.vid-control option { background: var(--lt-bg-1b1b1d, #1b1b1d); color: var(--kenya-white); }
.vid-filter-actions { display: flex; gap: 8px; }
.vid-button, .vid-reset {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    min-height: 40px; padding: 0 16px; border-radius: 10px; white-space: nowrap;
    font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; text-decoration: none; cursor: pointer;
}
.vid-button { border: 1px solid var(--green-bright); background: var(--green-bright); color: #07110d; font-family: 'Oswald', sans-serif; }
.vid-reset { border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.12 * var(--lt-line, 1))); background: transparent; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.65 * var(--lt-text-k, 1))); }

.vid-layout { display: grid; grid-template-columns: minmax(0, 1fr) 260px; gap: 28px; align-items: start; }

.vid-meta { margin-bottom: 14px; font-size: 13px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.45 * var(--lt-text-k, 1))); }
.vid-meta strong { color: var(--green-bright); }

/* TIMELINE: a line down the left with a dot per month. */
.vid-timeline { position: relative; padding-left: 26px; }
.vid-timeline::before {
    content: ''; position: absolute; left: 7px; top: 6px; bottom: 0; width: 2px;
    background: linear-gradient(180deg, var(--green-bright), rgba(187,0,0,0.5) 60%, transparent);
}
.vid-month { position: relative; margin-bottom: 30px; }
.vid-month-head { display: flex; align-items: baseline; gap: 10px; margin-bottom: 12px; }
.vid-month-head::before {
    content: ''; position: absolute; left: -25px; top: 6px; width: 14px; height: 14px; border-radius: 50%;
    background: var(--lt-bg-0a0a0a, #0a0a0a); border: 3px solid var(--green-bright);
}
.vid-month-head h2 { font-size: 20px; font-weight: 700; }
.vid-month-head a { color: inherit; text-decoration: none; }
.vid-month-head a:hover { color: var(--green-bright); }
.vid-month-head span { font-size: 12px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.4 * var(--lt-text-k, 1))); }

/* THREADS: related videos (same day, aspirant or party) hang off one
   horizontal line that branches from the month timeline. */
.vid-thread { position: relative; margin-bottom: 22px; }
.vid-thread-label { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 12px; margin-bottom: 6px; font-size: 12px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.55 * var(--lt-text-k, 1))); }
.vid-thread-label i { margin-right: 3px; }
.vid-thread-label .is-aspirant { color: var(--green-bright); font-weight: 600; }
.vid-thread-label .is-party { color: var(--lt-fg-ff6666, #ff6666); font-weight: 600; }
.vid-thread-count { opacity: .75; }
.vid-thread-rail { position: relative; }
.vid-thread-rail::before { /* stub from the month timeline to the rail */
    content: ''; position: absolute; left: -18px; top: 0; width: 18px; height: 2px; background: rgba(0,168,107,0.55);
}
.vid-thread-track { overflow-x: auto; display: flex; gap: 16px; padding: 22px 2px 8px 0; scroll-snap-type: x proximity; position: relative; }
.vid-thread-item { position: relative; flex: 0 0 260px; scroll-snap-align: start; }
.vid-thread-item::before { /* the rail segment above this card */
    content: ''; position: absolute; top: -22px; left: -16px; right: 0; height: 2px; background: rgba(0,168,107,0.55);
}
.vid-thread-item:first-child::before { left: 0; }
.vid-thread-item:last-child::before { right: 50%; }
.vid-thread-item::after { /* the drop from the rail to the card */
    content: ''; position: absolute; top: -22px; left: 50%; width: 2px; height: 22px; background: rgba(0,168,107,0.55);
}
.vid-thread-item > .vid-card { height: 100%; }

.vid-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 16px; }

.vid-card {
    display: flex; flex-direction: column; overflow: hidden;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.07 * var(--lt-line, 1))); border-radius: 16px; background: var(--lt-bg-141414, #141414);
    transition: transform .2s, border-color .2s;
}
.vid-card:hover { transform: translateY(-3px); border-color: rgba(0,168,107,0.35); }
.vid-thumb { position: relative; display: block; aspect-ratio: 16 / 9; overflow: hidden; background: var(--lt-bg-1b1b1d, #1b1b1d); }
.vid-thumb img { width: 100%; height: 100%; object-fit: cover; }
.vid-thumb-placeholder {
    position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
    background: linear-gradient(135deg, rgba(187,0,0,0.25), rgba(0,102,0,0.25));
    color: rgba(var(--lt-ink, 255,255,255),calc(var(--lt-text-lift, 0) + 0.25 * var(--lt-text-k, 1))); font-size: 34px;
}
.vid-play {
    position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%);
    width: 46px; height: 46px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
    background: rgba(187,0,0,0.9); color: #fff; font-size: 15px; box-shadow: 0 8px 24px rgba(0,0,0,calc(0.45 * var(--lt-shadow, 1)));
}
.vid-provider {
    position: absolute; left: 10px; bottom: 10px; padding: 3px 8px; border-radius: 6px;
    background: rgba(var(--lt-paper, 0,0,0),0.65); color: var(--lt-fg-ffffff, #fff); font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;
}
.vid-body { padding: 12px 14px 14px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
.vid-title { font-family: 'Oswald', sans-serif; font-size: 17px; line-height: 1.2; color: var(--kenya-white); text-decoration: none; }
.vid-title:hover { color: var(--green-bright); }
.vid-date { font-size: 12px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.45 * var(--lt-text-k, 1))); display: flex; gap: 10px; flex-wrap: wrap; }
.vid-tags { display: flex; flex-wrap: wrap; gap: 6px; margin-top: auto; }
.vid-tag {
    display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 999px;
    font-size: 11px; font-weight: 600; text-decoration: none;
    border: 1px solid rgba(0,168,107,0.35); color: var(--green-bright); background: rgba(0,168,107,0.08);
}
.vid-tag.party { border-color: rgba(187,0,0,0.35); color: var(--lt-fg-ff6666, #ff6666); background: rgba(187,0,0,0.08); }

.vid-archive {
    position: sticky; top: 90px;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1))); border-radius: 16px; background: var(--lt-bg-121212, #121212); padding: 16px;
}
.vid-archive h3 { font-size: 15px; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 10px; }
.vid-archive-year { margin-bottom: 10px; }
.vid-archive-year > a { display: block; font-weight: 700; color: var(--kenya-white); text-decoration: none; margin-bottom: 4px; }
.vid-archive-year ul { list-style: none; margin: 0; padding: 0 0 0 10px; border-left: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1))); }
.vid-archive-year li a {
    display: flex; justify-content: space-between; padding: 3px 0 3px 8px;
    font-size: 13px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.6 * var(--lt-text-k, 1))); text-decoration: none;
}
.vid-archive a:hover, .vid-archive a.is-active { color: var(--green-bright); }

.vid-empty {
    padding: 60px 20px; text-align: center; border: 1px dashed rgba(var(--lt-ink, 255,255,255),calc(0.12 * var(--lt-line, 1))); border-radius: 16px;
    color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1)));
}
.vid-pagination { margin-top: 24px; }

@media (max-width: 1100px) {
    .vid-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .vid-filters .vid-field-search, .vid-filter-actions { grid-column: 1 / -1; }
    .vid-layout { grid-template-columns: 1fr; }
    .vid-archive { position: static; order: -1; }
}
@media (max-width: 600px) {
    .vid-hero p { white-space: normal; font-size: 14px; }
    .vid-filters label { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
    .vid-button, .vid-reset { flex: 1; }
    .vid-timeline { padding-left: 20px; }
    .vid-month-head::before { left: -19px; }
    .vid-thread-rail::before { left: -12px; width: 12px; }
    .vid-thread-item { flex-basis: 230px; }
}
</style>
