{{-- One portfolio website's fields. $item is null on the add form, which keeps old input after a failed save. --}}
@php $value = fn (string $key, $default = null) => $item ? $item->{$key} : old($key, $default); @endphp
<label class="text-sm text-zinc-400">Website name
    <input name="title" value="{{ $value('title') }}" required maxlength="150" class="mt-1 {{ $field }}" placeholder="e.g. Jane Doe for Governor">
</label>
<label class="text-sm text-zinc-400">Website link
    <input type="url" name="website_url" value="{{ $value('website_url') }}" required maxlength="500" class="mt-1 {{ $field }}" placeholder="https://janedoe.co.ke">
</label>
<label class="text-sm text-zinc-400">Section
    <input name="section" value="{{ $value('section') }}" required maxlength="80" list="portfolio-sections" class="mt-1 {{ $field }}" placeholder="e.g. Governor campaigns">
</label>
<label class="text-sm text-zinc-400">Preview picture (screenshot of the site)
    <input type="file" name="preview_image" accept="image/png,image/jpeg,image/webp" class="mt-1 {{ $field }} file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-600 file:px-3 file:py-1 file:text-white">
</label>
<label class="md:col-span-2 text-sm text-zinc-400">Short description
    <textarea name="description" rows="2" maxlength="500" class="mt-1 {{ $field }}" placeholder="What the site does: manifesto, events, volunteer sign-up…">{{ $value('description') }}</textarea>
</label>
<div class="md:col-span-2 flex flex-wrap items-center gap-5 text-sm text-zinc-300">
    <label class="flex items-center gap-2"><input type="checkbox" name="in_banner" value="1" class="accent-amber-500" @checked($value('in_banner', false))> Show in top banners</label>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" class="accent-emerald-500" @checked($value('is_active', true))> Shown on the page</label>
    <label class="flex items-center gap-2">Order <input type="number" min="0" name="sort_order" value="{{ $value('sort_order', 0) }}" class="w-20 {{ $field }}"></label>
</div>
