@extends('layouts.landing')

@section('title', 'Counties - My Leader Kenya')
@section('meta_description', 'Browse all Kenyan counties and meet the aspirants running in each one.')

@section('content')
@include('components.aspirant-card-styles')
<div class="county-directory">
    <div class="flag-stripe"></div>
    @include('components.frontend-nav')

    <header class="county-directory-hero">
        <p class="county-directory-kicker">Voter</p>
        <h1 class="county-directory-title">Counties</h1>
        <p class="county-directory-sub">Pick a county to see everyone running there, from Governor to MCA.</p>
    </header>

    <main class="county-directory-shell">
        <div class="county-card-grid">
            @forelse($counties as $county)
                <a href="{{ route('county.show', $county) }}" class="county-card">
                    @if(!empty($county->image))
                        <img src="{{ Storage::url($county->image) }}" alt="{{ $county->name }}">
                    @else
                        <div class="county-card-placeholder">{{ substr($county->name, 0, 1) }}</div>
                    @endif
                    <span class="county-card-caption">
                        <span class="county-card-label">{{ $county->name }}</span>
                        <span class="county-card-meta">{{ $county->approved_aspirant_count }} aspirant{{ $county->approved_aspirant_count !== 1 ? 's' : '' }}</span>
                    </span>
                </a>
            @empty
                <div class="county-directory-empty">
                    <p>No counties have been added yet.</p>
                </div>
            @endforelse
        </div>
    </main>
</div>

<style>
    .county-directory { min-height: 100vh; background: var(--lt-bg-0a0a0a, #0a0a0a); color: var(--lt-fg-f5f5f0, #f5f5f0); }
    .county-directory-hero { max-width: var(--site-max); margin: 0 auto; padding: 56px var(--site-pad) 10px; }
    .county-directory-kicker { margin: 0; color: var(--lt-fg-34d399, #34d399); font-size: 11px; font-weight: 900; letter-spacing: .2em; text-transform: uppercase; }
    .county-directory-title { margin: 8px 0 0; font-size: clamp(30px, 5vw, 46px); font-weight: 800; }
    .county-directory-sub { margin: 10px 0 0; color: var(--lt-fg-a1a1aa, #a1a1aa); font-size: 15px; }
    .county-directory-shell { max-width: var(--site-max); margin: 0 auto; padding: 26px var(--site-pad) 80px; }
    .county-card-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 22px; }
    .county-card { position: relative; min-height: 200px; border-radius: 18px; overflow: hidden; display: block; background: var(--lt-bg-141414, #141414); border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1))); text-decoration: none; box-shadow: 0 24px 60px rgba(0,0,0,calc(0.35 * var(--lt-shadow, 1))); }
    .county-card img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .45s ease; }
    .county-card:hover img { transform: scale(1.05); }
    /* The name and count sit on the photo, so the shade stays dark and the text white in both themes. */
    .county-card::after { content: ''; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,0) 35%, rgba(0,0,0,.45) 62%, rgba(0,0,0,.82) 100%); }
    .county-card-placeholder { position: absolute; inset: 0; display: grid; place-items: center; padding-bottom: 40px; font-size: 64px; font-weight: 800; color: rgba(255,255,255,.22); background: linear-gradient(135deg, #5c1010, #123d1f); }
    /* A small dark panel that hugs the name and count, so they read on any photo in both themes. */
    .county-card-caption { position: absolute; left: 14px; bottom: 14px; z-index: 1; display: flex; flex-direction: column; align-items: flex-start; gap: 2px; width: max-content; max-width: calc(100% - 28px); padding: 7px 12px 8px; border-radius: 10px; background: rgba(10,10,10,.82); border: 1px solid rgba(255,255,255,.08); -webkit-backdrop-filter: blur(6px); backdrop-filter: blur(6px); box-shadow: 0 6px 18px rgba(0,0,0,.35); }
    .county-card-label { display: block; font-family: 'Oswald', sans-serif; font-size: 21px; font-weight: 700; line-height: 1.15; color: #fff !important; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .county-card-meta { display: block; font-size: 12px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #6ee7b7 !important; }
    .county-card:hover { border-color: rgba(0,168,107,.4); }
    .county-directory-empty { grid-column: 1 / -1; text-align: center; padding: 60px 20px; color: var(--lt-fg-a1a1aa, #a1a1aa); }
    @media (max-width: 640px) { .county-directory-hero, .county-directory-shell { padding-left: 16px; padding-right: 16px; } }
</style>
@endsection

@push('styles')
    @vite('resources/css/views/landing.css')
@endpush
