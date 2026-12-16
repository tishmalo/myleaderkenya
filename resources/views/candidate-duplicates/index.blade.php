@extends('layouts.app')

@section('page_title', 'Duplicate Aspirants')

@section('content')
@php
    $field = 'w-full bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 text-white focus:outline-none focus:border-emerald-500';
    $statusBadge = fn (?string $status) => match ($status) {
        'approved' => 'bg-emerald-500/15 text-emerald-300',
        'rejected' => 'bg-red-500/15 text-red-300',
        default => 'bg-amber-500/15 text-amber-300',
    };
@endphp
<div class="mx-auto w-full max-w-7xl">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="flex items-center gap-3 text-3xl font-semibold text-white">
                <i class="fas fa-clone text-emerald-500"></i> Duplicate Aspirants
            </h1>
            <p class="mt-2 max-w-3xl text-sm text-zinc-400">
                Aspirants entered more than once. The Same name tab lists identical names (ignoring capitals, spacing and punctuation);
                Database scan checks every aspirant for names in another order, similar spellings and shared phone numbers or emails.
                For each group, keep one profile and merge the copies into it, delete a wrong copy, or mark them as different people.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <span class="rounded-full bg-amber-500/15 px-4 py-2 text-sm font-semibold text-amber-300" data-duplicate-count>
                {{ number_format($groupCount) }} {{ $groupCount === 1 ? 'name' : 'names' }} to review
            </span>
            <a href="{{ route('candidates.index', ['duplicates' => 'only']) }}"
               class="rounded-2xl border border-zinc-700 bg-zinc-800 px-5 py-2.5 text-sm font-medium text-white hover:bg-zinc-700">
                <i class="fas fa-list mr-1"></i> See in Candidates list
            </a>
        </div>
    </div>

    @foreach(['success' => 'emerald', 'warning' => 'amber', 'error' => 'red'] as $flashKey => $flashColor)
        @if(session($flashKey))
            <div class="mb-6 rounded-2xl border border-{{ $flashColor }}-700/60 bg-{{ $flashColor }}-950/50 px-5 py-4 text-{{ $flashColor }}-100">{{ session($flashKey) }}</div>
        @endif
    @endforeach
    @if($errors->any())
        <div class="mb-6 rounded-2xl border border-red-700/60 bg-red-950/50 px-5 py-4 text-red-100">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    @php($tabBase = 'inline-flex items-center gap-2 rounded-2xl px-5 py-2.5 text-sm font-semibold')
    <nav class="mb-6 flex flex-wrap gap-2" aria-label="Kinds of duplicates">
        <a href="{{ route('candidate-duplicates.index') }}" @if(! $onScan) aria-current="page" @endif data-tab="same-name"
           class="{{ $tabBase }} {{ $onScan ? 'border border-zinc-700 text-zinc-300 hover:bg-zinc-800' : 'bg-emerald-600 text-white' }}">
            <i class="fas fa-clone"></i> Same name
            <span class="rounded-full bg-black/20 px-2 py-0.5 text-xs">{{ number_format($groupCount) }}</span>
        </a>
        <a href="{{ route('candidate-duplicates.index', ['view' => 'scan']) }}" @if($onScan) aria-current="page" @endif data-tab="scan"
           class="{{ $tabBase }} {{ $onScan ? 'bg-emerald-600 text-white' : 'border border-zinc-700 text-zinc-300 hover:bg-zinc-800' }}">
            <i class="fas fa-magnifying-glass"></i> Database scan
            <span class="rounded-full bg-black/20 px-2 py-0.5 text-xs">{{ $scan ? number_format($scanCount) : 'not run' }}</span>
        </a>
    </nav>

    @if(! $onScan)
    <form method="GET" action="{{ route('candidate-duplicates.index') }}" class="mb-6 rounded-3xl border border-zinc-800 bg-zinc-900 p-5">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3 xl:grid-cols-5">
            <div>
                <label class="mb-2 block text-sm text-zinc-400" for="dupSearch">Name</label>
                <input id="dupSearch" type="text" name="search" value="{{ request('search') }}" placeholder="Search a name" class="{{ $field }}">
            </div>
            <div>
                <label class="mb-2 block text-sm text-zinc-400" for="dupPosition">Position</label>
                <select id="dupPosition" name="position" class="{{ $field }}">
                    <option value="">All positions</option>
                    @foreach($positions as $position)
                        <option value="{{ $position->id }}" @selected((string) request('position') === (string) $position->id)>{{ $position->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-2 block text-sm text-zinc-400" for="dupCounty">County</label>
                <input id="dupCounty" type="text" name="county" value="{{ request('county') }}" placeholder="Any county" class="{{ $field }}">
            </div>
            <div>
                <label class="mb-2 block text-sm text-zinc-400" for="dupSource">Found in</label>
                <select id="dupSource" name="source" class="{{ $field }}">
                    <option value="">Anywhere</option>
                    <option value="imported" @selected(request('source') === 'imported')>Imports not yet published</option>
                </select>
            </div>
            <div class="flex flex-col justify-end gap-3">
                <label class="flex items-center gap-2 text-sm text-zinc-300">
                    <input type="checkbox" name="show_reviewed" value="1" @checked(request()->boolean('show_reviewed')) class="rounded border-zinc-600 bg-zinc-800">
                    Include names marked "not duplicates"
                </label>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 rounded-2xl bg-emerald-600 px-5 py-3 text-sm font-medium text-white hover:bg-emerald-700">Filter</button>
                    <a href="{{ route('candidate-duplicates.index') }}" class="rounded-2xl border border-zinc-700 px-4 py-3 text-sm text-zinc-300 hover:bg-zinc-800">Clear</a>
                </div>
            </div>
        </div>
    </form>

    @forelse($groups as $group)
        @include('candidate-duplicates._group', [
            'members' => $group->candidates,
            'heading' => $group->candidates->first()?->name,
            'groupAttr' => ['data-duplicate-group', $group->name_key],
            'dismissFormId' => 'dismiss-'.$group->candidates->first()?->id,
            'dismissAction' => $group->candidates->first() ? route('candidate-duplicates.dismiss', $group->candidates->first()) : '',
            'dismissTitle' => 'These are different people who share a name',
        ])
    @empty
        <div class="rounded-3xl border border-zinc-800 bg-zinc-900 px-6 py-14 text-center" data-no-duplicates>
            <i class="fas fa-circle-check text-3xl text-emerald-500"></i>
            <p class="mt-3 font-semibold text-white">No duplicate names{{ request()->hasAny(['search', 'position', 'county', 'source']) ? ' match these filters' : '' }}.</p>
            <p class="mt-1 text-sm text-zinc-500">Each import is checked; names found again will appear here.</p>
        </div>
    @endforelse

    <div class="mt-6">{{ $groups->links() }}</div>
    @else
    <section class="mb-6 rounded-3xl border border-zinc-800 bg-zinc-900 p-6" data-scan-panel>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="max-w-3xl">
                <h2 class="text-xl font-semibold text-white">Scan the whole database</h2>
                <p class="mt-2 text-sm text-zinc-400">Checks every aspirant already on the site, not only new imports, for the same person entered more than once:</p>
                <ul class="mt-2 grid gap-1 text-sm text-zinc-300 sm:grid-cols-2">
                    @foreach($reasons as $reasonLabel)
                        <li><i class="fas fa-check mr-2 text-emerald-500"></i>{{ $reasonLabel }}</li>
                    @endforeach
                </ul>
                <p class="mt-3 text-xs text-zinc-500">Shorter versions and similar spellings are matched only when the two records' position and county do not disagree (a blank one is fine). Exactly the same names are on the Same name tab. Nothing is changed by scanning: you decide what to merge, delete or keep.</p>
            </div>
            <form method="POST" action="{{ route('candidate-duplicates.scan') }}" data-scan-form>
                @csrf
                <button type="submit" data-scan-button class="whitespace-nowrap rounded-2xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60">
                    <i class="fas fa-magnifying-glass mr-1"></i> {{ $scan ? 'Scan again' : 'Scan database now' }}
                </button>
            </form>
        </div>
        @if($scan)
            <p class="mt-4 border-t border-zinc-800 pt-4 text-sm text-zinc-400" data-scan-summary>
                Last scan {{ $scan->finished_at?->timezone('Africa/Nairobi')->format('j M Y, H:i') }}{{ $scan->user ? ' by '.$scan->user->name : '' }}:
                checked {{ number_format($scan->checked_count) }} aspirants and found {{ number_format($scan->group_count) }} possible duplicate {{ $scan->group_count === 1 ? 'group' : 'groups' }};
                <span class="font-semibold text-amber-300">{{ number_format($scanCount) }} still to review</span>.
                Scan again after adding or importing aspirants.
            </p>
            @foreach($scan->notes ?? [] as $note)
                <p class="mt-2 text-xs text-amber-300"><i class="fas fa-circle-info mr-1"></i>{{ $note }}</p>
            @endforeach
        @endif
    </section>

    @if($scan)
        <form method="GET" action="{{ route('candidate-duplicates.index') }}" class="mb-6 rounded-3xl border border-zinc-800 bg-zinc-900 p-5">
            <input type="hidden" name="view" value="scan">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-2 block text-sm text-zinc-400" for="scanSearch">Name</label>
                    <input id="scanSearch" type="text" name="search" value="{{ request('search') }}" placeholder="Search a name" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-2 block text-sm text-zinc-400" for="scanReason">Why they match</label>
                    <select id="scanReason" name="reason" class="{{ $field }}">
                        <option value="">Any reason</option>
                        @foreach($reasons as $reasonKey => $reasonLabel)
                            <option value="{{ $reasonKey }}" @selected(request('reason') === $reasonKey)>{{ $reasonLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 rounded-2xl bg-emerald-600 px-5 py-3 text-sm font-medium text-white hover:bg-emerald-700">Filter</button>
                    <a href="{{ route('candidate-duplicates.index', ['view' => 'scan']) }}" class="rounded-2xl border border-zinc-700 px-4 py-3 text-sm text-zinc-300 hover:bg-zinc-800">Clear</a>
                </div>
            </div>
        </form>

        @forelse($scanGroups as $scanGroup)
            @include('candidate-duplicates._group', [
                'members' => $scanGroup->candidates,
                'heading' => $scanGroup->candidates->pluck('name')->unique()->take(3)->join(' / '),
                'groupAttr' => ['data-scan-group', $scanGroup->id],
                'dismissFormId' => 'dismiss-scan-'.$scanGroup->id,
                'dismissAction' => route('candidate-duplicates.scan.dismiss', $scanGroup),
                'dismissTitle' => 'These are different people: later scans will not pair them again',
                'reasonLabels' => collect($scanGroup->reasons)->map(fn ($r) => $reasons[$r] ?? $r)->all(),
                'showContacts' => true,
                // A scan match is a lead, not proof: the admin ticks the real copies.
                'preselect' => false,
            ])
        @empty
            <div class="rounded-3xl border border-zinc-800 bg-zinc-900 px-6 py-14 text-center" data-no-scan-groups>
                <i class="fas fa-circle-check text-3xl text-emerald-500"></i>
                <p class="mt-3 font-semibold text-white">{{ request()->hasAny(['search', 'reason']) ? 'No possible duplicates match these filters.' : 'Nothing left to review from the last scan.' }}</p>
            </div>
        @endforelse

        <div class="mt-6">{{ $scanGroups->links() }}</div>
    @endif
    @endif
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-scan-form]').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('[data-scan-button]');
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Scanning… this can take a minute';
    });
});
document.querySelectorAll('[data-merge-form]').forEach((form) => {
    const sync = () => {
        form.querySelectorAll('[data-duplicate-row]').forEach((row) => {
            const keep = row.querySelector('[data-keep]');
            const merge = row.querySelector('[data-merge]');
            if (keep.checked) {
                merge.checked = false;
                merge.disabled = true;
            } else if (merge.disabled) {
                merge.disabled = false;
                merge.checked = form.dataset.preselect !== '0';
            }
        });
    };
    form.querySelectorAll('[data-keep]').forEach((radio) => radio.addEventListener('change', sync));
});
</script>
@endpush
