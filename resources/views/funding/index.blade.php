@extends('layouts.app')

@section('page_title', 'Aspirant Funding')

@section('content')
@php $money = fn ($v) => 'KES '.number_format((float) $v, 2); @endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-6">
        <h1 class="text-3xl font-semibold flex items-center gap-3 text-white">
            <i class="fas fa-hand-holding-dollar text-emerald-500"></i> Aspirant Funding
        </h1>
        <p class="text-sm text-zinc-500 mt-2">Supporters contribute to aspirants through the platform's OneKitty kitty. The platform keeps the charges set under <a href="{{ route('funding.charges') }}" class="text-emerald-400 hover:underline">Charges &amp; Fees</a>; the rest is the aspirant's balance, withdrawn against a stated usage.</p>
    </div>

    @include('funding._tabs')

    <div class="mb-6 rounded-3xl border {{ $kitty['configured'] ? 'border-zinc-800 bg-zinc-900' : 'border-amber-500/40 bg-amber-500/10' }} p-5 text-sm">
        <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
            <span class="font-semibold text-white"><i class="fas fa-plug mr-2 {{ $kitty['configured'] ? 'text-emerald-400' : 'text-amber-400' }}"></i>OneKitty {{ $kitty['configured'] ? 'connected' : 'not configured' }}</span>
            <span class="text-zinc-400">Kitty ID: <span class="text-zinc-200">{{ $kitty['kitty_id'] ?? '—' }}</span></span>
            <span class="text-zinc-400">Payments confirmed by: <span class="text-zinc-200">the OneKitty callback</span></span>
        </div>
        <div class="mt-3 text-zinc-400">Register this callback URL with OneKitty; contributions are marked paid or failed when OneKitty calls it: <code class="select-all text-zinc-200 break-all">{{ $kitty['callback_url'] }}</code></div>
        @unless($kitty['configured'])
            <div class="mt-2 text-amber-200">Set ONEKITTY_KITTY_ID and ONEKITTY_AUTH_CODE in the server environment to accept contributions.</div>
        @endunless
    </div>

    <div class="mb-6 rounded-3xl border border-zinc-800 bg-zinc-900 p-5 text-sm" data-callback-log>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-white"><i class="fas fa-satellite-dish mr-2 text-emerald-400"></i>OneKitty callbacks received</h2>
            <span class="text-xs text-zinc-500">Every call OneKitty makes to the callback URL, newest first</span>
        </div>
        @if($callbackLogs->isEmpty())
            <p class="mt-3 text-amber-200"><i class="fas fa-triangle-exclamation mr-1"></i>No callback has ever reached this site. OneKitty has not been given the callback URL above, or cannot reach it. Until it calls, contributions stay pending.</p>
        @else
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="text-zinc-500"><tr><th class="text-left py-2 pr-4">When</th><th class="text-left py-2 pr-4">Result</th><th class="text-left py-2 pr-4">Code</th><th class="text-left py-2 pr-4">Reference</th><th class="text-left py-2">From IP</th></tr></thead>
                    <tbody class="divide-y divide-zinc-800">
                        @foreach($callbackLogs as $log)
                            <tr>
                                <td class="py-2 pr-4 text-zinc-300 whitespace-nowrap">{{ $log->created_at?->timezone('Africa/Nairobi')->format('d M Y H:i:s') }}</td>
                                <td class="py-2 pr-4 {{ in_array($log->result, ['paid', 'already-paid'], true) ? 'text-emerald-300' : (in_array($log->result, ['forbidden', 'unknown', 'mismatch', 'ignored'], true) ? 'text-amber-300' : 'text-zinc-300') }}">{{ $log->resultLabel() }}</td>
                                <td class="py-2 pr-4 text-zinc-400">{{ $log->result_code ?? '—' }}@if(data_get($log->payload, 'result_desc')) · {{ \Illuminate\Support\Str::limit(data_get($log->payload, 'result_desc'), 60) }}@endif</td>
                                <td class="py-2 pr-4 text-zinc-300">{{ $log->reference ?? '—' }}</td>
                                <td class="py-2 text-zinc-500">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
        @foreach([
            ['Raised', $money($totals['raised']), $totals['contributions'].' contributions'],
            ['Platform charges', $money($totals['fees'] + $totals['withdrawal_fees']), $money($totals['fees']).' contributions · '.$money($totals['withdrawal_fees']).' withdrawals'],
            ['Credited to aspirants', $money($totals['net']), 'after charges'],
            ['Paid out', $money($totals['paid_out']), 'withdrawals paid'],
            ['Waiting', $totals['pending_withdrawals'].' withdrawals', $totals['pending_contributions'].' payments pending'],
        ] as [$label, $value, $hint])
            <div class="bg-zinc-900 border border-zinc-800 rounded-3xl p-5">
                <div class="text-xs uppercase tracking-wider text-zinc-500">{{ $label }}</div>
                <div class="text-xl font-semibold text-white mt-2">{{ $value }}</div>
                <div class="text-xs text-zinc-500 mt-1">{{ $hint }}</div>
            </div>
        @endforeach
    </div>

    @if(auth()->user()->canAccess('funding.manage'))
    <form method="POST" action="{{ route('funding.accounts.store') }}" class="mb-8 bg-zinc-900 border border-zinc-800 rounded-3xl p-5 grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
        @csrf
        <div class="md:col-span-2">
            <label class="block text-xs uppercase tracking-wider text-zinc-500 mb-2">Open contributions for an aspirant</label>
            <select name="candidate_id" required class="w-full bg-zinc-950 border border-zinc-800 rounded-2xl px-4 py-3 text-white">
                <option value="">Choose aspirant…</option>
                @foreach($candidates as $candidate)
                    <option value="{{ $candidate->id }}">{{ $candidate->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs uppercase tracking-wider text-zinc-500 mb-2">Goal (KES, optional)</label>
            <input type="number" name="goal_amount" min="0" class="w-full bg-zinc-950 border border-zinc-800 rounded-2xl px-4 py-3 text-white">
        </div>
        <div class="md:col-span-2">
            <label class="block text-xs uppercase tracking-wider text-zinc-500 mb-2">Note (optional)</label>
            <input type="text" name="admin_note" maxlength="500" class="w-full bg-zinc-950 border border-zinc-800 rounded-2xl px-4 py-3 text-white">
        </div>
        <button class="bg-emerald-600 hover:bg-emerald-700 px-5 py-3 rounded-2xl text-sm font-medium"><i class="fas fa-toggle-on mr-2"></i>Activate</button>
    </form>
    @endif

    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search aspirant" class="flex-1 min-w-[200px] bg-zinc-900 border border-zinc-800 rounded-2xl px-4 py-3 text-white">
        <select name="status" class="bg-zinc-900 border border-zinc-800 rounded-2xl px-4 py-3 text-white">
            <option value="">All statuses</option>
            @foreach($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }} ({{ $counts[$status] ?? 0 }})</option>
            @endforeach
        </select>
        <button class="bg-zinc-800 hover:bg-zinc-700 px-5 rounded-2xl text-sm font-medium">Filter</button>
    </form>

    <div class="bg-zinc-900 border border-zinc-800 rounded-3xl overflow-hidden">
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-zinc-950 text-zinc-400">
                <tr>
                    <th class="px-5 py-4 text-left">Aspirant</th>
                    <th class="px-5 py-4 text-left">Status</th>
                    <th class="px-5 py-4 text-right">Raised</th>
                    <th class="px-5 py-4 text-right">Net</th>
                    <th class="px-5 py-4 text-right">Withdrawn</th>
                    <th class="px-5 py-4 text-left">Aspirant's pitch / note</th>
                    <th class="px-5 py-4 text-left">Change</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-800">
                @forelse($accounts as $account)
                    @php
                        $badge = ['requested' => 'bg-amber-500/15 text-amber-300', 'active' => 'bg-emerald-500/15 text-emerald-300', 'paused' => 'bg-zinc-700 text-zinc-300', 'closed' => 'bg-red-500/15 text-red-300'][$account->status] ?? 'bg-zinc-700 text-zinc-300';
                    @endphp
                    <tr class="align-top">
                        <td class="px-5 py-4">
                            <div class="font-medium text-white">{{ $account->candidate?->name ?? 'Deleted aspirant' }}</div>
                            <div class="text-xs text-zinc-500">{{ $account->candidate?->position?->name }}</div>
                            @if($account->candidate?->slug)
                                <a href="{{ route('aspirants.support', $account->candidate) }}" target="_blank" class="text-xs text-emerald-400 hover:underline">Support page</a>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            <span class="px-3 py-1 rounded-full text-xs {{ $badge }}">{{ ucfirst($account->status) }}</span>
                            <div class="text-xs text-zinc-500 mt-2">{{ $account->status === 'requested' ? 'Asked '.$account->requested_at?->diffForHumans() : ($account->activated_at ? 'Opened '.$account->activated_at->format('d M Y') : '') }}</div>
                            @if($account->latestAgreement)
                                <a href="{{ route('funding.agreements.show', $account->latestAgreement) }}" target="_blank" data-agreement-link
                                   class="mt-2 inline-flex items-center gap-1 text-xs text-emerald-400 hover:underline"
                                   title="Signed by {{ $account->latestAgreement->signed_name }}, version {{ $account->latestAgreement->version }}">
                                    <i class="fas fa-file-signature"></i> Undertaking signed {{ $account->latestAgreement->signed_at->format('d M Y') }}
                                </a>
                            @else
                                <div class="mt-2 text-xs text-amber-300" data-agreement-missing><i class="fas fa-triangle-exclamation"></i> No signed undertaking</div>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right text-zinc-200">{{ $money($account->raised_total) }}</td>
                        <td class="px-5 py-4 text-right text-zinc-200">{{ $money($account->net_total) }}</td>
                        <td class="px-5 py-4 text-right text-zinc-200">{{ $money($account->withdrawn_total) }}</td>
                        <td class="px-5 py-4 text-zinc-400 max-w-sm">
                            <div class="line-clamp-3">{{ $account->pitch ?: '—' }}</div>
                            @if($account->goal_amount)<div class="text-xs mt-1">Goal: {{ $money($account->goal_amount) }}</div>@endif
                            @if($account->admin_note)<div class="text-xs mt-1 text-zinc-500">Note: {{ $account->admin_note }}</div>@endif
                        </td>
                        <td class="px-5 py-4">
                            @if(auth()->user()->canAccess('funding.manage'))
                            <form method="POST" action="{{ route('funding.accounts.update', $account) }}" class="flex flex-col gap-2 min-w-[180px]">
                                @csrf @method('PATCH')
                                <select name="status" class="bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-white">
                                    @foreach($statuses as $status)
                                        <option value="{{ $status }}" @selected($account->status === $status)>{{ ucfirst($status) }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="admin_note" value="{{ $account->admin_note }}" maxlength="500" placeholder="Note" class="bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-white">
                                <button class="bg-zinc-800 hover:bg-zinc-700 rounded-xl px-3 py-2 text-xs font-medium">Save</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-10 text-center text-zinc-500">No aspirant has contributions switched on yet. Activate one above, or wait for aspirants to ask from their dashboard.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>
    <div class="mt-6">{{ $accounts->links() }}</div>
</div>
@endsection
