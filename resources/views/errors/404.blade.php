@extends('layouts.landing')

@section('title', 'Page Not Found | My Leader Kenya')

@section('content')

<style>
    @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;600;700&family=Barlow:ital,wght@0,400;0,500;0,600;1,400&display=swap');

    :root {
        --kenya-green:  #006600;
        --kenya-red:    #BB0000;
        --kenya-black:  var(--lt-pg-0a0a0a, #0a0a0a);
        --kenya-white:  var(--lt-fg-f5f5f0, #F5F5F0);
        --green-bright: #00A86B;
        --gold:         #D4AF37;
        --gold-dim:     #a88a20;
    }

    .nf-page {
        font-family: 'Barlow', sans-serif;
        background: var(--kenya-black);
        color: var(--kenya-white);
        min-height: 100vh;
        position: relative;
        overflow: hidden;
    }

    .nf-page::before {
        content: '';
        position: fixed; inset: 0; pointer-events: none; z-index: 0;
        background:
            radial-gradient(ellipse 55% 50% at 95% 10%, rgba(187,0,0,0.07) 0%, transparent 60%),
            radial-gradient(ellipse 45% 40% at 5%  90%, rgba(0,102,0,0.07) 0%, transparent 60%),
            radial-gradient(ellipse 30% 25% at 50% 50%, rgba(212,175,55,0.03) 0%, transparent 60%);
    }

    .nf-flag-stripe {
        height: 5px;
        background: linear-gradient(90deg,
            var(--kenya-black) 0% 33.3%,
            var(--kenya-red)   33.3% 66.6%,
            var(--kenya-green) 66.6% 100%
        );
    }

    .nf-main {
        position: relative; z-index: 1;
        max-width: 1100px; margin: 0 auto; padding: 100px 32px 90px;
        text-align: center;
    }

    .nf-eyebrow {
        display: inline-flex; align-items: center; gap: 10px;
        border: 1px solid rgba(212,175,55,0.35);
        background: rgba(212,175,55,0.07);
        padding: 7px 18px; border-radius: 40px;
        font-size: 10px; font-weight: 700; letter-spacing: 3px; text-transform: uppercase;
        color: var(--gold); margin-bottom: 24px;
    }

    .nf-code {
        font-family: 'Oswald', sans-serif;
        font-size: clamp(96px, 18vw, 200px);
        font-weight: 700; line-height: 0.9; letter-spacing: -4px;
        background: linear-gradient(135deg, var(--gold), var(--gold-dim));
        -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .nf-title {
        font-family: 'Oswald', sans-serif;
        font-size: clamp(28px, 4vw, 44px);
        font-weight: 700; letter-spacing: -0.5px; color: var(--kenya-white);
        margin: 18px 0 16px;
    }

    .nf-copy {
        max-width: 600px; margin: 0 auto;
        font-size: 16px; line-height: 1.75; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.58 * var(--lt-text-k, 1)));
    }

    .nf-rule {
        height: 3px; border-radius: 2px; max-width: 420px; margin: 40px auto 0;
        background: linear-gradient(90deg,
            var(--kenya-red)   0%   30%,
            var(--kenya-black) 30%  50%,
            var(--kenya-green) 50%  70%,
            var(--gold)        70% 100%
        );
        opacity: 0.7;
    }

    .nf-actions {
        display: flex; flex-wrap: wrap; justify-content: center; gap: 12px;
        margin-top: 36px;
    }
    .nf-btn {
        display: inline-flex; align-items: center; gap: 9px;
        min-height: 46px; padding: 12px 26px; border-radius: 10px;
        font-family: 'Oswald', sans-serif; font-size: 13px; font-weight: 700;
        letter-spacing: 1.5px; text-transform: uppercase; text-decoration: none;
        transition: all 0.2s;
    }
    .nf-btn.primary {
        background: var(--kenya-red); color: #fff;
        border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.12 * var(--lt-line, 1)));
    }
    .nf-btn.primary:hover { background: #d40000; transform: translateY(-1px); }
    .nf-btn.ghost {
        background: rgba(var(--lt-ink, 255,255,255),calc(0.03 * var(--lt-tint, 1))); color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.7 * var(--lt-text-k, 1)));
        border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.1 * var(--lt-line, 1)));
    }
    .nf-btn.ghost:hover { color: var(--green-bright); border-color: rgba(0,168,107,0.4); }

    .nf-links {
        position: relative; z-index: 1;
        max-width: 1100px; margin: 0 auto; padding: 0 32px 90px;
    }
    .nf-links-inner {
        background: var(--lt-bg-111111, #111); border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.07 * var(--lt-line, 1)));
        border-radius: 20px; padding: 32px 40px;
    }
    .nf-links-label {
        font-size: 9px; font-weight: 700; letter-spacing: 3px; text-transform: uppercase;
        color: rgba(var(--lt-ink, 255,255,255),calc(var(--lt-text-lift, 0) + 0.25 * var(--lt-text-k, 1))); margin-bottom: 18px;
    }
    .nf-links-grid {
        display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px;
    }
    .nf-link {
        display: flex; align-items: center; gap: 10px;
        padding: 12px 14px; border-radius: 10px;
        border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.06 * var(--lt-line, 1)));
        font-size: 14px; font-weight: 500; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.6 * var(--lt-text-k, 1)));
        text-decoration: none; transition: all 0.2s;
    }
    .nf-link i { color: var(--gold); font-size: 13px; }
    .nf-link:hover {
        color: var(--kenya-white);
        background: rgba(var(--lt-ink, 255,255,255),calc(0.04 * var(--lt-tint, 1)));
        border-color: rgba(212,175,55,0.3);
    }

    .nf-footer {
        border-top: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.05 * var(--lt-line, 1)));
        background: var(--lt-bg-080808, #080808); padding: 40px 32px;
        text-align: center; position: relative; z-index: 1;
    }
    .nf-footer p { font-size: 12px; color: rgba(var(--lt-ink, 255,255,255),calc(var(--lt-text-lift, 0) + 0.18 * var(--lt-text-k, 1))); }

    @media (max-width: 768px) {
        .nf-main { padding: 70px 24px 60px; }
        .nf-links { padding: 0 24px 70px; }
        .nf-links-inner { padding: 26px 22px; }
        .nf-links-grid { grid-template-columns: 1fr 1fr; }
    }
