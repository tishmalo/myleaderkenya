{{-- Portfolio websites for a showcase campaign tool. The admin defines the sections, then files each website under one picked from the list; ticked websites rotate in the top banners. --}}
@php
    $portfolioErrors = $errors->portfolio;
    $sectionErrors = $errors->portfolioSections;
    $sectionNames = $portfolioSections->pluck('name');
    $field = 'w-full bg-zinc-800 border border-zinc-700 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-emerald-500';
@endphp
<section id="portfolio" class="mt-8 bg-zinc-900 border border-zinc-800 rounded-3xl p-8" data-portfolio-admin>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-2xl font-semibold text-white">Portfolio websites</h2>
            <p class="mt-2 max-w-2xl text-zinc-400">Set up your sections first, such as "Governor campaigns" or "Party websites", then pick one for each website. The service page shows the sections in the order you set. Visitors can open a website full screen and minimise it to compare others. Tick <strong class="text-zinc-200">Show in top banners</strong> on your best work; it needs a preview picture.</p>
        </div>
        <a href="{{ route('campaign-tools.show', $campaignTool->slug) }}" target="_blank" rel="noopener" class="rounded-xl border border-zinc-700 px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-800"><i class="fas fa-up-right-from-square mr-1"></i> View page</a>
    </div>

    @if($portfolioErrors->any())
        <div class="mt-5 rounded-2xl border border-red-500/40 bg-red-950/40 px-5 py-4 text-red-200">
            <p class="font-semibold">The website was not saved:</p>
            <ul class="mt-2 list-disc pl-5 text-sm">@foreach($portfolioErrors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Sections: defined here, picked from a list on each website. --}}
    <div id="portfolio-sections" class="mt-6 rounded-2xl border border-zinc-800 bg-zinc-950/40 p-5" data-portfolio-sections>
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h3 class="text-lg font-semibold text-white">Sections</h3>
            <p class="text-sm text-zinc-500">Lower order numbers show first. Renaming a section moves its websites with it.</p>
        </div>

        @if($sectionErrors->any())
            <div class="mt-4 rounded-xl border border-red-500/40 bg-red-950/40 px-4 py-3 text-sm text-red-200">@foreach($sectionErrors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif

        <div class="mt-4 grid gap-2">
            @forelse($portfolioSections as $section)
                <div class="flex flex-wrap items-center gap-2" data-portfolio-section="{{ $section->id }}">
                    <form method="POST" action="{{ route('campaign-tools.portfolio-sections.update', [$campaignTool, $section]) }}" class="flex flex-1 flex-wrap items-center gap-2">
                        @csrf @method('PUT')
                        <input type="number" min="0" name="sort_order" value="{{ $section->sort_order }}" aria-label="Order of {{ $section->name }}" class="w-20 {{ str_replace('w-full', '', $field) }}">
                        <input name="name" value="{{ $section->name }}" required maxlength="80" aria-label="Section name" class="min-w-[12rem] flex-1 {{ str_replace('w-full', '', $field) }}">
                        <span class="w-24 text-sm text-zinc-500">{{ $section->websites_count }} {{ $section->websites_count === 1 ? 'website' : 'websites' }}</span>
                        <button class="rounded-xl border border-zinc-700 px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-800">Save</button>
                    </form>
                    <form method="POST" action="{{ route('campaign-tools.portfolio-sections.destroy', [$campaignTool, $section]) }}" onsubmit="return confirm('Remove the section {{ addslashes($section->name) }}?');">
                        @csrf @method('DELETE')
                        <button class="rounded-xl border border-red-500/40 px-3 py-2 text-sm text-red-300 hover:bg-red-950/40 disabled:cursor-not-allowed disabled:opacity-40" @disabled($section->websites_count > 0) title="{{ $section->websites_count > 0 ? 'Move its websites to another section first' : 'Remove this section' }}"><i class="fas fa-trash"></i><span class="sr-only">Remove</span></button>
                    </form>
                </div>
            @empty
                <p class="text-sm text-zinc-500">No sections yet. Add one below before adding websites.</p>
            @endforelse
        </div>

        <form method="POST" action="{{ route('campaign-tools.portfolio-sections.store', $campaignTool) }}" class="mt-4 flex flex-wrap items-center gap-2 border-t border-zinc-800 pt-4" data-portfolio-section-add>
            @csrf
            <input name="name" value="{{ $sectionErrors->any() ? old('name') : '' }}" required maxlength="80" placeholder="New section, e.g. Women aspirants" aria-label="New section name" class="min-w-[12rem] flex-1 {{ str_replace('w-full', '', $field) }}">
            <button class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"><i class="fas fa-plus mr-1"></i> Add section</button>
        </form>
    </div>

    <div class="mt-6 grid gap-3">
        @forelse($campaignTool->portfolioItems as $item)
            <details class="group rounded-2xl border border-zinc-800 bg-zinc-950/40" data-portfolio-item="{{ $item->id }}">
                <summary class="flex cursor-pointer list-none items-center gap-4 p-4">
                    @if($item->previewUrl())
                        <img src="{{ $item->previewUrl() }}" alt="" class="h-14 w-24 flex-none rounded-lg object-cover object-top bg-zinc-800">
                    @else
                        <span class="grid h-14 w-24 flex-none place-items-center rounded-lg bg-zinc-800 text-zinc-500"><i class="fas fa-globe"></i></span>
                    @endif
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-semibold text-white">{{ $item->title }}</span>
                        <span class="block truncate text-sm text-zinc-500">{{ $item->section }} &middot; {{ $item->host() }}</span>
                    </span>
                    @if($item->in_banner)<span class="rounded-full bg-amber-500/15 px-2 py-1 text-xs text-amber-300">Banner</span>@endif
                    <span class="rounded-full px-2 py-1 text-xs {{ $item->is_active ? 'bg-emerald-500/15 text-emerald-300' : 'bg-zinc-700 text-zinc-300' }}">{{ $item->is_active ? 'Shown' : 'Hidden' }}</span>
                    <i class="fas fa-chevron-down text-zinc-500 transition group-open:rotate-180"></i>
                </summary>
                <div class="border-t border-zinc-800 p-4">
                    <form method="POST" action="{{ route('campaign-tools.portfolio.update', [$campaignTool, $item]) }}" enctype="multipart/form-data" class="grid gap-3 md:grid-cols-2">
                        @csrf @method('PUT')
                        @include('campaign-tools._portfolio-fields', ['item' => $item, 'field' => $field, 'sectionNames' => $sectionNames])
                        @if($item->preview_image)
                            <label class="flex items-center gap-2 text-sm text-zinc-400"><input type="checkbox" name="remove_image" value="1" class="accent-red-500"> Remove the preview picture</label>
                        @endif
                        <div class="md:col-span-2 flex flex-wrap justify-end gap-3">
                            <button type="submit" form="portfolio-delete-{{ $item->id }}" class="rounded-xl border border-red-500/40 px-4 py-2 text-sm text-red-300 hover:bg-red-950/40">Delete</button>
                            <button class="rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Save website</button>
                        </div>
                    </form>
                    <form id="portfolio-delete-{{ $item->id }}" method="POST" action="{{ route('campaign-tools.portfolio.destroy', [$campaignTool, $item]) }}" onsubmit="return confirm('Remove {{ addslashes($item->title) }} from the portfolio?');">
                        @csrf @method('DELETE')
                    </form>
                </div>
            </details>
        @empty
            <p class="rounded-2xl border border-dashed border-zinc-700 p-6 text-center text-zinc-500">No websites yet. Add your first one below.</p>
        @endforelse
    </div>

    <form method="POST" action="{{ route('campaign-tools.portfolio.store', $campaignTool) }}" enctype="multipart/form-data" class="mt-6 grid gap-3 rounded-2xl border border-emerald-500/30 p-4 md:grid-cols-2" data-portfolio-add>
        @csrf
        <h3 class="md:col-span-2 text-lg font-semibold text-white">Add a website</h3>
        @include('campaign-tools._portfolio-fields', ['item' => null, 'field' => $field, 'sectionNames' => $sectionNames])
        <div class="md:col-span-2 flex justify-end">
            <button @disabled($sectionNames->isEmpty()) class="disabled:cursor-not-allowed disabled:opacity-40 rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700"><i class="fas fa-plus mr-1"></i> Add website</button>
        </div>
    </form>
</section>
