@extends('layouts.landing')

@php
    $aspirantSeo = $aspirantSeo ?? [
        'heading' => 'Kenya Presidential Aspirants',
        'description' => 'Meet the candidates and aspirants seeking to lead Kenya into its next chapter.',
        'meta_title' => 'Kenya Presidential Candidates and Aspirants 2027 Kenya Elections',
        'meta_description' => 'Find Kenya presidential candidates and aspirants for the 2027 Kenya elections.',
    ];
@endphp

@section('title'){{ $aspirantSeo['meta_title'] }}@endsection
@section('meta_description'){{ $aspirantSeo['meta_description'] }}@endsection

@section('content')

<style>
@import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;600;700&family=Barlow:ital,wght@0,400;0,500;0,600;1,400&display=swap');

:root {
    --kenya-red:    #BB0000;
    --kenya-black:  var(--lt-pg-111111, #111111);
    --kenya-white:  var(--lt-fg-f5f5f0, #F5F5F0);
    --green-bright: #00A86B;
    --kenya-green:  #006600;
    --gold:         #D4AF37;
}

* { box-sizing: border-box; }

body {
    font-family: 'Barlow', sans-serif;
    background: var(--lt-bg-0a0a0a, #0a0a0a);
    color: var(--kenya-white);
}

h1, h2, h3, h4 { font-family: 'Oswald', sans-serif; }

.pp-nav {
        background: rgba(var(--lt-paper, 10,10,10),0.97);
        border-bottom: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.06 * var(--lt-line, 1)));
        backdrop-filter: blur(16px);
        position: sticky; top: 5px; z-index: 100;
    }
    .pp-nav-inner {
        max-width: var(--site-max); margin: 0 auto; padding: 18px var(--site-pad);
        display: flex; align-items: center; justify-content: space-between;
    }
    .pp-brand { display: flex; align-items: center; gap: 12px; text-decoration: none; }
    .pp-brand-logo {
        width: 38px; height: 38px; border-radius: 9px;
        background: var(--kenya-red);
        display: flex; align-items: center; justify-content: center;
        font-family: 'Oswald', sans-serif; font-size: 14px; font-weight: 700; color: white;
        position: relative; overflow: hidden;
    }
    .pp-brand-logo::after {
        content: ''; position: absolute; top: 0; right: 0;
        width: 50%; height: 100%; background: var(--kenya-green);
    }
    .pp-brand-logo span { position: relative; z-index: 1; }
    .pp-brand-name {
        font-family: 'Oswald', sans-serif; font-size: 18px; font-weight: 700;
        color: var(--lt-fg-ffffff, white); letter-spacing: 1px;
    }
    .pp-back {
        display: inline-flex; align-items: center; gap: 8px;
        font-size: 12px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase;
        color: rgba(var(--lt-ink, 255,255,255),calc(var(--lt-text-lift, 0) + 0.35 * var(--lt-text-k, 1))); text-decoration: none;
        transition: color 0.2s;
    }
    .pp-back:hover { color: var(--green-bright); }
/* PAGE HERO */
.asp-hero {
    position: relative;
    padding: 22px var(--site-pad) 18px;
    text-align: center;
    overflow: hidden;
    border-bottom: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.06 * var(--lt-line, 1)));
}
.asp-hero::before {
    content: '';
    position: absolute; inset: 0;
    background:
        radial-gradient(ellipse 70% 80% at 20% 50%, rgba(187,0,0,0.14) 0%, transparent 60%),
        radial-gradient(ellipse 70% 80% at 80% 50%, rgba(0,102,0,0.14) 0%, transparent 60%);
    pointer-events: none;
}
.asp-hero-stripe {
    height: 4px;
    background: linear-gradient(90deg, var(--kenya-green) 33%, var(--lt-bg-1a1a1a, #1a1a1a) 33% 66%, var(--kenya-red) 66%);
}
.asp-hero-eyebrow {
    display: inline-flex; align-items: center; gap: 10px;
    border: 1px solid rgba(187,0,0,0.4);
    background: rgba(187,0,0,0.08);
    padding: 4px 12px; border-radius: 40px;
    font-size: 10px; font-weight: 700; letter-spacing: 2px;
    color: var(--lt-fg-ff6666, #ff6666); text-transform: uppercase; margin-bottom: 10px;
}
.asp-hero-eyebrow .dot {
    width: 6px; height: 6px; border-radius: 50%;
    background: var(--kenya-red);
    animation: pulse 1.6s infinite;
}
@keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:0.4;transform:scale(1.6)} }

.asp-hero h1 {
    font-size: clamp(26px, 3vw, 40px);
    font-weight: 700; line-height: 1.1;
    letter-spacing: -0.5px; margin-bottom: 6px;
}
.asp-hero h1 em {
    font-style: normal;
    background: linear-gradient(135deg, var(--green-bright), var(--kenya-green));
    -webkit-background-clip: text; -webkit-text-fill-color: transparent;
}
/* The subheading stays on one line; it is cut with an ellipsis rather than
   wrapping, so the aspirant cards start high on the page. */
.asp-hero p {
    font-size: 15px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1)));
    margin: 0 auto;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}

