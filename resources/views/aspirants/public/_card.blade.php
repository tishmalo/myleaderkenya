<a href="{{ route('aspirants.show', $candidate) }}" class="asp-card">
    <div class="asp-card-photo">
        @if($candidate->profile_picture)
            <img src="{{ Storage::url($candidate->profile_picture) }}"
                 alt="Portrait of {{ $candidate->name }}" loading="lazy" decoding="async">
        @else
            <div class="asp-card-photo-placeholder">
                <span class="initials">
                    {{ strtoupper(substr($candidate->name, 0, 1)) }}{{ strtoupper(substr(strrchr($candidate->name, ' ') ?: '', 1, 1)) }}
                </span>
            </div>
        @endif
        <div class="asp-card-photo-overlay"></div>

        @if($candidate->position)
            <div class="asp-card-position-badge">{{ $candidate->position->name }}</div>
        @endif

        @if($candidate->display_area)
            <div class="asp-card-county-tag">
                <i class="fas fa-map-marker-alt" style="font-size:9px"></i>
                {{ $candidate->display_area }}
            </div>
        @endif
    </div>

    <div class="asp-card-body">
        <div class="asp-card-name">{{ $candidate->name }}</div>

        <div class="asp-card-party">
            <i class="fas fa-landmark" aria-hidden="true"></i>
            <span>{{ $candidate->politicalParty?->abbreviation ?: ($candidate->politicalParty?->name ?: 'Independent') }}</span>
        </div>

        @if((int) ($candidate->views ?? 0) > 0)
            <div class="asp-card-views">
                <i class="fas fa-eye" aria-hidden="true"></i>
                {{ number_format((int) $candidate->views) }} {{ Str::plural('impression', (int) $candidate->views) }}
            </div>
        @endif

        @if($candidate->nick_name)
            <div class="asp-card-nick">"{{ $candidate->nick_name }}"</div>
        @endif

        <div class="asp-card-divider"></div>

        <span class="asp-card-action">
            <span class="asp-card-action-text">View Profile</span>
            <span class="asp-card-action-arrow"><i class="fas fa-arrow-right"></i></span>
        </span>
    </div>
</a>