</style>

<div class="nf-flag-stripe"></div>

<div class="nf-page">
    @include('components.frontend-nav')

    <main class="nf-main">
        <div class="nf-eyebrow">
            <i class="fas fa-triangle-exclamation"></i>
            Error 404
        </div>

        <div class="nf-code">404</div>
        <h1 class="nf-title">This page could not be found</h1>
        <p class="nf-copy">
            The link may be old, broken, or the page may have moved.
            Check the address, or use the links below to continue.
        </p>

        <div class="nf-actions">
            <a class="nf-btn primary" href="{{ route('landing') }}">
                <i class="fas fa-house"></i> Back to home
            </a>
            <a class="nf-btn ghost" href="{{ route('aspirants.public') }}">
                <i class="fas fa-user-tie"></i> Browse aspirants
            </a>
        </div>

        <div class="nf-rule"></div>
    </main>

    <section class="nf-links">
        <div class="nf-links-inner">
            <div class="nf-links-label">Popular pages</div>
            <div class="nf-links-grid">
                <a class="nf-link" href="{{ route('aspirants.public') }}">
                    <i class="fas fa-users"></i> Aspirants
                </a>
                <a class="nf-link" href="{{ route('counties.public') }}">
                    <i class="fas fa-map-location-dot"></i> Counties
                </a>
                <a class="nf-link" href="{{ route('news.public') }}">
                    <i class="fas fa-newspaper"></i> News
                </a>
                <a class="nf-link" href="{{ route('polls.public') }}">
                    <i class="fas fa-chart-simple"></i> Polls
                </a>
            </div>
        </div>
    </section>

    <footer class="nf-footer">
        <p>&copy; {{ date('Y') }} My Leader Kenya. All rights reserved.</p>
    </footer>
</div>

<div class="nf-flag-stripe"></div>

@endsection