/* -- SEARCH FILTERS -- */
.asp-filters {
    max-width: var(--site-max);
    margin: 14px auto;
    padding: 0 var(--site-pad);
}
.asp-filter-form {
    padding: 12px 14px;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.09 * var(--lt-line, 1)));
    border-radius: 18px;
    background: var(--lt-bg-121212, #121212);
    box-shadow: 0 18px 50px rgba(0,0,0,calc(0.22 * var(--lt-shadow, 1)));
}
.asp-filter-grid {
    display: grid;
    grid-template-columns: minmax(240px, 1.6fr) repeat(3, minmax(160px, 1fr));
    gap: 10px;
}
/* Wide screens fit every filter and the buttons on a single row. */
@media (min-width: 1280px) {
    .asp-filter-form { display: flex; align-items: flex-end; gap: 10px; }
    .asp-filter-grid { flex: 1; grid-template-columns: minmax(180px, 1.5fr) repeat(6, minmax(0, 1fr)); }
    .asp-filter-actions { margin-top: 0; flex-wrap: nowrap; }
}
.asp-filter-field { min-width: 0; }
.asp-filter-field label {
    display: block;
    margin: 0 0 4px;
    color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1)));
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
}
.asp-filter-control {
    width: 100%;
    height: 40px;
    padding: 0 12px;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.1 * var(--lt-line, 1)));
    border-radius: 10px;
    outline: none;
    background: var(--lt-bg-1b1b1d, #1b1b1d);
    color: var(--kenya-white);
    font: inherit;
    font-size: 14px;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.asp-filter-control:focus {
    border-color: var(--green-bright);
    box-shadow: 0 0 0 3px rgba(0,168,107,0.12);
}
.asp-filter-control option { background: var(--lt-bg-1b1b1d, #1b1b1d); color: var(--kenya-white); }
.asp-filter-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 10px;
}
.asp-filter-button {
    min-height: 40px;
    padding: 0 18px;
    white-space: nowrap;
    border: 1px solid var(--green-bright);
    border-radius: 10px;
    background: var(--green-bright);
    color: #07110d;
    font-family: 'Oswald', sans-serif;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
    cursor: pointer;
}
.asp-filter-reset {
    display: inline-flex;
    align-items: center;
    min-height: 40px;
    padding: 0 16px;
    white-space: nowrap;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.12 * var(--lt-line, 1)));
    border-radius: 10px;
    color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.65 * var(--lt-text-k, 1)));
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
}
.asp-filter-reset:hover { border-color: var(--kenya-red); color: var(--lt-fg-ffffff, white); }

