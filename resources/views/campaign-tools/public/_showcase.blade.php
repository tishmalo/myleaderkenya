{{--
    Showcase layout for a campaign tool such as Campaign Websites & Web Design:
    rotating banners of past work, the pitch, the portfolio in sections, and a
    viewer that opens a website full page and minimises to a dock so visitors
    can compare several sites.
    $showcase: from CampaignToolPortfolioService::showcaseFor()
--}}
@php
    $banners = $showcase['banners'];
    $sections = $showcase['sections'];
    $sites = $showcase['all']->map(fn ($item) => [
        'id' => $item->id,
        'title' => $item->title,
        'url' => $item->website_url,
        'host' => $item->host(),
        'image' => $item->previewUrl(),
        'section' => $item->section,
    ])->values();
    $heroImage = $campaignTool->featured_image ? Storage::url($campaignTool->featured_image) : null;
    $slideCount = 1 + $banners->count();
@endphp

<style>
.sc { --sc-gold:#d4af37; --sc-line:rgba(var(--lt-ink, 255,255,255),calc(.09 * var(--lt-line, 1))); --sc-card:var(--lt-bg-121212, #121212); --sc-muted:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .62 * var(--lt-text-k, 1))); }
.sc-wrap { max-width:1840px; margin:0 auto; padding:0 28px; }

/* Banners: text over pictures stays light on a fixed dark shade in both themes. */
/* Top: the banners on the left, what we build beside them on the right. */
.sc-top { display:grid; grid-template-columns:minmax(0,2.35fr) minmax(340px,1fr); gap:24px; margin-top:24px; align-items:stretch; }
.sc-hero { min-width:0; display:flex; }
.sc-slider { position:relative; overflow:hidden; flex:1; border-radius:24px; min-height:600px; background:linear-gradient(135deg,#3b0a0a,#0d2e18); box-shadow:0 40px 90px rgba(0,0,0,calc(.45 * var(--lt-shadow, 1))); isolation:isolate; }
.sc-slide { position:absolute; inset:0; opacity:0; visibility:hidden; transition:opacity .9s ease, visibility 0s linear .9s; }
.sc-slide.is-active { opacity:1; visibility:visible; transition:opacity .9s ease; z-index:1; }
.sc-slide img { width:100%; height:100%; object-fit:cover; object-position:top center; transform:scale(1.06); transition:transform 7s ease-out; }
.sc-slide.is-active img { transform:scale(1); }
.sc-slide::after { content:''; position:absolute; inset:0; background:linear-gradient(to top, rgba(0,0,0,.92) 0%, rgba(0,0,0,.66) 34%, rgba(0,0,0,.18) 70%, rgba(0,0,0,.05) 100%), linear-gradient(to right, rgba(0,0,0,.55), rgba(0,0,0,0) 60%); }
.sc-slide-body { position:absolute; left:0; right:0; bottom:0; z-index:2; padding:48px 52px 64px; max-width:860px; }
.sc-eyebrow { display:inline-flex; align-items:center; gap:10px; color:var(--sc-gold) !important; font-size:11px; font-weight:800; letter-spacing:.28em; text-transform:uppercase; text-shadow:0 1px 6px rgba(0,0,0,.6); }
.sc-eyebrow::before { content:''; width:34px; height:1px; background:var(--sc-gold); }
.sc-slide h1, .sc-slide h2 { margin:16px 0 14px; color:#fff !important; font-size:clamp(34px,5.4vw,70px); line-height:.98; letter-spacing:-.01em; text-shadow:0 2px 18px rgba(0,0,0,.5); }
.sc-slide h2 { font-size:clamp(30px,4.6vw,58px); }
.sc-slide p { margin:0; max-width:640px; color:rgba(255,255,255,.86) !important; font-size:18px; line-height:1.65; text-shadow:0 1px 8px rgba(0,0,0,.6); }
.sc-slide-host { display:inline-flex; align-items:center; gap:8px; margin-top:4px; color:rgba(255,255,255,.75) !important; font-size:14px; letter-spacing:.04em; }
.sc-actions { display:flex; flex-wrap:wrap; gap:12px; margin-top:26px; }
.sc-btn { display:inline-flex; align-items:center; justify-content:center; gap:9px; min-height:48px; border:1px solid transparent; border-radius:999px; padding:0 22px; font-size:12px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; text-decoration:none; cursor:pointer; transition:transform .2s ease, background .2s ease, border-color .2s ease; }
.sc-btn:hover { transform:translateY(-1px); }
.sc-btn.gold { background:var(--sc-gold); color:#111 !important; }
.sc-btn.gold:hover { background:#e6c453; }
.sc-btn.glass { border-color:rgba(255,255,255,.35); background:rgba(255,255,255,.08); color:#fff !important; backdrop-filter:blur(8px); }
.sc-btn.glass:hover { background:rgba(255,255,255,.16); }
.sc-btn.line { border-color:var(--sc-line); background:transparent; color:var(--lt-fg-ffffff, #fff); }
.sc-btn.line:hover { border-color:var(--sc-gold); }
.sc-dots { position:absolute; left:52px; right:52px; bottom:26px; z-index:3; display:flex; gap:8px; }
.sc-dot { position:relative; flex:0 1 64px; height:3px; overflow:hidden; border:0; border-radius:3px; background:rgba(255,255,255,.28); cursor:pointer; padding:0; }
.sc-dot span { position:absolute; inset:0; width:0; background:#fff; }
.sc-dot.is-active span { animation:sc-progress var(--sc-interval, 6500ms) linear forwards; }
.sc-slider.is-paused .sc-dot.is-active span { animation-play-state:paused; }
@keyframes sc-progress { to { width:100%; } }
.sc-arrows { position:absolute; right:30px; bottom:18px; z-index:3; display:flex; gap:8px; }
.sc-arrow { width:44px; height:44px; border:1px solid rgba(255,255,255,.3); border-radius:50%; background:rgba(0,0,0,.35); color:#fff; cursor:pointer; backdrop-filter:blur(6px); }
.sc-arrow:hover { background:rgba(0,0,0,.6); }

/* Pitch */
.sc-intro { display:flex; flex-direction:column; gap:22px; border:1px solid var(--sc-line); border-radius:24px; background:var(--sc-card); padding:30px; }
.sc-kicker { color:var(--lt-fg-34d399, #34d399); font-size:11px; font-weight:800; letter-spacing:.26em; text-transform:uppercase; }
.sc-intro h2 { margin:10px 0 14px; font-size:clamp(26px,2.2vw,34px); line-height:1.1; }
.sc-intro .sc-copy { font-size:15px; line-height:1.75; }
.sc-copy { color:var(--sc-muted); font-size:17px; line-height:1.85; }
.sc-copy p { margin:0 0 1.1em; }
.sc-pitch-card { margin-top:auto; border-top:1px solid var(--sc-line); padding-top:22px; }
.sc-figures { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:20px; }
.sc-figure { border-radius:14px; background:rgba(var(--lt-ink, 255,255,255),calc(.04 * var(--lt-tint, 1))); padding:14px; }
.sc-figure strong { display:block; font:700 30px/1 'Oswald',sans-serif; color:var(--lt-fg-ffffff, #fff); }
.sc-figure span { color:var(--sc-muted); font-size:11px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
.sc-pitch-card ul { margin:0 0 22px; padding:0; list-style:none; display:grid; gap:10px; color:var(--sc-muted); font-size:15px; }
.sc-pitch-card li { display:flex; gap:10px; align-items:flex-start; }
.sc-pitch-card li i { margin-top:4px; color:var(--lt-fg-34d399, #34d399); }
.sc-pitch-card .sc-btn { width:100%; }

/* Portfolio */
.sc-portfolio { margin-top:64px; padding-bottom:110px; }
.sc-portfolio-head { display:flex; flex-wrap:wrap; align-items:end; justify-content:space-between; gap:18px; }
.sc-portfolio-head h2 { margin:10px 0 0; font-size:clamp(30px,3.8vw,48px); line-height:1; }
.sc-filters { position:sticky; top:0; z-index:20; display:flex; gap:8px; overflow-x:auto; margin:26px -6px 0; padding:12px 6px; background:linear-gradient(var(--lt-bg-0a0a0a, #0a0a0a) 75%, transparent); scrollbar-width:none; }
.sc-filter { flex:0 0 auto; border:1px solid var(--sc-line); border-radius:999px; background:transparent; padding:9px 16px; color:var(--sc-muted); font-size:13px; font-weight:700; cursor:pointer; }
.sc-filter.is-active, .sc-filter:hover { border-color:var(--sc-gold); color:var(--lt-fg-ffffff, #fff); }
.sc-section { margin-top:44px; scroll-margin-top:80px; }
.sc-section[hidden] { display:none; }
.sc-section-head { display:flex; align-items:baseline; gap:14px; margin-bottom:18px; }
.sc-section-head h3 { margin:0; font-size:26px; }
.sc-section-head span { color:var(--sc-muted); font-size:13px; }
.sc-section-head::after { content:''; flex:1; height:1px; background:var(--sc-line); }
.sc-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:22px; }
@media (max-width:1500px) { .sc-grid { grid-template-columns:repeat(3,minmax(0,1fr)); } }
.sc-card { display:flex; flex-direction:column; overflow:hidden; border:1px solid var(--sc-line); border-radius:18px; background:var(--sc-card); transition:transform .25s ease, box-shadow .25s ease, border-color .25s ease; }
.sc-card:hover { transform:translateY(-4px); border-color:rgba(212,175,55,.5); box-shadow:0 26px 60px rgba(0,0,0,calc(.4 * var(--lt-shadow, 1))); }
.sc-frame { position:relative; display:block; width:100%; border:0; padding:0; background:none; text-align:left; cursor:pointer; }
.sc-chrome { display:flex; align-items:center; gap:6px; height:30px; padding:0 12px; background:rgba(var(--lt-ink, 255,255,255),calc(.05 * var(--lt-tint, 1))); border-bottom:1px solid var(--sc-line); }
.sc-chrome i { width:8px; height:8px; border-radius:50%; background:rgba(var(--lt-ink, 255,255,255),calc(.22 * var(--lt-tint, 1))); }
.sc-chrome span { flex:1; margin-left:8px; overflow:hidden; border-radius:6px; background:rgba(var(--lt-ink, 255,255,255),calc(.06 * var(--lt-tint, 1))); padding:3px 10px; color:var(--sc-muted); font-size:11px; white-space:nowrap; text-overflow:ellipsis; }
.sc-shot { display:block; position:relative; width:100%; aspect-ratio:16/10; overflow:hidden; background:linear-gradient(135deg,#3b0a0a,#0d2e18); }
/* Tall screenshots scroll gently on hover, like browsing the page. */
.sc-shot img { position:absolute; inset:0 0 auto; width:100%; min-height:100%; object-fit:cover; object-position:top; transition:transform 3.5s ease; }
.sc-card:hover .sc-shot img { transform:translateY(calc(-100% + 100cqh)); }
.sc-shot { container-type:size; }
.sc-shot-empty { position:absolute; inset:0; display:grid; place-items:center; color:rgba(255,255,255,.85); font:700 56px 'Oswald',sans-serif; letter-spacing:.04em; }
.sc-open-hint { position:absolute; inset:0; display:grid; place-items:center; background:rgba(0,0,0,.45); opacity:0; transition:opacity .25s ease; }
.sc-open-hint span { display:inline-flex; align-items:center; gap:8px; border-radius:999px; background:#fff; padding:10px 18px; color:#111; font-size:12px; font-weight:800; letter-spacing:.1em; text-transform:uppercase; }
.sc-frame:hover .sc-open-hint, .sc-frame:focus-visible .sc-open-hint { opacity:1; }
.sc-card-body { display:flex; flex:1; flex-direction:column; gap:8px; padding:18px 20px 20px; }
.sc-card-body h4 { margin:0; font:600 20px 'Oswald',sans-serif; color:var(--lt-fg-ffffff, #fff); }
.sc-card-body p { margin:0; color:var(--sc-muted); font-size:14px; line-height:1.6; }
.sc-card-foot { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-top:auto; padding-top:10px; }
.sc-card-foot a, .sc-card-foot button { border:0; background:none; padding:0; color:var(--lt-fg-34d399, #34d399); font-size:13px; font-weight:700; text-decoration:none; cursor:pointer; }
.sc-empty { margin-top:28px; border:1px dashed var(--sc-line); border-radius:18px; padding:42px; text-align:center; color:var(--sc-muted); }

/* Viewer: a website takes the whole page; minimise keeps it open in the dock. */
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

@media (max-width:1320px) { .sc-top { grid-template-columns:1fr; } .sc-slider { min-height:540px; } }
@media (max-width:1100px) { .sc-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media (max-width:768px) {
    .sc-wrap { padding:0 16px; }
    .sc-slider { border-radius:18px; min-height:480px; }
    .sc-intro { padding:22px; border-radius:18px; }
    .sc-slide-body { padding:28px 22px 66px; }
    .sc-slide p { font-size:16px; }
    .sc-dots { left:22px; right:110px; }
    .sc-arrows { right:16px; }
    .sc-arrow { width:38px; height:38px; }
    .sc-grid { grid-template-columns:1fr; }
    .sc-viewer { padding:10px; }
    .sc-window { border-radius:14px; }
    .sc-bar { flex-wrap:wrap; }
    .sc-bar-dots { display:none; }
    .sc-address { order:-1; flex-basis:100%; }
    .sc-bar-btn .sc-label { display:none; }
    .sc-dock { left:12px; right:12px; bottom:12px; max-width:none; transform:none; }
    .sc-dock-label { display:none; }
}
@media (prefers-reduced-motion: reduce) { .sc-slide, .sc-slide img, .sc-card, .sc-shot img { transition:none !important; } .sc-dot.is-active span { animation:none; width:100%; } }
</style>

<div class="sc" data-showcase>
    <div class="sc-top sc-wrap">
    <section class="sc-hero" aria-roledescription="carousel" aria-label="Our work">
        <div class="sc-slider" data-sc-slider style="--sc-interval:6500ms">
            <div class="sc-slide is-active" data-sc-slide>
                @if($heroImage)<img src="{{ $heroImage }}" alt="{{ $campaignTool->title }}">@endif
                <div class="sc-slide-body">
                    <div class="sc-eyebrow">Campaign Tools &middot; Web Design</div>
                    <h1>{{ $campaignTool->title }}</h1>
                    @if($campaignTool->excerpt)<p>{{ $campaignTool->excerpt }}</p>@endif
                    <div class="sc-actions">
                        @if($sites->isNotEmpty())<a href="#portfolio" class="sc-btn gold"><i class="fas fa-grip"></i> View our work</a>@endif
                        <button type="button" class="sc-btn glass" data-feature-request-open="campaign-tool-request-{{ $campaignTool->id }}"><i class="fas fa-paper-plane"></i> Request a website</button>
                    </div>
                </div>
            </div>
            @foreach($banners as $banner)
                <div class="sc-slide" data-sc-slide aria-hidden="true">
                    <img src="{{ $banner->previewUrl() }}" alt="{{ $banner->title }}" loading="lazy">
                    <div class="sc-slide-body">
                        <div class="sc-eyebrow">Featured work &middot; {{ $banner->section }}</div>
                        <h2>{{ $banner->title }}</h2>
                        <span class="sc-slide-host"><i class="fas fa-globe"></i> {{ $banner->host() }}</span>
                        <div class="sc-actions">
                            <button type="button" class="sc-btn gold" data-sc-open="{{ $banner->id }}"><i class="fas fa-expand"></i> View website</button>
                        </div>
                    </div>
                </div>
            @endforeach
            @if($slideCount > 1)
                <div class="sc-dots" role="tablist" aria-label="Choose a banner">
                    @for($i = 0; $i < $slideCount; $i++)
                        <button type="button" class="sc-dot {{ $i === 0 ? 'is-active' : '' }}" data-sc-dot="{{ $i }}" aria-label="Banner {{ $i + 1 }}"><span></span></button>
                    @endfor
                </div>
                <div class="sc-arrows">
                    <button type="button" class="sc-arrow" data-sc-prev aria-label="Previous banner"><i class="fas fa-arrow-left"></i></button>
                    <button type="button" class="sc-arrow" data-sc-next aria-label="Next banner"><i class="fas fa-arrow-right"></i></button>
                </div>
            @endif
        </div>
    </section>

    <section class="sc-intro">
        <div>
            <div class="sc-kicker">What we build</div>
            <h2>Campaign websites that win attention and votes</h2>
            <div class="sc-copy">{!! nl2br(e($campaignTool->content)) !!}</div>
        </div>
        <aside class="sc-pitch-card">
            <div class="sc-figures">
                <div class="sc-figure"><strong>{{ $sites->count() }}</strong><span>Websites</span></div>
                <div class="sc-figure"><strong>{{ $sections->count() }}</strong><span>{{ $sections->count() === 1 ? 'Section' : 'Sections' }}</span></div>
            </div>
            <ul>
                <li><i class="fas fa-check"></i> Designed around your manifesto and brand</li>
                <li><i class="fas fa-check"></i> Fast on every phone, built for Kenyan networks</li>
                <li><i class="fas fa-check"></i> News, events, galleries, volunteers and contributions</li>
                <li><i class="fas fa-check"></i> Hosted and looked after through the campaign</li>
            </ul>
            <button type="button" class="sc-btn gold" data-feature-request-open="campaign-tool-request-{{ $campaignTool->id }}"><i class="fas fa-paper-plane"></i> Request your website</button>
        </aside>
    </section>
    </div>

    <section id="portfolio" class="sc-portfolio sc-wrap" aria-labelledby="scPortfolioTitle">
        <div class="sc-portfolio-head">
            <div>
                <div class="sc-kicker">Portfolio</div>
                <h2 id="scPortfolioTitle">Websites we have made</h2>
            </div>
            @if($sites->isNotEmpty())<p class="sc-copy" style="margin:0;max-width:420px;font-size:15px">Open a website to see it full page. Minimise it to keep it open while you look at the others.</p>@endif
        </div>

        @if($sites->isEmpty())
            <div class="sc-empty">Our portfolio is being updated. Request your website and we will share samples with you.</div>
        @else
            @if($sections->count() > 1)
                <div class="sc-filters" role="toolbar" aria-label="Portfolio sections">
                    <button type="button" class="sc-filter is-active" data-sc-filter="">All</button>
                    @foreach($sections as $name => $items)
                        <button type="button" class="sc-filter" data-sc-filter="{{ Str::slug($name) }}">{{ $name }}</button>
                    @endforeach
                </div>
            @endif

            @foreach($sections as $name => $items)
                <div class="sc-section" id="portfolio-{{ Str::slug($name) }}" data-sc-section="{{ Str::slug($name) }}">
                    <div class="sc-section-head"><h3>{{ $name }}</h3><span>{{ $items->count() }} {{ $items->count() === 1 ? 'website' : 'websites' }}</span></div>
                    <div class="sc-grid">
                        @foreach($items as $item)
                            <article class="sc-card" data-sc-card="{{ $item->id }}">
                                <button type="button" class="sc-frame" data-sc-open="{{ $item->id }}" aria-label="Open {{ $item->title }} full page">
                                    <span class="sc-chrome"><i></i><i></i><i></i><span>{{ $item->host() }}</span></span>
                                    <span class="sc-shot">
                                        @if($item->previewUrl())
                                            <img src="{{ $item->previewUrl() }}" alt="{{ $item->title }}" loading="lazy">
                                        @else
                                            <span class="sc-shot-empty">{{ mb_strtoupper(mb_substr($item->title, 0, 1)) }}</span>
                                        @endif
                                        <span class="sc-open-hint"><span><i class="fas fa-expand"></i> View website</span></span>
                                    </span>
                                </button>
                                <div class="sc-card-body">
                                    <h4>{{ $item->title }}</h4>
                                    @if($item->description)<p>{{ $item->description }}</p>@endif
                                    <div class="sc-card-foot">
                                        <button type="button" data-sc-open="{{ $item->id }}"><i class="fas fa-expand"></i> Preview</button>
                                        <a href="{{ $item->website_url }}" target="_blank" rel="noopener">{{ $item->host() }} <i class="fas fa-arrow-up-right-from-square"></i></a>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endforeach
        @endif
    </section>
</div>

@if($sites->isNotEmpty())
<div class="sc-viewer" data-sc-viewer role="dialog" aria-modal="true" aria-label="Website preview" hidden>
    <div class="sc-window">
    <div class="sc-bar">
        <div class="sc-bar-dots" aria-hidden="true"><i></i><i></i><i></i></div>
        <div class="sc-address"><i class="fas fa-lock"></i><strong data-sc-title></strong><span data-sc-host></span></div>
        <button type="button" class="sc-bar-btn" data-sc-tray-toggle aria-pressed="false" title="Other websites"><i class="fas fa-table-cells-large"></i><span class="sc-label">Websites</span></button>
        <a class="sc-bar-btn" data-sc-external href="#" target="_blank" rel="noopener" title="Open in a new tab"><i class="fas fa-arrow-up-right-from-square"></i><span class="sc-label">New tab</span></a>
        <button type="button" class="sc-bar-btn" data-sc-minimise title="Minimise"><i class="fas fa-window-minimize"></i><span class="sc-label">Minimise</span></button>
        <button type="button" class="sc-bar-btn" data-sc-close title="Close this website"><i class="fas fa-xmark"></i></button>
    </div>
    <div class="sc-stage" data-sc-stage>
        <div class="sc-loading" data-sc-loading><i class="fas fa-circle-notch fa-spin"></i><div>Loading the website…</div><small>If it stays blank, the site does not allow previews here. Use <strong>New tab</strong>.</small></div>
    </div>
    <div class="sc-tray" data-sc-tray hidden aria-label="Other websites">
        @foreach($sites as $site)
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
<script type="application/json" id="sc-sites">@json($sites)</script>
@endif

<script>
(function () {
    // Banners
    const slider = document.querySelector('[data-sc-slider]');
    if (slider) {
        const slides = Array.from(slider.querySelectorAll('[data-sc-slide]'));
        const dots = Array.from(slider.querySelectorAll('[data-sc-dot]'));
        const interval = 6500;
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let current = 0, timer = null;
        const show = (index) => {
            current = (index + slides.length) % slides.length;
            slides.forEach((slide, i) => { slide.classList.toggle('is-active', i === current); slide.setAttribute('aria-hidden', i === current ? 'false' : 'true'); });
            dots.forEach((dot, i) => {
                dot.classList.remove('is-active');
                if (i === current) { void dot.offsetWidth; dot.classList.add('is-active'); }
                dot.setAttribute('aria-selected', i === current ? 'true' : 'false');
            });
        };
        const start = () => { if (slides.length > 1 && !reduced) { clearInterval(timer); timer = setInterval(() => show(current + 1), interval); } };
        const stop = () => clearInterval(timer);
        dots.forEach((dot) => dot.addEventListener('click', () => { show(Number(dot.dataset.scDot)); start(); }));
        slider.querySelector('[data-sc-prev]')?.addEventListener('click', () => { show(current - 1); start(); });
        slider.querySelector('[data-sc-next]')?.addEventListener('click', () => { show(current + 1); start(); });
        slider.addEventListener('mouseenter', () => { stop(); slider.classList.add('is-paused'); });
        slider.addEventListener('mouseleave', () => { slider.classList.remove('is-paused'); start(); });
        start();
    }

    // Section filter
    const filters = document.querySelectorAll('[data-sc-filter]');
    filters.forEach((button) => button.addEventListener('click', () => {
        filters.forEach((b) => b.classList.toggle('is-active', b === button));
        document.querySelectorAll('[data-sc-section]').forEach((section) => {
            section.hidden = button.dataset.scFilter !== '' && section.dataset.scSection !== button.dataset.scFilter;
        });
    }));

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
        const trigger = event.target.closest('[data-sc-open]');
        if (trigger) { event.preventDefault(); open(trigger.dataset.scOpen); }
    });
    viewer.querySelector('[data-sc-minimise]').addEventListener('click', minimise);
    viewer.addEventListener('click', (event) => { if (event.target === viewer) minimise(); });
    viewer.querySelector('[data-sc-close]').addEventListener('click', () => active && closeSite(active));
    trayToggle.addEventListener('click', () => {
        tray.hidden = !tray.hidden;
        trayToggle.classList.toggle('is-on', !tray.hidden);
        trayToggle.setAttribute('aria-pressed', tray.hidden ? 'false' : 'true');
    });
    tray.querySelectorAll('[data-sc-tray-item]').forEach((item) => item.addEventListener('click', () => open(item.dataset.scTrayItem)));
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || viewer.hidden) return;
        if (!tray.hidden) { trayToggle.click(); return; }
        minimise();
    });
})();
</script>
