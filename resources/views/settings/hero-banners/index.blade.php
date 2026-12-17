@extends('layouts.app')

@section('page_title', 'Home Banners')

@section('content')
@php
    $field = 'w-full bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 text-white focus:outline-none focus:border-emerald-500';
    $shownCount = $banners->where('is_active', true)->count();
@endphp
<div class="mx-auto w-full max-w-6xl space-y-8" data-hero-banners-admin>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="flex items-center gap-3 text-3xl font-semibold text-white">
                <i class="fas fa-images text-emerald-500"></i> Home Banners
            </h1>
            <p class="mt-2 max-w-3xl text-sm text-zinc-400">
                The background pictures behind the home page banner, where the video and latest news show. The ones switched on
                fade from one to the next every few seconds, in the order below.
            </p>
        </div>
        <a href="{{ route('landing') }}" target="_blank" rel="noopener"
           class="inline-flex items-center gap-2 rounded-2xl border border-zinc-700 px-5 py-2.5 text-sm font-medium text-zinc-200 hover:bg-zinc-800">
            <i class="fas fa-eye"></i> See on home page
            <span class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-xs font-semibold text-emerald-300">{{ $usingDefaults ? 'built-in pictures' : $shownCount.' shown' }}</span>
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

    @if($usingDefaults)
        <div class="rounded-3xl border border-amber-700/50 bg-amber-950/30 p-5" data-hero-defaults>
            <p class="text-sm text-amber-100"><strong>The home page is showing its built-in pictures.</strong> Add a picture below and switch it on to replace them.</p>
            <div class="mt-4 grid grid-cols-5 gap-3">
                @foreach($defaultImages as $path)
                    <img src="{{ asset($path) }}" alt="" class="aspect-video w-full rounded-xl object-cover opacity-80" loading="lazy">
                @endforeach
            </div>
        </div>
    @endif

    @if($banners->isNotEmpty())
        <form method="POST" action="{{ route('hero-banners.update') }}" class="overflow-hidden rounded-3xl border border-zinc-800 bg-zinc-900">
            @csrf
            @method('PUT')
            <div class="divide-y divide-zinc-800">
                @foreach($banners as $banner)
                    <div class="grid items-center gap-4 p-4 md:grid-cols-[240px_1fr_auto_auto_auto]" data-hero-banner="{{ $banner->id }}">
                        <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->alt_text }}" class="aspect-video w-full rounded-2xl bg-zinc-800 object-cover {{ $banner->is_active ? '' : 'opacity-40' }}" loading="lazy">
                        <div>
                            <label for="alt-{{ $banner->id }}" class="mb-2 block text-sm text-zinc-400">What the picture shows <span class="text-zinc-600">(for screen readers and search)</span></label>
                            <input id="alt-{{ $banner->id }}" type="text" name="banners[{{ $banner->id }}][alt_text]" value="{{ old("banners.{$banner->id}.alt_text", $banner->alt_text) }}" maxlength="150"
                                   placeholder="e.g. Voters queueing in Nyeri" class="{{ $field }} py-2.5">
                        </div>
                        <label class="flex items-center gap-2 text-sm text-zinc-300">
                            <input type="hidden" name="banners[{{ $banner->id }}][is_active]" value="0">
                            <input type="checkbox" name="banners[{{ $banner->id }}][is_active]" value="1" @checked(old("banners.{$banner->id}.is_active", $banner->is_active)) class="h-5 w-5 accent-emerald-500"> Show
                        </label>
                        <label class="flex items-center gap-2 text-sm text-zinc-300">Order
                            <input type="number" name="banners[{{ $banner->id }}][sort_order]" value="{{ old("banners.{$banner->id}.sort_order", $banner->sort_order) }}" min="0" max="999"
                                   aria-label="Order" class="w-20 rounded-2xl border border-zinc-700 bg-zinc-800 px-3 py-2.5 text-center text-white focus:border-emerald-500 focus:outline-none">
                        </label>
                        <button type="submit" form="delete-banner-{{ $banner->id }}" title="Remove this picture"
                                class="grid h-10 w-10 place-items-center rounded-xl border border-red-800/70 text-red-300 hover:bg-red-950/60"><i class="fas fa-trash"></i><span class="sr-only">Remove</span></button>
                    </div>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-800 px-5 py-4">
                <p class="text-xs text-zinc-500">Lower order numbers show first. With none switched on, the built-in pictures come back.</p>
                <button type="submit" class="rounded-2xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-700">
                    <i class="fas fa-floppy-disk mr-1"></i> Save banners
                </button>
            </div>
        </form>

        @foreach($banners as $banner)
            <form id="delete-banner-{{ $banner->id }}" method="POST" action="{{ route('hero-banners.destroy', $banner) }}" class="hidden"
                  onsubmit="return confirm('Remove this banner picture? It is deleted for good.');">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    @endif

    <form method="POST" action="{{ route('hero-banners.store') }}" enctype="multipart/form-data" class="rounded-3xl border border-zinc-800 bg-zinc-900 p-6" data-add-hero-banner>
        @csrf
        <h2 class="text-lg font-semibold text-white">Add a banner picture</h2>
        <p class="mt-1 text-sm text-zinc-400">A wide landscape photo, ideally 1920 × 1080 pixels and under 1 MB so the home page loads fast (6 MB at most). Text sits on the left, so keep the main subject in the centre or right.</p>
        <div class="mt-5 grid gap-4 md:grid-cols-[1fr_1fr_auto]">
            <div>
                <label for="newBannerImage" class="mb-2 block text-sm text-zinc-400">Picture</label>
                <input id="newBannerImage" type="file" name="image" accept="image/jpeg,image/png,image/webp" required
                       class="{{ $field }} py-2 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-600 file:px-3 file:py-1 file:text-white">
            </div>
            <div>
                <label for="newBannerAlt" class="mb-2 block text-sm text-zinc-400">What it shows <span class="text-zinc-600">(optional)</span></label>
                <input id="newBannerAlt" type="text" name="alt_text" value="{{ old('alt_text') }}" maxlength="150" placeholder="e.g. Supporters at a rally in Kisumu" class="{{ $field }}">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full rounded-2xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-700">
                    <i class="fas fa-upload mr-1"></i> Upload
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
