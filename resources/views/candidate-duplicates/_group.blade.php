{{-- One group of possible duplicates: keep one, merge or delete the rest, or mark them as different people.
     Needs $members, $heading, $groupAttr, $dismissFormId, $dismissAction, $dismissTitle;
     optional $reasonLabels, $showContacts, and $preselect (tick every copy for merging; on by default). --}}
@php($first = $members->first())
@php($preselect = $preselect ?? true)
        <section class="mb-6 overflow-hidden rounded-3xl border border-zinc-800 bg-zinc-900" {{ $groupAttr[0] }}="{{ $groupAttr[1] }}">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-800 px-5 py-4">
                <div class="min-w-0 flex-1">
                    <h2 class="text-lg font-semibold text-white">
                        {{ $heading }}
                        <span class="ml-2 rounded-full bg-zinc-800 px-3 py-1 text-xs font-semibold text-zinc-300">{{ $members->count() }} profiles</span>
                    </h2>
                    @if(! empty($reasonLabels))
                        <div class="mt-2 flex flex-wrap gap-1.5" data-scan-reasons>
                            @foreach($reasonLabels as $reasonLabel)
                                <span class="rounded-full bg-amber-500/15 px-2.5 py-0.5 text-xs font-semibold text-amber-300"><i class="fas fa-magnifying-glass mr-1"></i>{{ $reasonLabel }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
                @if($first)
                    <button type="submit" form="{{ $dismissFormId }}"
                            class="shrink-0 rounded-xl border border-zinc-700 px-4 py-2 text-sm text-zinc-300 hover:bg-zinc-800"
                            title="{{ $dismissTitle }}">
                        <i class="fas fa-people-arrows mr-1"></i> Not duplicates
                    </button>
                @endif
            </div>

            <form method="POST" action="{{ route('candidate-duplicates.merge') }}" data-merge-form data-preselect="{{ $preselect ? '1' : '0' }}"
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
                            @foreach($members as $candidate)
                                <tr data-duplicate-row="{{ $candidate->id }}">
                                    <td class="px-4 py-3 text-center">
                                        <input type="radio" name="keep_id" value="{{ $candidate->id }}" @checked($loop->first) data-keep
                                               aria-label="Keep {{ $candidate->name }} #{{ $candidate->id }}" class="h-4 w-4 accent-emerald-500">
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <input type="checkbox" name="merge_ids[]" value="{{ $candidate->id }}" @checked($preselect && ! $loop->first) @disabled($loop->first) data-merge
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
                                        @if($showContacts ?? false)
                                            <div class="mt-1 text-xs text-zinc-400" data-scan-contacts>{{ collect([$candidate->phone, $candidate->phone_1, $candidate->phone_2, $candidate->email, $candidate->email_1, $candidate->email_2])->filter()->unique()->join(' • ') ?: 'No contacts' }}</div>
                                        @endif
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

            @foreach($members as $candidate)
                <form id="delete-{{ $candidate->id }}" method="POST" action="{{ route('candidate-duplicates.destroy', $candidate) }}" class="hidden"
                      onsubmit="return confirm('Delete {{ addslashes($candidate->name) }} #{{ $candidate->id }}? Everything attached to this profile is deleted with it. To keep its records, merge it instead.');">
                    @csrf
                    @method('DELETE')
                </form>
            @endforeach
            @if($first)
                <form id="{{ $dismissFormId }}" method="POST" action="{{ $dismissAction }}" class="hidden">@csrf</form>
            @endif
        </section>