/* -- RESULTS META -- */
.results-meta {
    max-width: var(--site-max); margin: 0 auto 16px;
    padding: 0 var(--site-pad);
    display: flex; align-items: center; justify-content: space-between;
    gap: 16px;
}
.results-count {
    font-size: 13px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.35 * var(--lt-text-k, 1)));
    letter-spacing: 0.5px;
}
.results-count strong { color: var(--green-bright); font-weight: 700; }
.results-tri {
    height: 2px; flex: 1;
    background: linear-gradient(90deg, rgba(0,168,107,0.3), transparent);
}
.results-register-cta {
    flex: 0 0 auto;
    display: inline-flex; align-items: center; gap: 8px;
    border: 1px solid rgba(0,168,107,0.42);
    border-radius: 999px;
    padding: 9px 15px;
    background: rgba(0,168,107,0.1);
    color: var(--green-bright);
    font-family: 'Oswald', sans-serif;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    text-decoration: none;
    text-transform: uppercase;
    white-space: nowrap;
    transition: background 0.2s, border-color 0.2s, color 0.2s, transform 0.2s;
}
.results-register-cta:hover {
    background: var(--green-bright);
    border-color: var(--green-bright);
    color: #050505;
    transform: translateY(-1px);
}
.results-register-cta i { font-size: 11px; }
.aspirant-register-modal {
    position: fixed;
    inset: 0;
    z-index: 20000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 24px;
    background: rgba(var(--lt-paper, 0,0,0),0.76);
    backdrop-filter: blur(10px);
}
.aspirant-register-modal.is-open { display: flex; }
.aspirant-register-dialog {
    width: min(960px, 100%);
    height: min(820px, calc(100vh - 48px));
    overflow: hidden;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.14 * var(--lt-line, 1)));
    border-radius: 18px;
    background: var(--lt-bg-0a0a0a, #0a0a0a);
    box-shadow: 0 28px 80px rgba(0,0,0,calc(0.65 * var(--lt-shadow, 1)));
}
.aspirant-register-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    min-height: 54px;
    padding: 12px 16px 12px 20px;
    border-bottom: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1)));
    background: var(--lt-bg-111111, #111);
}
.aspirant-register-title {
    font-family: 'Oswald', sans-serif;
    font-size: 17px;
    font-weight: 700;
    color: var(--kenya-white);
    text-transform: uppercase;
}
.aspirant-register-close {
    width: 34px;
    height: 34px;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.12 * var(--lt-line, 1)));
    border-radius: 8px;
    background: rgba(var(--lt-ink, 255,255,255),calc(0.05 * var(--lt-tint, 1)));
    color: var(--kenya-white);
    cursor: pointer;
}
.aspirant-register-close:hover {
    border-color: rgba(0,168,107,0.45);
    color: var(--green-bright);
}
.aspirant-register-frame {
    width: 100%;
    height: calc(100% - 54px);
    border: 0;
    background: var(--lt-bg-0a0a0a, #0a0a0a);
}

/* GRID */
/* 3 aspirant cards per row beside the sticky video rail, matching the
   public news page. The 70/30 split comes from the shared rail layer. */
.asp-rail-wrap {
    max-width: var(--site-max); margin: 0 auto;
    padding: 0 var(--site-pad) 80px;
}
/* The listing blocks bring their own 1280 max-width and 32px padding, which
   would fight the rail layout, so drop them when nested in the rail wrap. */
.asp-rail-wrap .county-aspirant-groups,
.asp-rail-wrap .asp-grid { max-width:none; margin:0; padding:0; }
.asp-grid {
    max-width: var(--site-max); margin: 0 auto;
    padding: 0 var(--site-pad) 80px;
    display: grid;
    /* Wider screens add columns instead of stretching each card. */
    grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
    gap: 18px;
}

.location-card-grid {
    max-width: var(--site-max); margin: 0 auto;
    padding: 0 var(--site-pad) 80px;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 28px;
}
.location-card {
    position: relative;
    min-height: 220px;
    border-radius: 18px;
    overflow: hidden;
    display: block;
    background: var(--lt-bg-141414, #141414);
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1)));
    text-decoration: none;
    box-shadow: 0 24px 60px rgba(0,0,0,calc(0.35 * var(--lt-shadow, 1)));
}
.location-card img {
    position: absolute; inset: 0;
    width: 100%; height: 100%;
    object-fit: cover;
    transition: transform 0.45s ease;
}
.location-card:hover img { transform: scale(1.05); }
.location-card::after {
    content: '';
    position: absolute; inset: 0;
    background: linear-gradient(180deg, rgba(0,0,0,0.06), rgba(0,0,0,0.28));
}
.location-card-label {
    position: absolute; top: 24px; left: 24px; z-index: 2;
    background: #fff;
    color: #050505;
    border-radius: 10px;
    padding: 14px 34px;
    font-size: 24px;
    font-weight: 600;
    line-height: 1;
    box-shadow: 0 18px 32px rgba(0,0,0,calc(0.18 * var(--lt-shadow, 1)));
}
.location-card-meta {
    position: absolute; left: 24px; bottom: 18px; z-index: 2;
    color: var(--lt-fg-ffffff, #fff);
    background: rgba(var(--lt-paper, 0,0,0),0.5);
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.16 * var(--lt-line, 1)));
    border-radius: 999px;
    padding: 8px 13px;
    font-size: 13px;
    backdrop-filter: blur(8px);
}
.location-card-placeholder {
    position: absolute; inset: 0;
    display: flex; align-items: center; justify-content: center;
    background: linear-gradient(135deg, rgba(0,102,0,0.95), rgba(187,0,0,0.9));
    color: rgba(255,255,255,0.24);
    font-family: 'Oswald', sans-serif;
    font-size: 72px;
    font-weight: 800;
}
.county-navigation {
    max-width: var(--site-max);
    margin: 0 auto;
    padding: 0 var(--site-pad) 80px;
}
.county-navigation-head {
    padding-top: 32px;
    margin-bottom: 24px;
    border-top: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1)));
}
.county-navigation-head h2 {
    margin: 0;
    color: var(--kenya-white);
    font-size: 34px;
}
.county-navigation-head p {
    margin: 8px 0 0;
    color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1)));
}
.county-navigation .location-card-grid {
    max-width: none;
    padding: 0;
}
/* CANDIDATE CARD */
.county-aspirant-groups {
    max-width: var(--site-max); margin: 0 auto;
    padding: 0 var(--site-pad) 80px;
    display: grid;
    grid-template-columns: 1fr;
    gap: 36px;
}
.county-aspirant-section {
    background: rgba(var(--lt-paper, 20,20,20),0.78);
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1)));
    border-radius: 24px;
    overflow: hidden;
}
.county-aspirant-head {
    display: flex; align-items: center; justify-content: space-between;
    gap: 16px;
    padding: 24px 28px;
    border-bottom: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1)));
}
.county-aspirant-title {
    font-family: 'Oswald', sans-serif;
    color: var(--kenya-white);
    font-size: 32px;
    font-weight: 800;
    line-height: 1;
    scroll-margin-top: 7.5rem;
}
.county-aspirant-meta {
    margin-top: 8px;
    color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.42 * var(--lt-text-k, 1)));
    font-size: 13px;
}
.county-aspirant-link {
    display: inline-flex; align-items: center; gap: 8px;
    color: var(--green-bright);
    text-decoration: none;
    font-family: 'Oswald', sans-serif;
    font-size: 14px;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    white-space: nowrap;
}
.county-aspirant-link:hover { color: var(--kenya-white); }
.county-aspirant-grid {
    padding: 24px 28px 28px;
    display: grid;
    /* Wider screens add columns instead of stretching each card. */
    grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
    gap: 18px;
}
.county-aspirant-grid .asp-card-photo { height: auto; }
.county-aspirant-grid .asp-card-body { padding: 16px; }
.county-aspirant-grid .asp-card-name { font-size: 20px; }
.county-aspirant-grid .asp-card-action { padding: 10px 12px; }
.county-aspirant-section > .asp-pagination { padding: 0 28px 28px; }
.asp-card {
    background: var(--lt-bg-141414, #141414);
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.07 * var(--lt-line, 1)));
    border-radius: 20px;
    overflow: hidden;
    position: relative;
    transition: border-color 0.3s, transform 0.3s, box-shadow 0.3s;
    display: flex; flex-direction: column;
}
/* The whole card links to the profile. */
a.asp-card { display: flex; flex-direction: column; color: inherit; text-decoration: none; cursor: pointer; }
a.asp-card:focus-visible { outline: 2px solid #00A86B; outline-offset: 3px; }

.asp-card:hover {
    border-color: rgba(0,168,107,0.35);
    transform: translateY(-4px);
    box-shadow: 0 24px 60px rgba(0,0,0,calc(0.5 * var(--lt-shadow, 1))), 0 0 0 1px rgba(0,168,107,0.15);
}

/* Photo area */
.asp-card-photo {
    position: relative; height: auto; aspect-ratio: 4 / 3; overflow: hidden;
}
.asp-card-photo img {
    width: 100%; height: 100%;
    object-fit: cover; object-position: top center;
    transition: transform 0.5s ease;
}
.asp-card:hover .asp-card-photo img { transform: scale(1.05); }

.asp-card-photo-placeholder {
    width: 100%; height: 100%;
    background: linear-gradient(135deg, rgba(187,0,0,0.2) 0%, rgba(0,102,0,0.2) 100%);
    display: flex; flex-direction: column;
    align-items: center; justify-content: center; gap: 8px;
}
.asp-card-photo-placeholder .initials {
    font-family: 'Oswald', sans-serif;
    font-size: 52px; font-weight: 700;
    color: rgba(var(--lt-ink, 255,255,255),calc(var(--lt-text-lift, 0) + 0.12 * var(--lt-text-k, 1)));
    line-height: 1;
}

/* Gradient overlay on photo */
.asp-card-photo-overlay {
    position: absolute; inset: 0;
    pointer-events: none;
    background: linear-gradient(to top, rgba(20,20,20,.32) 0%, transparent 30%);
}

/* Position badge on photo */
.asp-card-position-badge {
    position: absolute; top: 14px; left: 14px;
    background: rgba(var(--lt-paper, 0,0,0),0.65);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.1 * var(--lt-line, 1)));
    border-radius: 8px;
    padding: 5px 12px;
    font-size: 11px; font-weight: 700;
    letter-spacing: 1px; text-transform: uppercase;
    color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.7 * var(--lt-text-k, 1)));
}

