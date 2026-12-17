@extends('layouts.landing')

@section('title'){{ $campaignTool->meta_title ?: ($campaignTool->title . ' - Campaign Tools') }}@endsection
@if(filled($campaignTool->meta_title))@section('managed_title', $campaignTool->meta_title)@endif
@section('meta_description', $campaignTool->meta_description ?: ($campaignTool->excerpt ?: Str::limit(strip_tags($campaignTool->content), 155)))
@section('og_image', $campaignTool->featured_image ? Storage::url($campaignTool->featured_image) : asset('images/myleader.png'))

@section('content')
<style>
@import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;600;700&family=Barlow:ital,wght@0,400;0,500;0,600;1,400&display=swap');
:root { --kenya-red:#BB0000; --kenya-black:var(--lt-pg-111111, #111111); --kenya-white:var(--lt-fg-f5f5f0, #F5F5F0); --green-bright:#00A86B; --kenya-green:#006600; }
* { box-sizing:border-box; }
body { font-family:'Barlow',sans-serif; background:var(--lt-bg-0a0a0a, #0a0a0a); color:var(--kenya-white); }
h1,h2,h3 { font-family:'Oswald',sans-serif; }
.flag-stripe { height:4px; background:linear-gradient(90deg, var(--kenya-green) 33%, var(--lt-bg-111111, #111) 33% 66%, var(--kenya-red) 66%); }
.ct-back { max-width:960px; margin:0 auto; padding:30px 32px 0; }
.ct-back a { display:inline-flex; align-items:center; gap:8px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.38 * var(--lt-text-k, 1))); text-decoration:none; font-size:12px; font-weight:700; letter-spacing:1.6px; text-transform:uppercase; }
.ct-back a:hover { color:var(--green-bright); }
.ct-show-hero { max-width:1120px; margin:34px auto 0; padding:0 32px; }
.ct-hero-card { position:relative; overflow:hidden; border-radius:20px; border:1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1))); background:var(--lt-bg-141414, #141414); box-shadow:0 38px 80px rgba(0,0,0,calc(0.45 * var(--lt-shadow, 1))); }
.ct-hero-img { height:min(520px,52vw); min-height:340px; }
.ct-hero-img img { width:100%; height:100%; object-fit:cover; display:block; }
.ct-hero-no-img { height:360px; background:linear-gradient(135deg, #5c1010, #123d1f); }
/* The title sits on the picture: the shade stays dark and the text light in both themes, whatever the image. */
.ct-hero-overlay { position:absolute; inset:0; background:linear-gradient(to top, rgba(0,0,0,.9) 0%, rgba(0,0,0,.72) 38%, rgba(0,0,0,.25) 72%, rgba(0,0,0,0) 100%), linear-gradient(to right, rgba(0,0,0,.45), rgba(0,0,0,0) 65%); }
.ct-hero-content { position:absolute; left:0; right:0; bottom:0; padding:42px; }
.ct-kicker { display:inline-flex; align-items:center; gap:8px; color:#34d399 !important; text-shadow:0 1px 6px rgba(0,0,0,.6); font-size:11px; font-weight:800; letter-spacing:2.3px; text-transform:uppercase; margin-bottom:16px; }
.ct-kicker::before { content:''; width:28px; height:2px; background:#34d399; }
.ct-title { font-size:clamp(34px,5vw,64px); line-height:1; margin:0 0 18px; color:#fff !important; text-shadow:0 2px 16px rgba(0,0,0,.55); }
.ct-excerpt { max-width:720px; color:rgba(255,255,255,.88) !important; text-shadow:0 1px 8px rgba(0,0,0,.6); line-height:1.7; font-size:18px; }
.ct-content-wrap { max-width:900px; margin:0 auto; padding:56px 32px 96px; }
.ct-content { background:var(--lt-bg-141414, #141414); border:1px solid rgba(var(--lt-ink, 255,255,255),calc(0.07 * var(--lt-line, 1))); border-radius:18px; padding:36px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.72 * var(--lt-text-k, 1))); font-size:17px; line-height:1.85; }
.ct-content p { margin:0 0 1.2em; }
.ct-content h2,.ct-content h3 { color:var(--lt-fg-ffffff, white); margin:1.6em 0 .55em; line-height:1.1; }
.ct-content ul,.ct-content ol { padding-left:1.4em; margin:0 0 1.2em; }
.ct-content a { color:var(--green-bright); }
.ct-flash { max-width:1120px; margin:24px auto 0; padding:0 32px; }
.ct-flash div { border:1px solid rgba(34,197,94,.3); border-radius:12px; background:rgba(34,197,94,.12); color:var(--lt-fg-bbf7d0, #bbf7d0); padding:14px 16px; }
.ct-hero-actions { margin-top:24px; display:flex; flex-wrap:wrap; gap:12px; }
.ct-request-trigger { display:inline-flex; align-items:center; gap:8px; border:0; border-radius:8px; padding:13px 16px; background:#006600; color:#fff; font-size:12px; font-weight:900; letter-spacing:.08em; text-transform:uppercase; cursor:pointer; }
.ct-request-modal { position:fixed; inset:0; z-index:10020; display:none; align-items:center; justify-content:center; padding:20px; }
.ct-request-modal.is-open { display:flex; }
.ct-request-backdrop { position:absolute; inset:0; background:rgba(var(--lt-paper, 0,0,0),.72); }
.ct-request-dialog { position:relative; width:min(560px,100%); max-height:calc(100vh - 40px); overflow:auto; border:1px solid rgba(var(--lt-ink, 255,255,255),calc(.12 * var(--lt-line, 1))); border-radius:16px; background:var(--lt-bg-121212, #121212); padding:28px; box-shadow:0 24px 80px rgba(0,0,0,calc(.55 * var(--lt-shadow, 1))); }
.ct-request-close { position:absolute; top:14px; right:14px; border:1px solid rgba(var(--lt-ink, 255,255,255),calc(.12 * var(--lt-line, 1))); border-radius:999px; width:38px; height:38px; background:var(--lt-bg-0b0b0b, #0b0b0b); color:var(--lt-fg-ffffff, #fff); cursor:pointer; }
.ct-request-kicker { color:var(--green-bright); font-size:10px; font-weight:800; letter-spacing:2px; text-transform:uppercase; }
.ct-request-dialog h2 { margin:8px 0 8px; font-size:34px; }
.ct-request-dialog p { color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .62 * var(--lt-text-k, 1))); line-height:1.55; margin:0 0 18px; }
.ct-request-form { display:grid; gap:14px; }
.ct-request-form label { display:grid; gap:7px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .68 * var(--lt-text-k, 1))); font-size:12px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; }
.ct-request-form input,.ct-request-form textarea { width:100%; border:1px solid rgba(var(--lt-ink, 255,255,255),calc(.1 * var(--lt-line, 1))); border-radius:8px; background:var(--lt-bg-0b0b0b, #0b0b0b); color:var(--lt-fg-ffffff, #fff); padding:12px 13px; font:inherit; }
.ct-request-fields { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.ct-request-tool-picker { min-width: 0; margin: 0; border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(.1 * var(--lt-line, 1))); border-radius: 10px; padding: 14px; } .ct-request-tool-picker legend { padding: 0 6px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .68 * var(--lt-text-k, 1))); font-size: 12px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; } .ct-request-tool-help { display: block; margin-bottom: 10px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .48 * var(--lt-text-k, 1))); font-size: 12px; line-height: 1.4; } .ct-request-tool-options { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 8px; max-height: 190px; overflow-y: auto; } .ct-request-form .ct-request-tool-option { display: flex; align-items: flex-start; gap: 9px; min-width: 0; border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(.08 * var(--lt-line, 1))); border-radius: 8px; background: var(--lt-bg-0b0b0b, #0b0b0b); padding: 10px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .78 * var(--lt-text-k, 1))); font-size: 12px; font-weight: 700; letter-spacing: 0; line-height: 1.35; text-transform: none; cursor: pointer; } .ct-request-form .ct-request-tool-option:has(input:checked) { border-color: rgba(0,168,107,.55); background: rgba(0,168,107,.12); color: var(--lt-fg-ffffff, #fff); } .ct-request-form .ct-request-tool-option input { flex: 0 0 auto; width: 16px; height: 16px; margin: 1px 0 0; padding: 0; accent-color: #00a86b; } .ct-request-submit { display:inline-flex; align-items:center; justify-content:center; gap:8px; width:100%; min-height:48px; border:0; border-radius:8px; padding:13px 16px; background:#006600; color:#fff; font-weight:900; text-transform:uppercase; letter-spacing:.08em; cursor:pointer; }
.ct-request-error { border:1px solid rgba(239,68,68,.3); border-radius:8px; background:rgba(239,68,68,.1); color:var(--lt-fg-fca5a5, #fca5a5); padding:10px 12px; font-size:13px; }
body.ct-modal-open { overflow:hidden; }
@media (max-width:768px) { .ct-back,.ct-show-hero,.ct-content-wrap { padding-left:18px; padding-right:18px; } .ct-hero-content { padding:26px; } .ct-content { padding:24px; } .ct-request-fields { grid-template-columns:1fr; } .ct-request-tool-options { grid-template-columns:1fr; } .ct-hero-actions,.ct-request-trigger { width:100%; justify-content:center; } }
</style>

<div class="flag-stripe"></div>
@include('components.frontend-nav')

@if(session('success'))
<div class="ct-flash">
    <div>{{ session('success') }}</div>
</div>
@endif

<div class="ct-back" @if($showcase ?? null) style="max-width:1840px;padding-left:28px;padding-right:28px" @endif>
    <a href="{{ route('campaign-tools.public') }}"><i class="fas fa-arrow-left"></i> All Campaign Tools</a>
</div>

@if($showcase ?? null)
    @include('campaign-tools.public._showcase', ['campaignTool' => $campaignTool, 'showcase' => $showcase])
@else
<section class="ct-show-hero">
    <div class="ct-hero-card">
        @if($campaignTool->featured_image)
            <div class="ct-hero-img"><img src="{{ Storage::url($campaignTool->featured_image) }}" alt="{{ $campaignTool->title }}"></div>
        @else
            <div class="ct-hero-no-img"></div>
        @endif
        <div class="ct-hero-overlay"></div>
        <div class="ct-hero-content">
            <div class="ct-kicker">Campaign Tool</div>
            <h1 class="ct-title">{{ $campaignTool->title }}</h1>
            @if($campaignTool->excerpt)<p class="ct-excerpt">{{ $campaignTool->excerpt }}</p>@endif
            <div class="ct-hero-actions">
                <button type="button" class="ct-request-trigger" data-feature-request-open="campaign-tool-request-{{ $campaignTool->id }}"><i class="fas fa-lightbulb"></i> Request Feature</button>
            </div>
        </div>
    </div>
</section>

<main class="ct-content-wrap">
    <article class="ct-content">
        {!! nl2br(e($campaignTool->content)) !!}
    </article>
</main>
@endif

@include('campaign-tools.public._request-modal', ['tool' => $campaignTool, 'modalId' => 'campaign-tool-request-' . $campaignTool->id, 'modalTitle' => ($showcase ?? null) ? 'Request a website' : null])

<script>
const openFeatureRequestModal = (id) => {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('ct-modal-open');
    modal.querySelector('input, textarea, button')?.focus();
};

const closeFeatureRequestModal = (modal) => {
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('ct-modal-open');
};

document.querySelectorAll('[data-feature-request-open]').forEach((button) => {
    button.addEventListener('click', () => openFeatureRequestModal(button.dataset.featureRequestOpen));
});

document.querySelectorAll('[data-feature-request-close]').forEach((button) => {
    button.addEventListener('click', () => closeFeatureRequestModal(button.closest('.ct-request-modal')));
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeFeatureRequestModal(document.querySelector('.ct-request-modal.is-open'));
});

const featureRequestToolId = '{{ old('feature_request_tool_id') }}';
@if($errors->any())
if (featureRequestToolId) openFeatureRequestModal(`campaign-tool-request-${featureRequestToolId}`);
@endif
</script>@endsection
