@extends('layouts.app')

@section('page_title', 'Contact Message')

@section('content')
<div class="max-w-4xl mx-auto">
    <a href="{{ route('contact-messages.index') }}" class="text-zinc-400 hover:text-white text-sm">&larr; All messages</a>

    <div class="mt-4 bg-zinc-900 border border-zinc-800 rounded-3xl p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-white">{{ $message->subject ?: 'No subject' }}</h1>
                <p class="text-sm text-zinc-500 mt-1">Received {{ $message->created_at->format('d M Y, H:i') }} ({{ $message->created_at->diffForHumans() }})</p>
            </div>
            <span class="inline-flex rounded-full border border-zinc-700 px-3 py-1 text-xs text-zinc-300">{{ $statuses[$message->status] ?? $message->status }}</span>
        </div>

        <dl class="mt-6 grid gap-4 sm:grid-cols-2 text-sm">
            <div><dt class="text-zinc-500">Name</dt><dd class="text-white">{{ $message->name }}</dd></div>
            <div><dt class="text-zinc-500">Email</dt><dd><a href="mailto:{{ $message->email }}" class="text-emerald-400 hover:text-emerald-300">{{ $message->email }}</a></dd></div>
            <div><dt class="text-zinc-500">Phone</dt><dd>@if($message->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $message->phone) }}" class="text-emerald-400 hover:text-emerald-300">{{ $message->phone }}</a>@else<span class="text-zinc-500">Not given</span>@endif</dd></div>
            <div><dt class="text-zinc-500">Organisation</dt><dd class="text-white">{{ $message->organization ?: '—' }}</dd></div>
            @if($message->user)
                <div><dt class="text-zinc-500">Signed-in account</dt><dd class="text-white">{{ $message->user->name }}</dd></div>
            @endif
            @if($message->handler)
                <div><dt class="text-zinc-500">Last handled by</dt><dd class="text-white">{{ $message->handler->name }}</dd></div>
            @endif
        </dl>

        <div class="mt-6 rounded-2xl border border-zinc-800 bg-zinc-950 p-5 text-zinc-200 whitespace-pre-line leading-relaxed">{{ $message->message }}</div>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.($message->subject ?: 'Your message to My Leader Kenya')) }}" class="px-4 py-2.5 rounded-2xl bg-emerald-600 text-white font-semibold hover:bg-emerald-700"><i class="fas fa-reply mr-1"></i> Reply by email</a>
            @if($message->phone)
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $message->phone) }}" class="px-4 py-2.5 rounded-2xl border border-zinc-700 text-zinc-200 hover:bg-zinc-800"><i class="fas fa-phone mr-1"></i> Call</a>
            @endif
        </div>
    </div>

    @if(auth()->user()?->canAccess('contact-messages.manage'))
        <form method="POST" action="{{ route('contact-messages.update', $message) }}" class="mt-6 bg-zinc-900 border border-zinc-800 rounded-3xl p-6">
            @csrf
            @method('PATCH')
            <h2 class="text-lg font-semibold text-white">Follow-up</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-[200px_1fr]">
                <div>
                    <label class="block text-sm text-zinc-400 mb-2" for="status">Status</label>
                    <select id="status" name="status" class="w-full bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 text-white">
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" @selected($message->status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm text-zinc-400 mb-2" for="admin_note">Internal note</label>
                    <textarea id="admin_note" name="admin_note" rows="3" maxlength="2000" placeholder="Only admins see this" class="w-full bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 text-white">{{ old('admin_note', $message->admin_note) }}</textarea>
                </div>
            </div>
            <div class="mt-4 flex flex-wrap gap-3">
                <button class="px-5 py-2.5 rounded-2xl bg-emerald-600 text-white font-semibold hover:bg-emerald-700"><i class="fas fa-check mr-1"></i> Save</button>
            </div>
        </form>

        <form method="POST" action="{{ route('contact-messages.destroy', $message) }}" class="mt-4 text-right" onsubmit="return confirm('Delete this message permanently?')">
            @csrf
            @method('DELETE')
            <button class="text-sm text-red-400 hover:text-red-300"><i class="fas fa-trash mr-1"></i> Delete message</button>
        </form>
    @endif
</div>
@endsection
