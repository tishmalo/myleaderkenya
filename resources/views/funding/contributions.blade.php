@extends('layouts.app')

@section('page_title', 'Contributions')

@section('content')
@php
    $money = fn ($v) => 'KES '.number_format((float) $v, 2);
    $badges = ['paid' => 'bg-emerald-500/15 text-emerald-300', 'pending' => 'bg-amber-500/15 text-amber-300', 'failed' => 'bg-red-500/15 text-red-300'];
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-6">
        <h1 class="text-3xl font-semibold flex items-center gap-3 text-white"><i class="fas fa-receipt text-emerald-500"></i> Contributions</h1>
        <p class="text-sm text-zinc-500 mt-2">Every payment started through an aspirant's support page, with the charges kept and the amount credited to the aspirant.</p>
    </div>

    @include('funding._tabs')

    @if($verificationProblem)
        <div class="mb-4 rounded-2xl border border-amber-500/40 bg-amber-500/10 px-5 py-4 text-sm text-amber-200">
            <div class="font-semibold mb-1"><i class="fas fa-triangle-exclamation mr-1"></i> Payments cannot be checked with OneKitty</div>
            {{ $verificationProblem }}
        </div>
    @endif
    @error('contribution')
        <div class="mb-4 rounded-2xl border border-red-500/40 bg-red-500/10 px-5 py-4 text-sm text-red-200">{{ $message }}</div>
    @enderror

    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Reference, name, phone or M-Pesa code" class="flex-1 min-w-[220px] bg-zinc-900 border border-zinc-800 rounded-2xl px-4 py-3 text-white">
        <select name="status" class="bg-zinc-900 border border-zinc-800 rounded-2xl px-4 py-3 text-white">
            <option value="">All statuses</option>
            @foreach(['paid', 'pending', 'failed'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button class="bg-zinc-800 hover:bg-zinc-700 px-5 rounded-2xl text-sm font-medium">Filter</button>
    </form>

    <div class="bg-zinc-900 border border-zinc-800 rounded-3xl overflow-hidden">
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-zinc-950 text-zinc-400">
                <tr>
                    <th class="px-5 py-4 text-left">Reference</th>
                    <th class="px-5 py-4 text-left">Contributor</th>
                    <th class="px-5 py-4 text-left">Aspirant</th>
                    <th class="px-5 py-4 text-right">Amount</th>
                    <th class="px-5 py-4 text-right">Charges</th>
                    <th class="px-5 py-4 text-right">To aspirant</th>
                    <th class="px-5 py-4 text-left">Status</th>
                    <th class="px-5 py-4"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-800">
                @forelse($contributions as $contribution)
                    <tr class="align-top">
                        <td class="px-5 py-4">
                            <div class="font-mono text-zinc-200">{{ $contribution->reference }}</div>
                            <div class="text-xs text-zinc-500">{{ $contribution->created_at->format('d M Y H:i') }} · {{ $contribution->channelLabel() }}</div>
                            @if($contribution->transaction_code)<div class="text-xs text-zinc-400">Code: {{ $contribution->transaction_code }}</div>@endif
                        </td>
                        <td class="px-5 py-4">
                            <div class="text-white">{{ $contribution->contributor_name }} @if($contribution->is_anonymous)<span class="text-xs text-zinc-500">(anonymous)</span>@endif</div>
                            <div class="text-xs text-zinc-500">{{ $contribution->contributor_phone }}{{ $contribution->contributor_email ? ' · '.$contribution->contributor_email : '' }}</div>
                            <div class="text-xs text-zinc-500">{{ $contribution->user_id ? 'Has an account' : 'Guest' }}</div>
                        </td>
                        <td class="px-5 py-4 text-zinc-200">{{ $contribution->candidate?->name }}</td>
                        <td class="px-5 py-4 text-right text-zinc-200">{{ $money($contribution->amount) }}</td>
                        <td class="px-5 py-4 text-right text-zinc-400" title="@foreach((array) $contribution->fee_breakdown as $fee){{ $fee['name'] }} ({{ $fee['rate'] }}): {{ number_format($fee['amount'], 2) }}&#10;@endforeach">{{ $money($contribution->fees_total) }}</td>
                        <td class="px-5 py-4 text-right text-emerald-300">{{ $money($contribution->net_amount) }}</td>
                        <td class="px-5 py-4">
                            <span class="px-3 py-1 rounded-full text-xs {{ $badges[$contribution->status] ?? 'bg-zinc-700 text-zinc-300' }}">{{ ucfirst($contribution->status) }}</span>
                            @if($contribution->result_desc && $contribution->status !== 'paid')<div class="text-xs text-zinc-500 mt-2 max-w-[200px]">{{ $contribution->result_desc }}</div>@endif
                        </td>
                        <td class="px-5 py-4 text-right">
                            @if($contribution->status === 'pending' && auth()->user()->canAccess('funding.manage'))
                                <form method="POST" action="{{ route('funding.contributions.recheck', $contribution) }}">
                                    @csrf
                                    <button class="bg-zinc-800 hover:bg-zinc-700 rounded-xl px-3 py-2 text-xs font-medium whitespace-nowrap"><i class="fas fa-rotate mr-1"></i>Check with OneKitty</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-10 text-center text-zinc-500">No contributions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>
    <div class="mt-6">{{ $contributions->links() }}</div>
</div>
@endsection
