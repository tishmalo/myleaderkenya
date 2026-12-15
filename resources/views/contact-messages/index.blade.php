@extends('layouts.app')

@section('page_title', 'Contact Messages')

@section('content')
@php
    $badge = ['new' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30', 'read' => 'bg-zinc-800 text-zinc-300 border-zinc-700', 'archived' => 'bg-amber-500/10 text-amber-300 border-amber-500/30'];
    $current = $filters['status'] ?? '';
@endphp
<div class="max-w-6xl mx-auto">
    <div class="mb-6">
        <h1 class="text-3xl font-semibold flex items-center gap-3 text-white"><i class="fas fa-envelope text-emerald-500"></i> Contact Messages</h1>
        <p class="text-sm text-zinc-500 mt-2">Messages sent from the Contact Us page. New messages are marked read when opened.</p>
    </div>

    <div class="flex flex-wrap gap-2 mb-4">
        @foreach(['' => 'Inbox', 'new' => 'New', 'read' => 'Read', 'archived' => 'Archived'] as $key => $label)
            <a href="{{ route('contact-messages.index', array_filter(['status' => $key, 'search' => $filters['search'] ?? null])) }}"
               class="px-4 py-2 rounded-2xl text-sm font-medium flex items-center gap-2 {{ $current === $key ? 'bg-emerald-600 text-white' : 'bg-zinc-900 border border-zinc-800 text-zinc-300 hover:bg-zinc-800' }}">
                {{ $label }}
                @if($key !== '')<span class="text-xs opacity-80">{{ $counts[$key] ?? 0 }}</span>@endif
            </a>
        @endforeach
    </div>

    <form method="GET" class="mb-6 flex gap-3">
        @if($current)<input type="hidden" name="status" value="{{ $current }}">@endif
        <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search name, email, phone or message" class="flex-1 bg-zinc-900 border border-zinc-800 rounded-2xl px-4 py-3 text-white">
        <button class="px-5 rounded-2xl bg-emerald-600 text-white font-semibold hover:bg-emerald-700"><i class="fas fa-search mr-1"></i> Search</button>
    </form>

    <div class="bg-zinc-900 border border-zinc-800 rounded-3xl overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-zinc-950 text-zinc-400">
                <tr>
                    <th class="px-5 py-3 text-left">From</th>
                    <th class="px-5 py-3 text-left">Subject / message</th>
                    <th class="px-5 py-3 text-left">Received</th>
                    <th class="px-5 py-3 text-left">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-800">
                @forelse($messages as $message)
                    <tr class="hover:bg-zinc-800/60 cursor-pointer {{ $message->status === 'new' ? 'font-semibold' : '' }}" onclick="window.location='{{ route('contact-messages.show', $message) }}'">
                        <td class="px-5 py-4 align-top">
                            <a href="{{ route('contact-messages.show', $message) }}" class="text-white hover:text-emerald-400">{{ $message->name }}</a>
                            <div class="text-xs text-zinc-500 font-normal">{{ $message->email }}@if($message->phone) · {{ $message->phone }}@endif</div>
                        </td>
                        <td class="px-5 py-4 align-top">
                            <div class="text-white">{{ $message->subject ?: 'No subject' }}</div>
                            <div class="text-xs text-zinc-500 font-normal">{{ Str::limit($message->message, 110) }}</div>
                        </td>
                        <td class="px-5 py-4 align-top text-zinc-400 font-normal whitespace-nowrap">{{ $message->created_at->format('d M Y, H:i') }}</td>
                        <td class="px-5 py-4 align-top"><span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $badge[$message->status] ?? '' }}">{{ $statuses[$message->status] ?? $message->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-10 text-center text-zinc-500">No messages here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $messages->links() }}</div>
</div>
@endsection