/* County flag tag on photo */
.asp-card-county-tag {
    position: absolute; bottom: 14px; right: 14px;
    display: flex; align-items: center; gap: 6px;
    background: rgba(var(--lt-paper, 0,0,0),0.6);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(0,168,107,0.25);
    border-radius: 6px;
    padding: 4px 10px;
    font-size: 11px; color: var(--green-bright); font-weight: 600;
}

/* Card body */
.asp-card-body {
    padding: 16px;
    flex: 1; display: flex; flex-direction: column;
}
.asp-card-name {
    font-family: 'Oswald', sans-serif;
    font-size: 20px; font-weight: 700;
    line-height: 1.1; margin-bottom: 4px;
    color: var(--kenya-white);
}
.asp-card-party {
    display: flex; align-items: center; gap: 7px;
    min-height: 20px; margin: 5px 0 7px;
    color: var(--green-bright); font-size: 12px; font-weight: 700;
}
.asp-card-party i { font-size: 10px; opacity: .8; }
.asp-card-views {
    display: flex; align-items: center; gap: 6px;
    margin: 0 0 8px;
    color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.45 * var(--lt-text-k, 1))); font-size: 12px;
}
.asp-card-views i { font-size: 10px; }
.asp-card-nick {
    font-size: 13px; color: rgba(0,168,107,0.8);
    font-style: italic; margin-bottom: 10px;
}
.asp-card-location {
    display: flex; align-items: center; gap: 6px;
    font-size: 12px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.35 * var(--lt-text-k, 1)));
    margin-bottom: 12px;
}
.asp-card-location i { font-size: 10px; }

