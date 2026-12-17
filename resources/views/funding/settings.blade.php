@extends('layouts.app')

@section('page_title', 'Support Page Settings')

@section('content')
<div class="max-w-5xl mx-auto">
    <div class="mb-6">
        <h1 class="text-3xl font-semibold flex items-center gap-3 text-white"><i class="fas fa-sliders text-emerald-500"></i> Page Settings &amp; Spending Limits</h1>
        <p class="text-sm text-zinc-500 mt-2">Choose what supporters see on an aspirant's public support page, and set the campaign spending limit for each political position.</p>
    </div>

    @include('funding._tabs')

    <form method="POST" action="{{ route('funding.settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="bg-zinc-900 border border-zinc-800 rounded-3xl p-6">
            <h2 class="text-lg font-semibold text-white"><i class="fas fa-eye mr-2 text-emerald-500"></i>What supporters see</h2>

            <label class="mt-5 flex items-start gap-3 cursor-pointer">
                <input type="hidden" name="show_charges" value="0">
                <input type="checkbox" name="show_charges" value="1" class="mt-1 h-4 w-4 accent-emerald-600" @checked(old('show_charges', $display['show_charges']))>
                <span>
                    <span class="block font-medium text-white">Show the charges breakdown</span>
                    <span class="block text-sm text-zinc-500">The "You pay / platform fee / goes to the campaign" breakdown under the amount, and the charges note. Charges still apply when this is off.</span>
                </span>
            </label>

            <label class="mt-5 flex items-start gap-3 cursor-pointer">
                <input type="hidden" name="show_spending_limit" value="0">
                <input type="checkbox" name="show_spending_limit" value="1" class="mt-1 h-4 w-4 accent-emerald-600" @checked(old('show_spending_limit', $display['show_spending_limit']))>
                <span>
                    <span class="block font-medium text-white">Show the campaign spending limit</span>
                    <span class="block text-sm text-zinc-500">Shown with how much has been raised against the limit, only for positions that have a limit below.</span>
                </span>
            </label>

            <div class="mt-5">
                <label class="block text-sm text-zinc-400 mb-2" for="spending_notice">Spending limit message</label>
                <textarea id="spending_notice" name="spending_notice" rows="3" maxlength="1000" placeholder="{{ $defaultNotice }}" class="w-full bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 text-white">{{ old('spending_notice', $display['spending_notice'] === $defaultNotice ? '' : $display['spending_notice']) }}</textarea>
                <p class="mt-2 text-xs text-zinc-500">Leave blank for the default shown above. Placeholders: <code>{position}</code>, <code>{limit}</code>, <code>{aspirant}</code>.</p>
            </div>
        </div>

        <div class="bg-zinc-900 border border-zinc-800 rounded-3xl overflow-hidden">
            <div class="p-6 pb-4">
                <h2 class="text-lg font-semibold text-white"><i class="fas fa-scale-balanced mr-2 text-emerald-500"></i>Campaign spending limits</h2>
                <p class="mt-1 text-sm text-zinc-500">The most an aspirant for each position may spend under the election campaign financing rules. Leave a position blank for no limit.</p>
            </div>
            <table class="w-full text-sm">
                <thead class="bg-zinc-950 text-zinc-400">
                    <tr>
                        <th class="px-6 py-3 text-left">Position</th>
                        <th class="px-6 py-3 text-left">Spending limit (KES)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800">
                    @forelse($positions as $position)
                        <tr>
                            <td class="px-6 py-3 text-white">{{ $position->name }}</td>
                            <td class="px-6 py-3">
                                <input type="number" name="limits[{{ $position->id }}]" min="0" step="1" value="{{ old('limits.'.$position->id, $position->campaign_spending_limit !== null ? (int) $position->campaign_spending_limit : '') }}" placeholder="No limit" aria-label="Spending limit for {{ $position->name }}" class="w-full max-w-xs bg-zinc-800 border border-zinc-700 rounded-xl px-3 py-2 text-white">
                                @error('limits.'.$position->id)<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="px-6 py-6 text-center text-zinc-500">No positions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <button type="submit" class="w-full rounded-2xl bg-emerald-600 py-4 font-semibold text-white hover:bg-emerald-700">
            <i class="fas fa-check mr-2"></i>Save Settings
        </button>
    </form>
</div>
@endsection
