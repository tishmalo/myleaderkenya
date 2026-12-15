{{-- Videos that share a day, an aspirant or a party, hung off one line. --}}
@php($count = $thread['videos']->count())
<div class="vid-thread" data-video-thread>
    <div class="vid-thread-label">
        @if($thread['day'])
            <span><i class="far fa-calendar"></i> {{ $thread['day']->format('j M Y') }}</span>
        @endif
        @foreach($thread['aspirants'] as $aspirant)
            <span class="is-aspirant"><i class="fas fa-user"></i> {{ $aspirant->name }}</span>
        @endforeach
        @foreach($thread['parties'] as $party)
            <span class="is-party"><i class="fas fa-landmark"></i> {{ $party->abbreviation ?: $party->name }}</span>
        @endforeach
        <span class="vid-thread-count">{{ $count }} video{{ $count === 1 ? '' : 's' }}</span>
    </div>
    <div class="vid-thread-rail">
        <div class="vid-thread-track">
            @foreach($thread['videos'] as $video)
                <div class="vid-thread-item">
                    @include('videos.public._card', ['video' => $video])
                </div>
            @endforeach
        </div>
    </div>
</div>
