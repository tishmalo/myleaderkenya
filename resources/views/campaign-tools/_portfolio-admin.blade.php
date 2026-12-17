{{-- Portfolio websites for a showcase campaign tool. Each website is filed under a section; ticked ones rotate in the top banners. --}}
@php
    $portfolioErrors = $errors->portfolio;
    $sections = $campaignTool->portfolioItems->pluck('section')->unique()->sort()->values();
    $field = 'w-full bg-zinc-800 border border-zinc-700 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-emerald-500';
@endphp
<section id="portfolio" class="mt-8 bg-zinc-900 border border-zinc-800 rounded-3xl p-8" data-portfolio-admin>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-2xl font-semibold text-white">Portfolio websites</h2>
            <p class="mt-2 max-w-2xl text-zinc-400">Each website shows on the service page under its section, such as "Governor campaigns" or "Party websites". Visitors can open a website full screen and minimise it to compare others. Tick <strong class="text-zinc-200">Show in top banners</strong> on your best work; it needs a preview picture.</p>
        </div>
        <a href="{{ route('campaign-tools.show', $campaignTool->slug) }}" target="_blank" rel="noopener" class="rounded-xl border border-zinc-700 px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-800"><i class="fas fa-up-right-from-square mr-1"></i> View page</a>
    </div>

    @if($portfolioErrors->any())
        <div class="mt-5 rounded-2xl border border-red-500/40 bg-red-950/40 px-5 py-4 text-red-200">
            <p class="font-semibold">The website was not saved:</p>
            <ul class="mt-2 list-disc pl-5 text-sm">@foreach($portfolioErrors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <datalist id="portfolio-sections">
        @foreach($sections as $section)<option value="{{ $section }}"></option>@endforeach
    </datalist>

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
                        @include('campaign-tools._portfolio-fields', ['item' => $item, 'field' => $field])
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
        @include('campaign-tools._portfolio-fields', ['item' => null, 'field' => $field])
        <div class="md:col-span-2 flex justify-end">
            <button class="rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700"><i class="fas fa-plus mr-1"></i> Add website</button>
        </div>
    </form>
</section>
