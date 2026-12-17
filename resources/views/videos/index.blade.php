@extends('layouts.app')

@section('page_title', 'Videos')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="flex flex-wrap justify-between items-center gap-4 mb-8">
        <div>
            <h1 class="text-3xl font-semibold flex items-center gap-3 text-white">
                <i class="fas fa-video text-emerald-500"></i> Videos
            </h1>
            <p class="text-sm text-zinc-500 mt-2">Uploaded files and video links, tagged with the aspirants and parties in them. Published videos appear on the public <a href="{{ route('videos.public') }}" target="_blank" class="text-emerald-400 hover:underline">videos page</a>.</p>
        </div>
        <a href="{{ route('videos.create') }}" class="bg-emerald-600 hover:bg-emerald-700 px-6 py-3 rounded-2xl text-sm font-medium flex items-center gap-2">
            <i class="fas fa-plus"></i> Add Video
        </a>
    </div>

    <form method="GET" class="mb-6 grid grid-cols-1 md:grid-cols-4 gap-3">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search title or description"
               class="md:col-span-2 bg-zinc-900 border border-zinc-800 rounded-2xl px-4 py-3 text-white focus:outline-none focus:border-emerald-500">
        <select name="status" class="bg-zinc-900 border border-zinc-800 rounded-2xl px-4 py-3 text-white">
            <option value="">All statuses</option>
            <option value="published" @selected(request('status') === 'published')>Published</option>
            <option value="draft" @selected(request('status') === 'draft')>Draft</option>
        </select>
        <div class="flex gap-3">
            <select name="political_party_id" class="flex-1 min-w-0 bg-zinc-900 border border-zinc-800 rounded-2xl px-4 py-3 text-white">
                <option value="">All parties</option>
                @foreach($politicalParties as $party)
                    <option value="{{ $party->id }}" @selected((string) request('political_party_id') === (string) $party->id)>{{ $party->name }}</option>
                @endforeach
            </select>
            <button class="bg-zinc-800 hover:bg-zinc-700 px-5 rounded-2xl text-sm font-medium">Filter</button>
        </div>
    </form>

    <div class="bg-zinc-900 border border-zinc-800 rounded-3xl overflow-hidden">
        <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-zinc-950">
                <tr>
                    <th class="px-6 py-4 text-left">Video</th>
                    <th class="px-6 py-4 text-left">Source</th>
                    <th class="px-6 py-4 text-left">Tagged Aspirants</th>
                    <th class="px-6 py-4 text-left">Tagged Parties</th>
                    <th class="px-6 py-4 text-center">Impressions</th>
                    <th class="px-6 py-4 text-center">Status</th>
                    <th class="px-6 py-4 text-center">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-800">
                @forelse($videos as $video)
                <tr class="hover:bg-zinc-800/70">
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-4">
                            <div class="w-24 h-14 rounded-xl overflow-hidden bg-zinc-800 flex items-center justify-center flex-none">
                                @if($video->thumbnailUrl())
                                    <img src="{{ $video->thumbnailUrl() }}" alt="" class="w-full h-full object-cover" loading="lazy">
                                @else
                                    <i class="fas fa-film text-zinc-600"></i>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="font-medium text-white">{{ $video->title }}</p>
                                <p class="text-xs text-zinc-500">{{ $video->recorded_on->format('d M Y') }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-sm text-zinc-400">{{ $video->providerLabel() }}</td>
                    <td class="px-6 py-4 text-sm text-zinc-400">{{ $video->candidates->pluck('name')->join(', ') ?: '—' }}</td>
                    <td class="px-6 py-4 text-sm text-zinc-400">{{ $video->politicalParties->map(fn ($party) => $party->abbreviation ?: $party->name)->join(', ') ?: '—' }}</td>
                    <td class="px-6 py-4 text-center text-sm text-zinc-300">{{ number_format($video->views) }}</td>
                    <td class="px-6 py-4 text-center">
                        @if($video->isPublished())
                            <span class="px-3 py-1 text-xs font-medium rounded-full bg-emerald-500/20 text-emerald-400">Published</span>
                        @else
                            <span class="px-3 py-1 text-xs font-medium rounded-full bg-orange-500/20 text-orange-400">Draft</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-center whitespace-nowrap">
                        @if($video->isPublished())
                            <a href="{{ route('videos.public.show', $video) }}" target="_blank" class="text-zinc-400 hover:text-white mx-2" title="View on site"><i class="fas fa-up-right-from-square"></i></a>
                        @endif
                        <a href="{{ route('videos.edit', $video) }}" class="text-blue-400 hover:text-blue-500 mx-2" title="Edit"><i class="fas fa-edit"></i></a>
                        <button type="button" class="text-red-400 hover:text-red-500 mx-2" title="Delete"
                                onclick='showDeleteModal(@json(route('videos.destroy', $video)), @json('Delete the video "'.$video->title.'"?'))'>
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-16 text-zinc-500">No videos yet. Add the first one.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>

    <div class="mt-8 flex justify-center">{{ $videos->links() }}</div>
</div>
@endsection
