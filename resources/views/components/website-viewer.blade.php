{{--
    Floating website viewer, shared by the web design showcase and aspirant profiles.
    A website opens in a window over the dimmed page; Minimise (or a click outside)
    keeps it open in a dock, and New tab opens the real site. Any element with
    data-sc-open="<id>" opens that site.
    $sites: list of ['id', 'title', 'url', 'host', 'image']
--}}
@php $viewerSites = collect($sites)->values(); @endphp
<style>
.sc-viewer { position:fixed; inset:0; z-index:10040; display:flex; padding:clamp(14px,4.5vh,56px) clamp(14px,5vw,90px); background:rgba(0,0,0,.55); backdrop-filter:blur(3px); color:#fff; animation:sc-fade .2s ease; }
.sc-window { display:flex; flex:1; min-width:0; flex-direction:column; overflow:hidden; border:1px solid rgba(255,255,255,.14); border-radius:18px; background:#0b0b0c; box-shadow:0 40px 120px rgba(0,0,0,.6); animation:sc-pop .22s ease; }
@keyframes sc-fade { from { opacity:0; } }
@keyframes sc-pop { from { opacity:0; transform:translateY(14px) scale(.985); } }
.sc-viewer[hidden] { display:none; }
.sc-bar { display:flex; align-items:center; gap:10px; min-height:58px; padding:8px 12px; border-bottom:1px solid rgba(255,255,255,.1); background:#141416; }
.sc-bar-dots { display:flex; gap:6px; padding:0 6px; }
.sc-bar-dots i { width:11px; height:11px; border-radius:50%; background:#ff5f57; }
.sc-bar-dots i:nth-child(2) { background:#febc2e; }
.sc-bar-dots i:nth-child(3) { background:#28c840; }
.sc-address { display:flex; flex:1; min-width:0; align-items:center; gap:10px; border-radius:10px; background:#202024; padding:9px 14px; font-size:14px; }
.sc-address i { color:#34d399; }
.sc-address strong { overflow:hidden; white-space:nowrap; text-overflow:ellipsis; font-weight:700; }
.sc-address span { overflow:hidden; color:#a1a1aa; white-space:nowrap; text-overflow:ellipsis; }
.sc-bar-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:40px; min-width:40px; border:1px solid rgba(255,255,255,.14); border-radius:10px; background:#1c1c20; padding:0 12px; color:#fff; font-size:13px; font-weight:700; text-decoration:none; cursor:pointer; white-space:nowrap; }
.sc-bar-btn:hover { background:#2a2a30; }
.sc-bar-btn.is-on { border-color:#d4af37; color:#d4af37; }
.sc-stage { position:relative; flex:1; min-height:0; background:#fff; }
.sc-stage iframe { position:absolute; inset:0; width:100%; height:100%; border:0; background:#fff; }
.sc-stage iframe[hidden] { display:none; }
.sc-loading { position:absolute; inset:0; display:grid; place-items:center; gap:10px; align-content:center; background:#0b0b0c; color:#a1a1aa; font-size:14px; text-align:center; padding:20px; }
.sc-loading[hidden] { display:none; }
.sc-loading i { color:#d4af37; font-size:26px; }
.sc-tray { display:flex; gap:12px; overflow-x:auto; padding:12px; border-top:1px solid rgba(255,255,255,.1); background:#141416; }
.sc-tray[hidden] { display:none; }
.sc-tray-item { flex:0 0 180px; overflow:hidden; border:1px solid rgba(255,255,255,.12); border-radius:12px; background:#1c1c20; padding:0; color:#fff; text-align:left; cursor:pointer; }
.sc-tray-item.is-current { border-color:#d4af37; }
.sc-tray-item div { aspect-ratio:16/9; background:linear-gradient(135deg,#3b0a0a,#0d2e18) center/cover no-repeat; background-position:top; }
.sc-tray-item span { display:block; overflow:hidden; padding:8px 10px; font-size:12px; font-weight:700; white-space:nowrap; text-overflow:ellipsis; }
.sc-dock { position:fixed; left:50%; bottom:18px; z-index:10035; display:flex; align-items:center; gap:8px; max-width:calc(100vw - 120px); transform:translateX(-50%); border:1px solid rgba(255,255,255,.14); border-radius:16px; background:rgba(17,17,19,.94); padding:8px; box-shadow:0 18px 50px rgba(0,0,0,.5); backdrop-filter:blur(10px); }
.sc-dock[hidden] { display:none; }
.sc-dock-label { padding:0 6px 0 8px; color:#a1a1aa; font-size:11px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; white-space:nowrap; }
.sc-dock-list { display:flex; gap:6px; overflow-x:auto; scrollbar-width:none; }
.sc-chip { display:flex; flex:0 0 auto; align-items:center; overflow:hidden; border:1px solid rgba(255,255,255,.14); border-radius:11px; background:#202024; }
.sc-chip button { border:0; background:none; color:#fff; cursor:pointer; }
.sc-chip-open { display:flex; align-items:center; gap:8px; max-width:220px; padding:8px 10px; font-size:13px; font-weight:700; }
.sc-chip-open img, .sc-chip-open i { width:30px; height:20px; flex:0 0 auto; border-radius:4px; object-fit:cover; object-position:top; background:#3b0a0a; font-size:11px; line-height:20px; text-align:center; }
.sc-chip-open span { overflow:hidden; white-space:nowrap; text-overflow:ellipsis; }
.sc-chip-close { padding:8px 10px; color:#a1a1aa !important; }
.sc-chip-close:hover { color:#fff !important; }
body.sc-viewing { overflow:hidden; }
@media (max-width:768px) {
    .sc-viewer { padding:10px; }
    .sc-window { border-radius:14px; }
    .sc-bar { flex-wrap:wrap; }
    .sc-bar-dots { display:none; }
    .sc-address { order:-1; flex-basis:100%; }
    .sc-bar-btn .sc-label { display:none; }
    .sc-dock { left:12px; right:12px; bottom:12px; max-width:none; transform:none; }
    .sc-dock-label { display:none; }
}
</style>

<div class="sc-viewer" data-sc-viewer role="dialog" aria-modal="true" aria-label="Website preview" hidden>
    <div class="sc-window">
    <div class="sc-bar">
        <div class="sc-bar-dots" aria-hidden="true"><i></i><i></i><i></i></div>
        <div class="sc-address"><i class="fas fa-lock"></i><strong data-sc-title></strong><span data-sc-host></span></div>
        @if($viewerSites->count() > 1)<button type="button" class="sc-bar-btn" data-sc-tray-toggle aria-pressed="false" title="Other websites"><i class="fas fa-table-cells-large"></i><span class="sc-label">Websites</span></button>@endif
        <a class="sc-bar-btn" data-sc-external href="#" target="_blank" rel="noopener" title="Open in a new tab"><i class="fas fa-arrow-up-right-from-square"></i><span class="sc-label">New tab</span></a>
        <button type="button" class="sc-bar-btn" data-sc-minimise title="Minimise"><i class="fas fa-window-minimize"></i><span class="sc-label">Minimise</span></button>
        <button type="button" class="sc-bar-btn" data-sc-close title="Close this website"><i class="fas fa-xmark"></i></button>
    </div>
    <div class="sc-stage" data-sc-stage>
        <div class="sc-loading" data-sc-loading><i class="fas fa-circle-notch fa-spin"></i><div>Loading the website…</div><small>If it stays blank, the site does not allow previews here. Use <strong>New tab</strong>.</small></div>
    </div>
    <div class="sc-tray" data-sc-tray hidden aria-label="Other websites">
        @foreach($viewerSites as $site)
            <button type="button" class="sc-tray-item" data-sc-tray-item="{{ $site['id'] }}">
                <div @if($site['image']) style="background-image:url('{{ $site['image'] }}')" @endif></div>
                <span>{{ $site['title'] }}</span>
            </button>
 @endforeach
    </div>
    </div>
</div>
<div class="sc-dock" data-sc-dock hidden aria-label="Open websites">
    <span class="sc-dock-label">Open websites</span>
    <div class="sc-dock-list" data-sc-dock-list></div>
</div>
<script type="application/json" id="sc-sites">@json($viewerSites)</script>
<script>
(function () {
    // Viewer: every opened website keeps its own frame, so minimising and coming back keeps its place.
    const viewer = document.querySelector('[data-sc-viewer]');
    if (!viewer) return;
    const sites = new Map(JSON.parse(document.getElementById('sc-sites').textContent).map((site) => [String(site.id), site]));
    const stage = viewer.querySelector('[data-sc-stage]');
    const loading = viewer.querySelector('[data-sc-loading]');
    const tray = viewer.querySelector('[data-sc-tray]');
    const trayToggle = viewer.querySelector('[data-sc-tray-toggle]');
    const dock = document.querySelector('[data-sc-dock]');
    const dockList = document.querySelector('[data-sc-dock-list]');
    const frames = new Map();
    const loaded = new Set();
    let active = null, opener = null;

    const escapeHtml = (text) => String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const renderDock = () => {
        dockList.innerHTML = '';
        frames.forEach((frame, id) => {
            const site = sites.get(id);
            const chip = document.createElement('div');
            chip.className = 'sc-chip';
            chip.innerHTML = `<button type="button" class="sc-chip-open" title="Show ${escapeHtml(site.title)}">${site.image ? `<img src="${escapeHtml(site.image)}" alt="">` : '<i class="fas fa-globe"></i>'}<span>${escapeHtml(site.title)}</span></button><button type="button" class="sc-chip-close" aria-label="Close ${escapeHtml(site.title)}"><i class="fas fa-xmark"></i></button>`;
            chip.querySelector('.sc-chip-open').addEventListener('click', () => open(id));
            chip.querySelector('.sc-chip-close').addEventListener('click', () => closeSite(id));
            dockList.appendChild(chip);
        });
        dock.hidden = frames.size === 0 || !viewer.hidden;
    };

    const markTray = () => tray.querySelectorAll('[data-sc-tray-item]').forEach((item) => item.classList.toggle('is-current', item.dataset.scTrayItem === active));

    const open = (id) => {
        id = String(id);
        const site = sites.get(id);
        if (!site) return;
        if (viewer.hidden) opener = document.activeElement;
        if (!frames.has(id)) {
            const frame = document.createElement('iframe');
            frame.title = site.title;
            frame.src = site.url;
            frame.setAttribute('referrerpolicy', 'no-referrer-when-downgrade');
            frame.addEventListener('load', () => { loaded.add(id); if (active === id) loading.hidden = true; });
            stage.appendChild(frame);
            frames.set(id, frame);
        }
        active = id;
        frames.forEach((frame, key) => { frame.hidden = key !== id; });
        loading.hidden = loaded.has(id);
        viewer.querySelector('[data-sc-title]').textContent = site.title;
        viewer.querySelector('[data-sc-host]').textContent = site.host;
        viewer.querySelector('[data-sc-external]').href = site.url;
        viewer.hidden = false;
        document.body.classList.add('sc-viewing');
        markTray();
        renderDock();
        viewer.querySelector('[data-sc-minimise]').focus();
    };

    const minimise = () => {
        viewer.hidden = true;
        document.body.classList.remove('sc-viewing');
        renderDock();
        opener?.focus?.();
    };

    const closeSite = (id) => {
        frames.get(id)?.remove();
        frames.delete(id);
        loaded.delete(id);
        if (active === id) {
            const next = Array.from(frames.keys()).pop();
            if (next && !viewer.hidden) { open(next); return; }
            active = null;
            minimise();
        }
        renderDock();
    };

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-sc-ignore]')) return;
        const trigger = event.target.closest('[data-sc-open]');
        if (trigger) { event.preventDefault(); open(trigger.dataset.scOpen); }
    });
    // Cards that are not buttons open with Enter or Space too.
    document.addEventListener('keydown', (event) => {
        const trigger = event.target.closest?.('[data-sc-open][role="button"]');
        if (trigger && event.target === trigger && (event.key === 'Enter' || event.key === ' ')) { event.preventDefault(); open(trigger.dataset.scOpen); }
    });
    viewer.querySelector('[data-sc-minimise]').addEventListener('click', minimise);
    viewer.addEventListener('click', (event) => { if (event.target === viewer) minimise(); });
    viewer.querySelector('[data-sc-close]').addEventListener('click', () => active && closeSite(active));
    trayToggle?.addEventListener('click', () => {
        tray.hidden = !tray.hidden;
        trayToggle.classList.toggle('is-on', !tray.hidden);
        trayToggle.setAttribute('aria-pressed', tray.hidden ? 'false' : 'true');
    });
    tray.querySelectorAll('[data-sc-tray-item]').forEach((item) => item.addEventListener('click', () => open(item.dataset.scTrayItem)));
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || viewer.hidden) return;
        if (!tray.hidden && trayToggle) { trayToggle.click(); return; }
        minimise();
    });
})();
</script>