/* Bottom accent line */
.asp-card-divider {
    height: 1px;
    background: linear-gradient(90deg, rgba(0,168,107,0.2), rgba(187,0,0,0.2), transparent);
    margin-bottom: 12px;
}

.asp-card-action {
    display: flex; align-items: center; justify-content: space-between;
    padding: 10px 12px;
    background: rgba(var(--lt-ink, 255,255,255),calc(0.03 * var(--lt-tint, 1)));
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.07 * var(--lt-line, 1)));
    border-radius: 10px;
    text-decoration: none;
    transition: background 0.2s, border-color 0.2s;
    margin-top: auto;
}
.asp-card-action:hover {
    background: rgba(0,168,107,0.08);
    border-color: rgba(0,168,107,0.3);
}
.asp-card-action-text {
    font-family: 'Oswald', sans-serif;
    font-size: 13px; font-weight: 600;
    letter-spacing: 1px; text-transform: uppercase;
    color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.7 * var(--lt-text-k, 1)));
}
.asp-card-action:hover .asp-card-action-text { color: var(--green-bright); }
.asp-card-action-arrow {
    width: 28px; height: 28px;
    background: var(--kenya-red);
    border-radius: 6px;
    display: flex; align-items: center; justify-content: center;
    font-size: 11px; color: white;
    transition: background 0.2s, transform 0.2s;
}
.asp-card:hover .asp-card-action-arrow {
    background: var(--green-bright);
    transform: translateX(2px);
}

/* EMPTY STATE */
.asp-empty {
    grid-column: 1 / -1;
    text-align: center; padding: 80px 20px;
}
.asp-empty-icon {
    font-size: 56px; margin-bottom: 20px; opacity: 0.3;
}
.asp-empty h3 {
    font-family: 'Oswald', sans-serif;
    font-size: 28px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.4 * var(--lt-text-k, 1)));
    margin-bottom: 8px;
}
.asp-empty p { font-size: 15px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.2 * var(--lt-text-k, 1))); }

