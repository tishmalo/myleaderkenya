<article class="vid-card">
    <a href="{{ route('videos.public.show', $video) }}" class="vid-thumb" aria-label="Watch {{ $video->title }}">
        @if($video->thumbnailUrl())
            <img src="{{ $video->thumbnailUrl() }}" alt="" loading="lazy" decoding="async">
        @else
            <span class="vid-thumb-placeholder"><i class="fas fa-film"></i></span>
        @endif
        <span class="vid-play"><i class="fas fa-play"></i></span>
        <span class="vid-provider">{{ $video->providerLabel() }}</span>
    </a>
    <div class="vid-body">
        <a href="{{ route('videos.public.show', $video) }}" class="vid-title">{{ $video->title }}</a>
        <div class="vid-date">
            <span><i class="far fa-calendar"></i> {{ $video->recorded_on->format('j M Y') }}</span>
            @if($video->views > 0)
                <span><i class="fas fa-eye"></i> {{ number_format($video->views) }} {{ Str::plural('impression', $video->views) }}</span>
            @endif
        </div>
        @if($video->candidates->isNotEmpty() || $video->politicalParties->isNotEmpty())
            <div class="vid-tags">
                @foreach($video->candidates as $candidate)
                    <a href="{{ $candidate->slug ? route('videos.public.aspirant', $candidate->slug) : route('aspirants.show', $candidate) }}" class="vid-tag"><i class="fas fa-user"></i> {{ $candidate->name }}</a>
                @endforeach
                @foreach($video->politicalParties as $party)
                    <a href="{{ route('videos.public.party', $party->slug) }}" class="vid-tag party"><i class="fas fa-landmark"></i> {{ $party->abbreviation ?: $party->name }}</a>
                @endforeach
            </div>
        @endif
    </div>
</article>
