@extends('layouts.landing')

@section('content')
@php
    use App\Services\Web\VideoLibraryService;

    $scopeCandidate = $scope['candidate'];
    $scopeParty = $scope['party'];
    $isFiltered = $scopeCandidate || $scopeParty || $scope['year'] || filled($scope['search']);
@endphp

@include('videos.public._styles')

<div class="flag-stripe"></div>
@include('components.frontend-nav')

<div class="vid-hero">
    <div class="vid-hero-eyebrow"><i class="fas fa-video"></i> Video Library</div>
    <h1>{{ $heading }}</h1>
    <p>Rallies, interviews and campaign moments from Kenya's aspirants and parties, in the order they happened.</p>
</div>

<div class="vid-shell">
    <form method="GET" action="{{ route('videos.public') }}" class="vid-filters">
        <div class="vid-field-search">
            <label for="video-search">Search</label>
            <input id="video-search" class="vid-control" type="search" name="search" value="{{ $scope['search'] }}" placeholder="Title or description">
        </div>
        <div>
            <label for="video-aspirant">Aspirant</label>
            <select id="video-aspirant" class="vid-control" name="aspirant">
                <option value="">All aspirants</option>
                @foreach($aspirantOptions as $option)
                    <option value="{{ $option->slug }}" @selected($scopeCandidate?->id === $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="video-party">Party</label>
            <select id="video-party" class="vid-control" name="party">
                <option value="">All parties</option>
                @foreach($partyOptions as $option)
                    <option value="{{ $option->slug }}" @selected($scopeParty?->id === $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="video-year">Year</label>
            <select id="video-year" class="vid-control" name="year">
                <option value="">Any year</option>
                @foreach($archive->pluck('year')->unique() as $archiveYear)
                    <option value="{{ $archiveYear }}" @selected((int) $scope['year'] === $archiveYear)>{{ $archiveYear }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="video-month">Month</label>
            <select id="video-month" class="vid-control" name="month">
                <option value="">Any month</option>
                @foreach(range(1, 12) as $monthNumber)
                    <option value="{{ $monthNumber }}" @selected((int) $scope['month'] === $monthNumber)>{{ VideoLibraryService::monthName($monthNumber) }}</option>
                @endforeach
            </select>
        </div>
        <div class="vid-filter-actions">
            @if($isFiltered)
                <a href="{{ route('videos.public') }}" class="vid-reset">Clear</a>
            @endif
            <button type="submit" class="vid-button"><i class="fas fa-filter"></i> Show</button>
        </div>
    </form>

    <div class="vid-layout">
        <main>
            <div class="vid-meta">
                <strong>{{ number_format($videos->total()) }}</strong> video{{ $videos->total() === 1 ? '' : 's' }}
                @if($scopeCandidate) of <strong>{{ $scopeCandidate->name }}</strong> &middot; <a href="{{ route('aspirants.show', $scopeCandidate) }}" style="color:inherit">view profile</a>@endif
                @if($scopeParty) of <strong>{{ $scopeParty->name }}</strong>@endif
                @if(filled($scope['search'])) matching <strong>{{ $scope['search'] }}</strong>@endif
            </div>

            @if($videos->isEmpty())
                <div class="vid-empty">
                    <i class="fas fa-film" style="font-size:32px;margin-bottom:12px;display:block"></i>
                    No videos here yet.
                    @if($isFiltered) <a href="{{ route('videos.public') }}" style="color:var(--green-bright)">See all videos</a>. @endif
                </div>
            @else
                <div class="vid-timeline">
                    @foreach($months as $key => $monthVideos)
                        @php($monthDate = $monthVideos->first()->recorded_on)
                        <section class="vid-month" aria-label="{{ $monthDate->format('F Y') }}">
                            <div class="vid-month-head">
                                <h2><a href="{{ route('videos.public.period', ['year' => $monthDate->format('Y'), 'month' => $monthDate->format('m')]) }}">{{ $monthDate->format('F Y') }}</a></h2>
                                <span>{{ $monthVideos->count() }} video{{ $monthVideos->count() === 1 ? '' : 's' }}</span>
                            </div>
                            <div class="vid-grid">
                                @foreach($monthVideos as $video)
                                    @include('videos.public._card', ['video' => $video])
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>

                <div class="vid-pagination">{{ $videos->links() }}</div>
            @endif
        </main>

        <aside class="vid-archive" aria-label="Browse videos by period">
            <h3><i class="far fa-calendar"></i> Browse by period</h3>
            @forelse($archive->groupBy('year') as $archiveYear => $archiveMonths)
                <div class="vid-archive-year">
                    <a href="{{ route('videos.public.period', ['year' => $archiveYear]) }}" @class(['is-active' => (int) $scope['year'] === (int) $archiveYear && ! $scope['month']])>
                        {{ $archiveYear }} <small style="opacity:.6">({{ $archiveMonths->sum('total') }})</small>
                    </a>
                    <ul>
                        @foreach($archiveMonths as $entry)
                            <li>
                                <a href="{{ route('videos.public.period', ['year' => $entry->year, 'month' => str_pad((string) $entry->month, 2, '0', STR_PAD_LEFT)]) }}"
                                   @class(['is-active' => (int) $scope['year'] === $entry->year && (int) $scope['month'] === $entry->month])>
                                    <span>{{ VideoLibraryService::monthName($entry->month) }}</span><span>{{ $entry->total }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p style="font-size:13px;color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + 0.5 * var(--lt-text-k, 1)))">No published videos yet.</p>
            @endforelse
        </aside>
    </div>
</div>
@endsection
