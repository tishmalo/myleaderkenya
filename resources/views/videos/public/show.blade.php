@extends('layouts.landing')

@section('content')
@include('videos.public._styles')
<style>
.vid-watch { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 28px; align-items: start; }
/* The player takes at most about half the window's height (55vh) and keeps
   its shape: a 16:9 video is as wide as that height allows, centred in the
   column, so it never fills or overflows the screen. */
.vid-player {
    position: relative; aspect-ratio: 16 / 9; overflow: hidden;
    width: 100%; max-width: calc(55vh * 16 / 9); margin: 0 auto;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1))); border-radius: 18px; background: var(--lt-bg-000000, #000);
}
.vid-player iframe, .vid-player video { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; object-fit: contain; }
.vid-player.is-portrait { aspect-ratio: 9 / 16; max-width: calc(55vh * 9 / 16); }
.vid-watch > main > h1, .vid-watch > main > .vid-watch-meta, .vid-watch > main > .vid-description, .vid-watch > main > .vid-people { max-width: calc(55vh * 16 / 9); margin-left: auto; margin-right: auto; }
.vid-linkout {
    position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 14px;
    background: linear-gradient(135deg, rgba(187,0,0,0.25), rgba(0,102,0,0.25)); color: var(--lt-fg-ffffff, #fff); text-decoration: none; text-align: center; padding: 20px;
}
.vid-linkout i { font-size: 40px; }
.vid-watch h1 { font-size: clamp(24px, 2.6vw, 34px); line-height: 1.15; margin: 16px 0 8px; }
.vid-watch-meta { display: flex; flex-wrap: wrap; gap: 14px; font-size: 13px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1))); margin-bottom: 14px; }
.vid-watch-meta a { color: inherit; }
.vid-description { font-size: 16px; line-height: 1.7; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.75 * var(--lt-text-k, 1))); white-space: pre-line; }
.vid-people { display: grid; gap: 10px; margin-top: 18px; }
.vid-person {
    display: flex; align-items: center; gap: 12px; padding: 10px 12px;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1))); border-radius: 14px; background: var(--lt-bg-141414, #141414); text-decoration: none; color: var(--kenya-white);
}
.vid-person img, .vid-person .vid-person-mark {
    width: 40px; height: 40px; border-radius: 50%; object-fit: cover; flex: none;
    display: flex; align-items: center; justify-content: center; background: var(--lt-bg-1b1b1d, #1b1b1d); color: var(--green-bright);
}
.vid-person small { display: block; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.45 * var(--lt-text-k, 1))); font-size: 12px; }
.vid-person-links { margin-left: auto; display: flex; gap: 10px; font-size: 12px; }
.vid-person-links a { color: var(--green-bright); text-decoration: none; }
.vid-side h3 { font-size: 15px; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 12px; }
.vid-side .vid-grid { grid-template-columns: 1fr; }
.vid-back { display: inline-flex; gap: 8px; align-items: center; margin-bottom: 14px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.55 * var(--lt-text-k, 1))); text-decoration: none; font-size: 13px; }
.vid-back:hover { color: var(--green-bright); }
.vid-draft-note { margin-bottom: 14px; padding: 10px 14px; border-radius: 12px; background: rgba(234,179,8,0.12); color: var(--lt-fg-fcd34d, #fcd34d); font-size: 13px; }
@media (max-width: 1100px) { .vid-watch { grid-template-columns: 1fr; } .vid-side .vid-grid { grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); } }
</style>

<div class="flag-stripe"></div>
@include('components.frontend-nav')

<div class="vid-shell" style="padding-top:20px">
    <a href="{{ route('videos.public') }}" class="vid-back"><i class="fas fa-arrow-left"></i> All videos</a>

    @unless($video->isPublished())
        <div class="vid-draft-note"><i class="fas fa-eye-slash"></i> Draft preview: only staff can see this video until it is published.</div>
    @endunless

    <div class="vid-watch">
        <main>
            @php($embedUrl = $video->embedUrl())
            @php($fileUrl = $video->fileUrl())
            <div @class(['vid-player', 'is-portrait' => $video->provider === \App\Support\VideoSource::TIKTOK])>
                @if($embedUrl)
                    <iframe src="{{ $embedUrl }}" title="{{ $video->title }}" loading="lazy"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                            allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                @elseif($fileUrl)
                    <video controls preload="metadata" playsinline @if($video->thumbnailUrl()) poster="{{ $video->thumbnailUrl() }}" @endif>
                        <source src="{{ $fileUrl }}" @if($video->file_mime) type="{{ $video->file_mime }}" @endif>
                        Your browser cannot play this video. <a href="{{ $fileUrl }}">Download it</a>.
                    </video>
                @else
                    <a href="{{ $video->url }}" target="_blank" rel="noopener nofollow" class="vid-linkout">
                        <i class="fas fa-up-right-from-square"></i>
                        <span>Watch this video on its own site</span>
                    </a>
                @endif
            </div>

            <h1>{{ $video->title }}</h1>
            <div class="vid-watch-meta">
                <a href="{{ route('videos.public.period', ['year' => $video->recorded_on->format('Y'), 'month' => $video->recorded_on->format('m')]) }}">
                    <i class="far fa-calendar"></i> {{ $video->recorded_on->format('l, j F Y') }}
                </a>
                <span><i class="fas fa-eye"></i> {{ number_format($video->views) }} {{ Str::plural('impression', $video->views) }}</span>
                <span><i class="fas fa-circle-play"></i> {{ $video->providerLabel() }}</span>
            </div>

            @if(filled($video->description))
                <div class="vid-description">{{ $video->description }}</div>
            @endif

            @if($video->candidates->isNotEmpty() || $video->politicalParties->isNotEmpty())
                <div class="vid-people">
                    @foreach($video->candidates as $candidate)
                        <div class="vid-person">
                            @if($candidate->profile_picture)
                                <img src="{{ Storage::url($candidate->profile_picture) }}" alt="">
                            @else
                                <span class="vid-person-mark"><i class="fas fa-user"></i></span>
                            @endif
                            <div>
                                {{ $candidate->name }}
                                <small>{{ $candidate->position?->name ?? 'Aspirant' }}</small>
                            </div>
                            <div class="vid-person-links">
                                <a href="{{ route('aspirants.show', $candidate) }}">Profile</a>
                                @if($candidate->slug)<a href="{{ route('videos.public.aspirant', $candidate->slug) }}">All videos</a>@endif
                            </div>
                        </div>
                    @endforeach
                    @foreach($video->politicalParties as $party)
                        <div class="vid-person">
                            @if($party->logo)
                                <img src="{{ Storage::url($party->logo) }}" alt="">
                            @else
                                <span class="vid-person-mark"><i class="fas fa-landmark"></i></span>
                            @endif
                            <div>
                                {{ $party->name }}
                                <small>Political party</small>
                            </div>
                            <div class="vid-person-links">
                                <a href="{{ route('parties.show', $party->slug) }}">Party page</a>
                                <a href="{{ route('videos.public.party', $party->slug) }}">All videos</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </main>

        <aside class="vid-side">
            <h3>More videos</h3>
            <div class="vid-grid">
                @forelse($related as $relatedVideo)
                    @include('videos.public._card', ['video' => $relatedVideo])
                @empty
                    <p style="font-size:13px;color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1)))">No other videos yet.</p>
                @endforelse
            </div>
        </aside>
    </div>
</div>
@endsection
