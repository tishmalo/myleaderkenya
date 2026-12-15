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
                Aspirants with the same name (ignoring capitals, spacing and punctuation). For each name, keep one profile and
                merge the copies into it, delete a wrong copy, or mark them as different people who share a name.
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
        @php($first = $group->candidates->first())
        <section class="mb-6 overflow-hidden rounded-3xl border border-zinc-800 bg-zinc-900" data-duplicate-group="{{ $group->name_key }}">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-800 px-5 py-4">
                <h2 class="text-lg font-semibold text-white">
                    {{ $first?->name }}
                    <span class="ml-2 rounded-full bg-zinc-800 px-3 py-1 text-xs font-semibold text-zinc-300">{{ $group->total }} profiles</span>
                </h2>
                @if($first)
                    <button type="submit" form="dismiss-{{ $first->id }}"
                            class="rounded-xl border border-zinc-700 px-4 py-2 text-sm text-zinc-300 hover:bg-zinc-800"
                            title="These are different people who share a name">
                        <i class="fas fa-people-arrows mr-1"></i> Not duplicates
                    </button>
                @endif
            </div>

            <form method="POST" action="{{ route('candidate-duplicates.merge') }}" data-merge-form
                  onsubmit="return confirm('Merge the ticked profiles into the one marked Keep? Their claims, contributions and other records move to it, and the ticked profiles are deleted. This cannot be undone.');">
                @csrf
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[960px] text-sm">
                        <thead class="bg-zinc-950/60 text-xs uppercase text-zinc-500">
                            <tr>
                                <th class="px-4 py-3 text-center">Keep</th>
                                <th class="px-4 py-3 text-center">Merge in</th>
                                <th class="px-4 py-3 text-left">Aspirant</th>
                                <th class="px-4 py-3 text-left">Position &amp; party</th>
                                <th class="px-4 py-3 text-left">Location</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-left">Added</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-800">
                            @foreach($group->candidates as $candidate)
                                <tr data-duplicate-row="{{ $candidate->id }}">
                                    <td class="px-4 py-3 text-center">
                                        <input type="radio" name="keep_id" value="{{ $candidate->id }}" @checked($loop->first) data-keep
                                               aria-label="Keep {{ $candidate->name }} #{{ $candidate->id }}" class="h-4 w-4 accent-emerald-500">
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <input type="checkbox" name="merge_ids[]" value="{{ $candidate->id }}" @checked(! $loop->first) @disabled($loop->first) data-merge
                                               aria-label="Merge {{ $candidate->name }} #{{ $candidate->id }} into the kept profile" class="h-4 w-4 accent-amber-500">
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            @if($candidate->profile_picture)
                                                <img src="{{ asset('storage/'.$candidate->profile_picture) }}" alt="" class="h-10 w-10 rounded-xl object-cover">
                                            @else
                                                <span class="grid h-10 w-10 place-items-center rounded-xl bg-zinc-800 text-zinc-500"><i class="fas fa-user"></i></span>
                                            @endif
                                            <div>
                                                <div class="font-medium text-white">{{ $candidate->name }} <span class="text-zinc-500">#{{ $candidate->id }}</span></div>
                                                <div class="text-xs text-zinc-500">{{ $candidate->nick_name ?: '—' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-zinc-300">
                                        {{ $candidate->position->name ?? '—' }}
                                        <div class="text-xs text-zinc-500">{{ $candidate->politicalParty->name ?? 'No party' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-zinc-300">
                                        {{ $candidate->county ?: '—' }}
                                        <div class="text-xs text-zinc-500">{{ collect([$candidate->constituency, $candidate->ward])->filter()->join(' • ') ?: '' }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $statusBadge($candidate->approval_status) }}">{{ ucfirst($candidate->approval_status ?? 'pending') }}</span>
                                            @if($candidate->is_imported)
                                                <span class="rounded-full bg-sky-500/15 px-2 py-0.5 text-xs font-semibold text-sky-300">Imported{{ $candidate->import_status === 'pending' ? ', not published' : '' }}</span>
                                            @endif
                                            @if($candidate->user)
                                                <span class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-xs font-semibold text-emerald-300" title="Claimed by {{ $candidate->user->name }}"><i class="fas fa-user-check"></i> Claimed</span>
                                            @elseif($candidate->claim_requests_count)
                                                <span class="rounded-full bg-zinc-700 px-2 py-0.5 text-xs font-semibold text-zinc-200">{{ $candidate->claim_requests_count }} claim {{ $candidate->claim_requests_count === 1 ? 'request' : 'requests' }}</span>
                                            @endif
                                            @if($candidate->duplicate_reviewed_at)
                                                <span class="rounded-full bg-zinc-700 px-2 py-0.5 text-xs text-zinc-300">Marked different</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-zinc-400">{{ $candidate->created_at?->timezone('Africa/Nairobi')->format('j M Y, H:i') }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex justify-end gap-2">
                                            @if($candidate->slug)
                                                <a href="{{ route('aspirants.show', $candidate) }}" target="_blank" rel="noopener" title="Public profile"
                                                   class="grid h-9 w-9 place-items-center rounded-xl border border-zinc-700 text-zinc-300 hover:bg-zinc-800"><i class="fas fa-up-right-from-square"></i></a>
                                            @endif
                                            <a href="{{ route('candidates.edit', $candidate) }}" title="Edit"
                                               class="grid h-9 w-9 place-items-center rounded-xl border border-zinc-700 text-sky-300 hover:bg-zinc-800"><i class="fas fa-pen"></i></a>
                                            <button type="submit" form="delete-{{ $candidate->id }}" title="Delete this profile" data-delete-duplicate
                                                    class="grid h-9 w-9 place-items-center rounded-xl border border-red-800/70 text-red-300 hover:bg-red-950/60"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-800 px-5 py-4">
                    <p class="text-xs text-zinc-500">The kept profile takes over everything attached to the ticked ones and fills its blank fields from them. Their old public links open the kept profile.</p>
                    <button type="submit" class="rounded-2xl bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-amber-700">
                        <i class="fas fa-code-merge mr-1"></i> Merge ticked into kept
                    </button>
                </div>
            </form>

            @foreach($group->candidates as $candidate)
                <form id="delete-{{ $candidate->id }}" method="POST" action="{{ route('candidate-duplicates.destroy', $candidate) }}" class="hidden"
                      onsubmit="return confirm('Delete {{ addslashes($candidate->name) }} #{{ $candidate->id }}? Everything attached to this profile is deleted with it. To keep its records, merge it instead.');">
                    @csrf
                    @method('DELETE')
                </form>
            @endforeach
            @if($first)
                <form id="dismiss-{{ $first->id }}" method="POST" action="{{ route('candidate-duplicates.dismiss', $first) }}" class="hidden">@csrf</form>
            @endif
        </section>
    @empty
        <div class="rounded-3xl border border-zinc-800 bg-zinc-900 px-6 py-14 text-center" data-no-duplicates>
            <i class="fas fa-circle-check text-3xl text-emerald-500"></i>
            <p class="mt-3 font-semibold text-white">No duplicate names{{ request()->hasAny(['search', 'position', 'county', 'source']) ? ' match these filters' : '' }}.</p>
            <p class="mt-1 text-sm text-zinc-500">Each import is checked; names found again will appear here.</p>
        </div>
    @endforelse

    <div class="mt-6">{{ $groups->links() }}</div>
</div>
@endsection

@push('scripts')
<script>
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
                merge.checked = true;
            }
        });
    };
    form.querySelectorAll('[data-keep]').forEach((radio) => radio.addEventListener('change', sync));
});
</script>
@endpush