/* PAGINATION */
.asp-pagination {
    max-width: var(--site-max); margin: 0 auto;
    padding: 0 var(--site-pad) 80px;
}
.asp-pagination .pagination {
    display: flex; justify-content: center;
    gap: 8px; list-style: none; flex-wrap: wrap;
}
.asp-pagination .page-item .page-link {
    display: flex; align-items: center; justify-content: center;
    width: 40px; height: 40px;
    background: var(--lt-bg-161616, #161616);
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1)));
    border-radius: 10px;
    color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1)));
    font-size: 14px; text-decoration: none;
    transition: all 0.2s;
}
.asp-pagination .page-item.active .page-link {
    background: var(--kenya-red);
    border-color: var(--kenya-red);
    color: white;
}
.asp-pagination .page-item .page-link:hover:not(.active) {
    border-color: var(--green-bright);
    color: var(--green-bright);
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .asp-hero p { white-space: normal; font-size: 14px; }
    .asp-filters { padding: 0 16px; }
    .asp-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .asp-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); padding: 0 16px 60px; }
    .location-card-grid { padding: 0 16px 60px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .county-navigation { padding: 0 16px 60px; }
    .location-card { min-height: 190px; }
    .location-card-label { font-size: 20px; padding: 12px 26px; }
    .county-aspirant-groups { padding: 0 16px 60px; }
    .county-aspirant-head { padding: 20px; }
    .county-aspirant-grid { padding: 20px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .results-meta { padding: 0 16px; align-items: flex-start; flex-wrap: wrap; }
    .results-tri { order: 3; flex-basis: 100%; }
}
@media (max-width: 480px) {
    /* Phones: two compact columns without labels (each control names itself),
       so the first aspirants show without scrolling past the filters. */
    .asp-filter-form { padding: 10px; }
    .asp-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    .asp-filter-field:first-child { grid-column: 1 / -1; }
    .asp-filter-field label { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    .asp-filter-control { height: 38px; font-size: 13px; padding: 0 10px; }
    .asp-hero { padding: 16px 12px 14px; }
    .asp-filter-actions { justify-content: stretch; }
    .asp-filter-button, .asp-filter-reset { flex: 1; justify-content: center; }
    .asp-grid { grid-template-columns: 1fr; }
    .location-card-grid { grid-template-columns: 1fr; }
    .county-aspirant-grid { grid-template-columns: 1fr; }
}
</style>

<!-- HERO -->
    <div class="asp-hero-stripe"></div>
    @include('components.frontend-nav')
<div class="asp-hero">
    
    <div class="asp-hero-eyebrow"><span class="dot"></span> General Election 2027</div>
    <h1>{{ $aspirantSeo['heading'] }}</h1>
    <p>{{ $aspirantSeo['description'] }}</p>
</div>

@php
    $isScopedAspirantPage = request()->filled('position')
        || request()->filled('bloc')
        || request()->filled('county')
        || request()->filled('constituency')
        || request()->filled('ward');
    $showAspirantFilters = ! $isScopedAspirantPage;

    // Active filters, so a location link keeps the visitor's position and area.
    $activeFilters = array_filter(
        request()->only(['position', 'political_party', 'country', 'county', 'constituency', 'ward', 'bloc']),
        fn ($value) => $value !== null && $value !== '',
    );
@endphp

<!-- SEARCH FILTERS: only the All Aspirants journey -->
@if($showAspirantFilters)
<div class="asp-filters">
    <form method="GET" action="{{ route('aspirants.public') }}" class="asp-filter-form">
        @if(request('bloc'))
            <input type="hidden" name="bloc" value="{{ request('bloc') }}">
        @endif
        <div class="asp-filter-grid">
            <div class="asp-filter-field">
                <label for="aspirant-search">Search aspirant</label>
                <input id="aspirant-search" class="asp-filter-control" type="search" name="search"
                       value="{{ request('search', request('candidate')) }}" placeholder="Name, nickname or keyword">
            </div>
            <div class="asp-filter-field">
                <label for="aspirant-position">Position</label>
                <select id="aspirant-position" class="asp-filter-control" name="position">
                    <option value="">All positions</option>
                    @foreach($positions as $position)
                        <option value="{{ $position->id }}" @selected((string) request('position') === (string) $position->id)>
                            {{ $position->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="asp-filter-field">
                <label for="aspirant-party">Political party</label>
                <select id="aspirant-party" class="asp-filter-control" name="political_party">
                    <option value="">All parties</option>
                    @foreach($politicalParties as $party)
                        <option value="{{ $party->id }}" @selected((string) request('political_party') === (string) $party->id)>
                            {{ $party->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="asp-filter-field">
                <label for="aspirant-county">County</label>
                <select id="aspirant-county" class="asp-filter-control" name="county">
                    <option value="">All counties</option>
                    @foreach($counties as $county)
                        <option value="{{ $county }}" @selected(request('county') === $county)>{{ $county }}</option>
                    @endforeach
                </select>
            </div>
            <div class="asp-filter-field">
                <label for="aspirant-constituency">Constituency</label>
                <select id="aspirant-constituency" class="asp-filter-control" name="constituency">
                    <option value="">All constituencies</option>
                    @foreach($constituencies as $constituency)
                        <option value="{{ $constituency }}" @selected(request('constituency') === $constituency)>{{ $constituency }}</option>
                    @endforeach
                </select>
            </div>
            <div class="asp-filter-field">
                <label for="aspirant-ward">Ward</label>
                <select id="aspirant-ward" class="asp-filter-control" name="ward">
                    <option value="">All wards</option>
                    @foreach($wards as $ward)
                        <option value="{{ $ward }}" @selected(request('ward') === $ward)>{{ $ward }}</option>
                    @endforeach
                </select>
            </div>
            <div class="asp-filter-field">
                <label for="aspirant-country">Country</label>
                <select id="aspirant-country" class="asp-filter-control" name="country">
                    <option value="">All countries</option>
                    @foreach($countries as $country)
                        <option value="{{ $country }}" @selected(request('country') === $country)>{{ $country }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="asp-filter-actions">
            <a class="asp-filter-reset" href="{{ route('aspirants.public') }}">Clear filters</a>
            <button class="asp-filter-button" type="submit"><i class="fas fa-search"></i> Find aspirants</button>
        </div>
    </form>
</div>
@endif

<!-- RESULTS META -->
<div class="results-meta">
    <div class="results-count">
        @if($showPositionGroups ?? false)
            Showing <strong>{{ number_format($positionGroups->sum('total')) }}</strong> aspirants across
            <strong>{{ $positionGroups->count() }}</strong> position{{ $positionGroups->count() !== 1 ? 's' : '' }}
        @elseif($showLocationGroups ?? false)
            Showing <strong>{{ count($locationGroups) }}</strong> {{ $locationGroupLabel }}
            @if(request('bloc'))
                in selected region
            @endif
        @elseif($showAspirantGroups ?? false)
            Showing <strong>{{ count($aspirantGroups) }}</strong> section{{ count($aspirantGroups) != 1 ? 's' : '' }} grouped by location
        @else
            Showing <strong>{{ $candidates->total() }}</strong> aspirant{{ $candidates->total() != 1 ? 's' : '' }}
        @endif
        @if(request('candidate') ?: request('search'))
            matching <strong>{{ request('candidate') ?: request('search') }}</strong>
        @endif
        @if(request('position'))
            for selected position
        @endif
        @if(request('political_party'))
            @php($selectedParty = $politicalParties->firstWhere('id', (int) request('political_party')))
            with <strong>{{ $selectedParty?->name ?? 'selected party' }}</strong>
        @endif
        @if(request('country'))
            in <strong>{{ request('country') }}</strong>
        @endif
        @if(request('county'))
            in <strong>{{ request('county') }}</strong>
        @elseif(request('bloc') && !($showCountyGroups ?? false))
            grouped by county
        @endif
        @if(request('constituency'))
            / <strong>{{ request('constituency') }}</strong>
        @endif
        @if(request('ward'))
            / <strong>{{ request('ward') }}</strong>
        @endif
    </div>
    <div class="results-tri"></div>
    <a href="{{ route('aspirants.register') }}" class="results-register-cta" data-aspirant-register-popup>
        Submit Aspirant <i class="fas fa-user-plus"></i>
    </a>
</div>

<!-- GRID + VIDEO RAIL -->
<div class="asp-rail-wrap">
<x-video-rail-layout>
@if($showPositionGroups ?? false)
    <div class="county-aspirant-groups">
        @forelse($positionGroups as $group)
            <section class="county-aspirant-section" aria-labelledby="position-{{ $group['position']->id }}">
                <div class="county-aspirant-head">
                    <div>
                        <div class="county-aspirant-title" id="position-{{ $group['position']->id }}">{{ $group['label'] }}</div>
                        <div class="county-aspirant-meta">
                            {{ number_format($group['total']) }} aspirant{{ $group['total'] !== 1 ? 's' : '' }}
                            &middot; showing {{ $group['candidates']->firstItem() ?? 0 }}&ndash;{{ $group['candidates']->lastItem() ?? 0 }}
                        </div>
                    </div>
                </div>
                <div class="county-aspirant-grid">
                    @foreach($group['candidates'] as $candidate)
                        @include('aspirants.public._card', ['candidate' => $candidate])
                    @endforeach
                </div>
                @if($group['candidates']->hasPages())
                    <div class="asp-pagination">
                        {{ $group['candidates']->links() }}
                    </div>
                @endif
            </section>
        @empty
            <div class="asp-empty">
                <div class="asp-empty-icon"></div>
                <h3>No aspirants found</h3>
                <p>Approved aspirants will appear here grouped by position.</p>
            </div>
        @endforelse
    </div>
@elseif($showLocationGroups ?? false)
    <div class="location-card-grid">
        @forelse($locationGroups as $group)
            <a href="{{ \App\Support\AspirantUrl::for(array_merge($activeFilters, [$group['filter_key'] => $group['filter_value']])) }}" class="location-card">
                @if(!empty($group['image_url']))
                    <img src="{{ $group['image_url'] }}" alt="{{ $group['label'] }}">
                @else
                    <div class="location-card-placeholder">{{ substr($group['label'], 0, 1) }}</div>
                @endif
                <span class="location-card-label">{{ $group['label'] }}</span>
                <span class="location-card-meta">{{ $group['total'] }} aspirant{{ $group['total'] != 1 ? 's' : '' }}</span>
            </a>
        @empty
            <div class="asp-empty">
                <div class="asp-empty-icon"></div>
                <h3>No {{ $locationGroupLabel }} found</h3>
                <p>Try another region or check back soon.</p>
            </div>
        @endforelse
    </div>
@elseif($showAspirantGroups ?? false)
    <div class="county-aspirant-groups">
        @forelse($aspirantGroups as $group)
            <section class="county-aspirant-section">
                <div class="county-aspirant-head">
                    <div>
                        <div class="county-aspirant-title">{{ $group['label'] }}</div>
                        <div class="county-aspirant-meta">{{ $group['total'] }} aspirant{{ $group['total'] != 1 ? 's' : '' }}</div>
                    </div>
                    <a href="{{ \App\Support\AspirantUrl::for(array_merge($activeFilters, [$group['filter_key'] => $group['filter_value']])) }}" class="county-aspirant-link">
                        View all <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <div class="county-aspirant-grid">
                    @foreach($group['candidates'] as $candidate)
                        @include('aspirants.public._card', ['candidate' => $candidate])
                    @endforeach
                </div>
            </section>
        @empty
            <div class="asp-empty">
                <div class="asp-empty-icon"></div>
                <h3>No aspirants found</h3>
                <p>Try another county or check back soon.</p>
            </div>
        @endforelse
    </div>
@else
    <div class="asp-grid">
        @forelse($candidates as $candidate)
            @include('aspirants.public._card', ['candidate' => $candidate])
        @empty
            <div class="asp-empty">
                <div class="asp-empty-icon"></div>
                <h3>No aspirants found</h3>
                <p>No aspirants found. Check back soon.</p>
            </div>
        @endforelse
    </div>

    <!-- PAGINATION -->
    @if($candidates->hasPages())
        <div class="asp-pagination">
            {{ $candidates->links() }}
        </div>
    @endif
@endif

{{-- Pages and links stay under the aspirants they belong to, as on the county and poll pages. --}}
@if(($nationalLinks ?? collect())->isNotEmpty())
    @include('components.pages-links-list', [
        'resourceLinks' => $nationalLinks,
        'pagesLinksTitle' => 'National pages & links',
    ])
@endif
</x-video-rail-layout>
</div>

@include('aspirants.public._county-navigation', [
    'countyNavigation' => $countyNavigation,
    'positions' => $positions,
])

@endsection
