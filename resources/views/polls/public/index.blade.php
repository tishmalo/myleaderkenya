@extends('layouts.landing')
@section('title', 'Polls - My Leader Kenya')
@section('meta_description', 'Vote in My Leader Kenya polls and see how your county and country are shaping up ahead of elections.')

@section('content')
<div class="flag-stripe"></div>
@include('components.frontend-nav')

<main class="polls-public-shell">
    <section class="polls-public-hero">
        <div class="section-inner">
            <div class="section-header">
                <div class="section-label">Polls</div>
                <h1 class="section-title">Have your say</h1>
                <p class="section-sub">Vote in live polls for your area and share them with your community.</p>
            </div>
        </div>
    </section>

    @if($needsLocationPrompt ?? false)
        <section class="poll-location-prompt">
            <div class="section-inner">
                <div class="location-nudge">
                    Tell us where you vote to see polls for your area.
                    <a href="{{ route('account.profile.edit') }}" class="location-nudge-link">Set your location</a>
                </div>
            </div>
        </section>
    @endif

    @forelse($polls as $poll)
        @include('landing.partials.poll', ['poll' => $poll])
    @empty
        <section class="polls-public-empty">
            <div class="section-inner">
                <div class="empty-card">
                    <h2 class="empty-title">No polls just yet</h2>
                    <p class="empty-text">Check back soon as we add more polls for your county, constituency and the country.</p>
                    <a class="btn-hero-primary" href="{{ route('landing') }}">
                        <i class="fas fa-home"></i> Back to home
                    </a>
                </div>
            </div>
        </section>
    @endforelse
</main>

<footer>
    <div class="footer-logo">MY LEADER KENYA</div>
    <p class="footer-copy">&copy; {{ date('Y') }} My Leader Kenya. All rights reserved.</p>
    <div class="footer-links">
        <a href="{{ route('privacy') }}">Privacy Policy</a>
        <a href="{{ route('about.public') }}">About Us</a>
        <a href="#">Terms of Service</a>
        <a href="#">Contact Us</a>
    </div>
</footer>
<div class="flag-stripe"></div>
@endsection

@push('styles')
    @vite('resources/css/views/landing.css')
<style>
.polls-public-shell { background:var(--lt-bg-050505, #050505); color:var(--lt-fg-ffffff, #fff); }
/* Kept compact on purpose: the polls themselves are the point of the page, so
   the introduction is a short banner rather than a full-height hero. */
.polls-public-hero { padding: clamp(16px,3vw,30px) 0 0; }
.polls-public-hero .section-header { margin-bottom: 20px; }
.polls-public-hero .section-title { font-size: clamp(28px,3.4vw,40px); }
.polls-public-hero .section-sub { font-size: 15px; margin-top: 8px; }
.polls-public-shell .poll-section { padding-top: 34px; }
.polls-public-empty { padding: clamp(30px,6vw,60px) 0 clamp(60px,10vw,110px); }
.empty-card { border:1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1))); border-radius:16px; background:radial-gradient(1200px 400px at 50% 0, rgba(5,150,105,0.18), transparent); padding: clamp(28px,6vw,56px); text-align:center; display:flex; flex-direction:column; align-items:center; gap:12px; }
.empty-title { margin:0; font-size:clamp(24px,4vw,36px); font-weight:800; }
.empty-text { margin:0; color:var(--lt-fg-a1a1aa, #a1a1aa); max-width:520px; }
</style>
@endpush

@push('scripts')
    <script>
    document.querySelectorAll('[data-poll-copy-link]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var url = btn.getAttribute('data-poll-copy-link');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function () {
                    var old = btn.innerHTML;
                    btn.innerHTML = '<i class="fas fa-check" aria-hidden="true"></i> Link copied';
                    window.setTimeout(function () { btn.innerHTML = old; }, 2000);
                });
            } else {
                window.prompt('Copy this poll link:', url);
            }
        });
    });
    </script>
@endpush
