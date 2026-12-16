@php
    $sourceType = old('source_type', $video?->source_type ?? \App\Models\Video::SOURCE_LINK);
    $inputClass = 'w-full bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 text-white focus:outline-none focus:border-emerald-500';
@endphp

@if($errors->any())
    <div class="mb-6 rounded-2xl border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-300">
        <ul class="list-disc pl-5 space-y-1">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="md:col-span-2">
        <label class="block text-sm text-zinc-400 mb-2">Title <span class="text-red-500">*</span></label>
        <input type="text" name="title" required maxlength="180" value="{{ old('title', $video?->title) }}" class="{{ $inputClass }}">
    </div>

    <div class="md:col-span-2" data-video-source>
        <span class="block text-sm text-zinc-400 mb-2">Video source <span class="text-red-500">*</span></span>
        <div class="flex flex-wrap gap-3">
            <label class="flex items-center gap-2 bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 cursor-pointer">
                <input type="radio" name="source_type" value="link" @checked($sourceType === 'link')> Link (YouTube, Facebook, TikTok, Vimeo or a video file URL)
            </label>
            <label class="flex items-center gap-2 bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 cursor-pointer">
                <input type="radio" name="source_type" value="upload" @checked($sourceType === 'upload')> Upload a file
            </label>
        </div>
    </div>

    <div class="md:col-span-2" data-source-panel="link" @if($sourceType !== 'link') hidden @endif>
        <label class="block text-sm text-zinc-400 mb-2">Video link</label>
        <input type="url" name="url" maxlength="500" value="{{ old('url', $video?->url) }}" placeholder="https://www.youtube.com/watch?v=..." class="{{ $inputClass }}">
        <p class="text-xs text-zinc-500 mt-2">YouTube, Vimeo, Facebook and TikTok links play on the site. Other links open in a new tab.</p>
    </div>

    <div class="md:col-span-2" data-source-panel="upload" @if($sourceType !== 'upload') hidden @endif>
        <label class="block text-sm text-zinc-400 mb-2">Video file</label>
        <input type="file" name="video_file" accept="video/mp4,video/webm,video/ogg,video/quicktime,video/x-m4v" class="{{ $inputClass }}">
        <p class="text-xs text-zinc-500 mt-2">
            MP4, WebM, Ogg or MOV, up to {{ $maxUploadMb }} MB.
            @if($video?->isUpload() && $video->file_path) A file is already uploaded; choose another only to replace it. @endif
        </p>
    </div>

    <div>
        <label class="block text-sm text-zinc-400 mb-2">Date of the video <span class="text-red-500">*</span></label>
        <input type="date" name="recorded_on" required max="{{ now()->toDateString() }}"
               value="{{ old('recorded_on', $video?->recorded_on?->toDateString() ?? now()->toDateString()) }}" class="{{ $inputClass }}">
        <p class="text-xs text-zinc-500 mt-2">Places the video on the public timeline.</p>
    </div>

    <div>
        <label class="block text-sm text-zinc-400 mb-2">Status</label>
        <select name="status" class="{{ $inputClass }}">
            <option value="draft" @selected(old('status', $video?->status ?? 'draft') === 'draft')>Draft</option>
            <option value="published" @selected(old('status', $video?->status) === 'published')>Published</option>
        </select>
    </div>

    <div class="md:col-span-2">
        <x-remote-multiselect
            name="candidates[]"
            label="Tagged Aspirants"
            :search-url="route('candidates.search')"
            :selected="$selectedCandidates"
            placeholder="Search aspirants by name or nickname..."
            empty-text="No matching aspirants found." />
    </div>

    <div class="md:col-span-2">
        <x-searchable-multiselect
            name="political_parties[]"
            label="Tagged Political Parties"
            :options="$politicalParties->map(fn ($party) => ['value' => $party->id, 'label' => trim($party->name . ($party->abbreviation ? ' (' . $party->abbreviation . ')' : ''))])"
            :selected="old('political_parties', $video?->politicalParties->pluck('id')->all() ?? [])"
            placeholder="Search political parties..."
            empty-text="No matching political parties found." />
    </div>

    <div class="md:col-span-2">
        <label class="block text-sm text-zinc-400 mb-2">Description</label>
        <textarea name="description" rows="5" maxlength="5000" class="{{ $inputClass }}">{{ old('description', $video?->description) }}</textarea>
    </div>

    <div class="md:col-span-2">
        <label class="block text-sm text-zinc-400 mb-2">Thumbnail image (optional)</label>
        <input type="file" name="thumbnail" accept="image/*" class="{{ $inputClass }}">
        <p class="text-xs text-zinc-500 mt-2">YouTube links get their thumbnail automatically.</p>
        @if($video?->thumbnail_path)
            <div class="mt-3 flex items-center gap-4">
                <img src="{{ $video->thumbnailUrl() }}" alt="" class="h-16 rounded-xl">
                <label class="flex items-center gap-2 text-sm text-zinc-400">
                    <input type="checkbox" name="remove_thumbnail" value="1"> Remove this thumbnail
                </label>
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
document.querySelectorAll('[data-video-source] input[name="source_type"]').forEach((radio) => {
    radio.addEventListener('change', () => {
        document.querySelectorAll('[data-source-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.sourcePanel !== radio.value;
        });
    });
});
</script>
@endpush
