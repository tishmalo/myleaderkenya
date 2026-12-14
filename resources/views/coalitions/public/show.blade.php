@extends('layouts.landing')

@section('title', ($coalition->meta_title ?: $coalition->name) . ' - Coalition')
@if(filled($coalition->meta_title))@section('managed_title', $coalition->meta_title)@endif
@section('meta_description', $coalition->meta_description ?: ($coalition->excerpt ?: Str::limit(strip_tags($coalition->content), 155)))
@section('og_image', $coalition->logo ? Storage::url($coalition->logo) : asset('images/myleader.png'))

@section('content')
<style>
@import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;600;700&family=Barlow:ital,wght@0,400;0,500;0,600;1,400&display=swap');
:root { --kenya-red:#BB0000; --kenya-black:var(--lt-pg-111111, #111111); --kenya-white:var(--lt-fg-f5f5f0, #F5F5F0); --green-bright:#00A86B; --kenya-green:#006600; }
* { box-sizing:border-box; }
body { font-family:'Barlow',sans-serif; background:var(--lt-bg-0a0a0a, #0a0a0a); color:var(--kenya-white); }
h1,h2,h3 { font-family:'Oswald',sans-serif; }
.flag-stripe { height:4px; background:linear-gradient(90deg, var(--kenya-green) 33%, var(--lt-bg-111111, #111) 33% 66%, var(--kenya-red) 66%); }
.party-hero { padding:78px 32px 58px; text-align:center; border-bottom:1px solid rgba(var(--lt-ink, 255,255,255),calc(0.06 * var(--lt-line, 1))); background:var(--lt-bg-0a0a0a, #0a0a0a); }
.party-eyebrow { display:inline-flex; align-items:center; gap:8px; color:var(--lt-fg-ff6666, #ff6666); font-size:11px; font-weight:700; letter-spacing:2.4px; text-transform:uppercase; margin-bottom:18px; }
.party-eyebrow .dot { width:7px; height:7px; border-radius:50%; background:var(--green-bright); }
.party-hero h1 { font-size:clamp(42px,6vw,72px); line-height:1; margin:0 0 18px; }
.party-hero h1 em { color:var(--green-bright); font-style:normal; }
.party-hero p { max-width:720px; margin:0 auto; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.62 * var(--lt-text-k, 1))); font-size:18px; line-height:1.7; }
.party-grid { max-width: var(--site-max); margin:0 auto; padding:64px var(--site-pad) 90px; display:grid; grid-template-columns:repeat(auto-fit,minmax(280px,1fr)); gap:22px; }
.party-card { position:relative; display:flex; flex-direction:column; min-height:360px; background:var(--lt-bg-151515, #151515); border:1px solid rgba(var(--lt-ink, 255,255,255),calc(0.07 * var(--lt-line, 1))); border-radius:18px; overflow:hidden; text-decoration:none; transition:border-color .25s, transform .25s, box-shadow .25s; }
.party-card:hover { border-color:rgba(0,168,107,0.35); transform:translateY(-4px); box-shadow:0 24px 60px rgba(0,0,0,calc(0.45 * var(--lt-shadow, 1))); }
.party-card-img { height:190px; background:var(--lt-bg-0f0f0f, #0f0f0f); overflow:hidden; }
.party-card-img img { width:100%; height:100%; object-fit:cover; display:block; transition:transform .4s; }
.party-card:hover .party-card-img img { transform:scale(1.04); }
.party-card-no-img { height:190px; display:flex; align-items:center; justify-content:center; color:rgba(245,245,240,0.22); font-size:48px; background:linear-gradient(135deg, color-mix(in srgb, var(--brand) 24%, transparent), rgba(0,102,0,0.12)); }
.party-card-body { padding:24px; display:flex; flex-direction:column; flex:1; }
.party-card-kicker { color:var(--green-bright); font-size:10px; font-weight:700; letter-spacing:2px; text-transform:uppercase; margin-bottom:12px; }
.party-card-title { color:var(--lt-fg-ffffff, white); font-family:'Oswald',sans-serif; font-size:25px; font-weight:700; line-height:1.15; margin-bottom:12px; }
.party-card-excerpt { color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.55 * var(--lt-text-k, 1))); line-height:1.65; font-size:14px; }
.party-card-footer { margin-top:auto; padding-top:22px; color:var(--lt-fg-ff6666, #ff6666); font-size:12px; font-weight:700; letter-spacing:1.4px; text-transform:uppercase; }
.party-empty { grid-column:1/-1; text-align:center; padding:80px 20px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.35 * var(--lt-text-k, 1))); }
.party-pagination { max-width: var(--site-max); margin:-50px auto 80px; padding:0 var(--site-pad); display:flex; justify-content:center; }
.party-back { max-width:960px; margin:0 auto; padding:30px 32px 0; }
.party-back a { display:inline-flex; align-items:center; gap:8px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.38 * var(--lt-text-k, 1))); text-decoration:none; font-size:12px; font-weight:700; letter-spacing:1.6px; text-transform:uppercase; }
.party-back a:hover { color:var(--green-bright); }
.party-show { max-width:1120px; margin:34px auto 0; padding:0 32px 96px; }
.party-show-card { overflow:hidden; border-radius:20px; border:1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1))); background:var(--lt-bg-141414, #141414); box-shadow:0 38px 80px rgba(0,0,0,calc(0.45 * var(--lt-shadow, 1))); }
.party-show-head { min-height:320px; display:grid; place-items:end start; padding:42px; background:linear-gradient(135deg, rgba(187,0,0,0.18), rgba(0,102,0,0.15)); position:relative; }
.party-show-head.has-logo { grid-template-columns:220px 1fr; gap:32px; place-items:center start; }
.party-show-logo { width:220px; height:220px; border-radius:24px; overflow:hidden; background:var(--lt-bg-0f0f0f, #0f0f0f); border:1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1))); }
.party-show-logo img { width:100%; height:100%; object-fit:cover; }
.party-show-kicker { color:var(--green-bright); font-size:11px; font-weight:800; letter-spacing:2.3px; text-transform:uppercase; margin-bottom:16px; }
.party-show-title { font-size:clamp(34px,5vw,64px); line-height:1; margin:0 0 18px; color:var(--lt-fg-ffffff, white); }
.party-show-excerpt { max-width:720px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.68 * var(--lt-text-k, 1))); line-height:1.7; font-size:18px; }
.party-content { padding:36px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.72 * var(--lt-text-k, 1))); font-size:17px; line-height:1.85; }
.party-content a { color:var(--green-bright); }
.member-section { margin-top:28px; padding:30px 36px 40px; border-top:1px solid rgba(var(--lt-ink, 255,255,255),calc(0.07 * var(--lt-line, 1))); }
.member-section h2 { margin:0 0 18px; color:var(--lt-fg-ffffff, white); }
.member-party-list { display:flex; flex-wrap:wrap; gap:12px; }
.member-party-chip { display:inline-flex; align-items:center; gap:10px; padding:10px 14px; border-radius:999px; background:var(--lt-bg-101010, #101010); border:1px solid color-mix(in srgb, var(--brand) 36%, rgba(var(--lt-ink, 255,255,255),calc(0.1 * var(--lt-line, 1)))); color:var(--lt-fg-ffffff, white); text-decoration:none; }
.member-party-chip img,.member-party-chip span { width:28px; height:28px; border-radius:50%; display:grid; place-items:center; background:var(--brand); color:white; object-fit:cover; font-size:11px; }
.member-party-empty { color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.45 * var(--lt-text-k, 1))); }
@media (max-width:768px) { .party-hero { padding:58px 18px 42px; } .party-grid,.party-show,.party-back { padding-left:18px; padding-right:18px; } .party-show-head,.party-content,.member-section { padding:24px; } .party-show-head.has-logo { display:block; } .party-show-logo { width:130px; height:130px; margin-bottom:20px; } }
</style>
<div class="flag-stripe"></div>
@include('components.frontend-nav')
<div class="party-back"><a href="{{ route('coalitions.public') }}"><i class="fas fa-arrow-left"></i> All Coalitions</a></div>
<main class="party-show">
    <article class="party-show-card">
        <header class="party-show-head {{ $coalition->logo ? 'has-logo' : '' }}" style="background:linear-gradient(135deg, {{ $coalition->brand_color ?: '#BB0000' }}33, rgba(0,102,0,0.16));">
            @if($coalition->logo)<div class="party-show-logo"><img src="{{ Storage::url($coalition->logo) }}" alt="{{ $coalition->name }}"></div>@endif
            <div><div class="party-show-kicker">Political Coalition</div><h1 class="party-show-title">{{ $coalition->name }}</h1>@if($coalition->excerpt)<p class="party-show-excerpt">{{ $coalition->excerpt }}</p>@endif</div>
        </header>
        <div class="party-content">{!! nl2br(e($coalition->content)) !!}</div>
        <section class="member-section"><h2>Member Political Parties</h2><x-member-party-list :parties="$coalition->politicalParties" /></section>
    </article>
</main>
@endsection
