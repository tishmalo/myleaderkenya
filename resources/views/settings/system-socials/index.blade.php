@extends('layouts.app')

@section('page_title', 'System Socials')

@section('content')
@php
    $field = 'w-full bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 text-white focus:outline-none focus:border-emerald-500';
    $shownCount = $socials->filter(fn ($s) => $s->is_active && filled($s->url))->count();
@endphp
<div class="mx-auto w-full max-w-6xl space-y-8">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="flex items-center gap-3 text-3xl font-semibold text-white">
                <i class="fas fa-share-nodes text-emerald-500"></i> System Socials
            </h1>
            <p class="mt-2 max-w-3xl text-sm text-zinc-400">
                My Leader Kenya's own social accounts and pages. The ones switched on appear as buttons on the home page,
                under "Join The Movement", in the order below.
            </p>
        </div>
        <a href="{{ route('landing') }}#site-socials" target="_blank" rel="noopener"
           class="inline-flex items-center gap-2 rounded-2xl border border-zinc-700 px-5 py-2.5 text-sm font-medium text-zinc-200 hover:bg-zinc-800">
            <i class="fas fa-eye"></i> See on home page
            <span class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-xs font-semibold text-emerald-300" data-shown-count>{{ $shownCount }} shown</span>
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-2xl border border-emerald-700/60 bg-emerald-950/50 px-5 py-4 text-emerald-100">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-2xl border border-red-700/60 bg-red-950/50 px-5 py-4 text-red-100">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('system-socials.update') }}" class="overflow-hidden rounded-3xl border border-zinc-800 bg-zinc-900">
        @csrf
        @method('PUT')
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-sm">
                <thead class="bg-zinc-950/60 text-xs uppercase text-zinc-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Platform</th>
                        <th class="px-4 py-3 text-left">Name shown</th>
                        <th class="px-4 py-3 text-left">Link</th>
                        <th class="px-4 py-3 text-center">Show</th>
                        <th class="px-4 py-3 text-center">Order</th>
                        <th class="px-4 py-3"><span class="sr-only">Remove</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800">
                    @forelse($socials as $social)
                        <tr data-social-row="{{ $social->platform }}">
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-3 text-zinc-200">
                                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-zinc-800 text-base"><i class="{{ $social->icon() }}"></i></span>
                                    {{ $platforms[$social->platform]['label'] ?? ucfirst($social->platform) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <input type="text" name="socials[{{ $social->id }}][label]" value="{{ old("socials.{$social->id}.label", $social->label) }}" maxlength="60" required
                                       aria-label="Name shown for {{ $social->label }}" class="{{ $field }} py-2.5">
                            </td>
                            <td class="px-4 py-3">
                                <input type="url" name="socials[{{ $social->id }}][url]" value="{{ old("socials.{$social->id}.url", $social->url) }}" maxlength="500"
                                       placeholder="https://" aria-label="Link for {{ $social->label }}" class="{{ $field }} py-2.5">
                            </td>
                            <td class="px-4 py-3 text-center">
                                <input type="hidden" name="socials[{{ $social->id }}][is_active]" value="0">
                                <input type="checkbox" name="socials[{{ $social->id }}][is_active]" value="1" @checked(old("socials.{$social->id}.is_active", $social->is_active))
                                       aria-label="Show {{ $social->label }} on the home page" class="h-5 w-5 accent-emerald-500">
                            </td>
                            <td class="px-4 py-3 text-center">
                                <input type="number" name="socials[{{ $social->id }}][sort_order]" value="{{ old("socials.{$social->id}.sort_order", $social->sort_order) }}" min="0" max="999"
                                       aria-label="Order of {{ $social->label }}" class="{{ $field }} w-20 py-2.5 text-center">
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button type="submit" form="delete-social-{{ $social->id }}" title="Remove {{ $social->label }}"
                                        class="grid h-9 w-9 place-items-center rounded-xl border border-red-800/70 text-red-300 hover:bg-red-950/60"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-zinc-500">No socials yet. Add one below.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($socials->isNotEmpty())
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-800 px-5 py-4">
                <p class="text-xs text-zinc-500">A social shows only when it is ticked and has a link. Lower order numbers come first.</p>
                <button type="submit" class="rounded-2xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-700">
                    <i class="fas fa-floppy-disk mr-1"></i> Save socials
                </button>
            </div>
        @endif
    </form>

    @foreach($socials as $social)
        <form id="delete-social-{{ $social->id }}" method="POST" action="{{ route('system-socials.destroy', $social) }}" class="hidden"
              onsubmit="return confirm('Remove {{ addslashes($social->label) }} from the list?');">
            @csrf
            @method('DELETE')
        </form>
    @endforeach

    <form method="POST" action="{{ route('system-socials.store') }}" class="rounded-3xl border border-zinc-800 bg-zinc-900 p-6" data-add-social>
        @csrf
        <h2 class="text-lg font-semibold text-white">Add a social or page</h2>
        <p class="mt-1 text-sm text-zinc-400">Another account, or any page you want on the home page (choose "Other page" and give it a name).</p>
        <div class="mt-5 grid gap-4 md:grid-cols-[220px_1fr_1.5fr_auto]">
            <div>
                <label for="newPlatform" class="mb-2 block text-sm text-zinc-400">Platform</label>
                <select id="newPlatform" name="platform" class="{{ $field }}">
                    @foreach($platforms as $key => $platform)
                        <option value="{{ $key }}" @selected(old('platform') === $key)>{{ $platform['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="newLabel" class="mb-2 block text-sm text-zinc-400">Name shown <span class="text-zinc-600">(optional)</span></label>
                <input id="newLabel" type="text" name="label" value="{{ old('label') }}" maxlength="60" placeholder="Uses the platform name" class="{{ $field }}">
            </div>
            <div>
                <label for="newUrl" class="mb-2 block text-sm text-zinc-400">Link</label>
                <input id="newUrl" type="url" name="url" value="{{ old('url') }}" maxlength="500" placeholder="https://" required class="{{ $field }}">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full rounded-2xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-700">
                    <i class="fas fa-plus mr-1"></i> Add
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
