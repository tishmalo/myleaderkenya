@extends('layouts.app')

@section('page_title', 'Withdrawals')

@section('content')
@php
    $money = fn ($v) => 'KES '.number_format((float) $v, 2);
    $badges = ['pending' => 'bg-amber-500/15 text-amber-300', 'approved' => 'bg-sky-500/15 text-sky-300', 'paid' => 'bg-emerald-500/15 text-emerald-300', 'rejected' => 'bg-red-500/15 text-red-300', 'cancelled' => 'bg-zinc-700 text-zinc-300'];
    $canReview = auth()->user()->canAccess('funding.withdrawals');
@endphp
<div class="max-w-7xl mx-auto">
    <div class="mb-6">
        <h1 class="text-3xl font-semibold flex items-center gap-3 text-white"><i class="fas fa-money-bill-transfer text-emerald-500"></i> Withdrawals</h1>
        <p class="text-sm text-zinc-500 mt-2">Aspirants ask to withdraw from their balance and say what the money is for. OneKitty has no payout API: send the money from the kitty (the amount after any withdrawal fees), then mark the request paid with the M-Pesa or bank reference. The payout is then drawn from the aspirant's oldest contributions, and those contributors can see what it paid for.</p>
    </div>

    @include('funding._tabs')

    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <select name="status" class="bg-zinc-900 border border-zinc-800 rounded-2xl px-4 py-3 text-white">
            <option value="">All statuses</option>
            @foreach(array_keys($badges) as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button class="bg-zinc-800 hover:bg-zinc-700 px-5 rounded-2xl text-sm font-medium">Filter</button>
    </form>

    <div class="grid gap-4">
        @forelse($withdrawals as $withdrawal)
            <div class="bg-zinc-900 border border-zinc-800 rounded-3xl p-5">
                <div class="flex flex-wrap justify-between gap-4">
                    <div>
                        <div class="text-lg font-semibold text-white">{{ $money($withdrawal->amount) }} <span class="text-sm font-normal text-zinc-400">· {{ $withdrawal->candidate?->name }}</span></div>
                        <div class="text-xs text-zinc-500 mt-1">Requested {{ $withdrawal->created_at->format('d M Y H:i') }} by {{ $withdrawal->requester?->name ?? '—' }}</div>
                        @if((float) $withdrawal->fees_total > 0)
                            <div class="text-xs text-zinc-400 mt-1">
                                Fees {{ $money($withdrawal->fees_total) }}
                                (@foreach((array) $withdrawal->fee_breakdown as $fee){{ $fee['name'] }} {{ $fee['rate'] }}@if(! $loop->last), @endif @endforeach)
                                · <span class="text-emerald-300 font-semibold">pay out {{ $money($withdrawal->payoutAmount()) }}</span>
                            </div>
                        @endif
                    </div>
                    <span class="self-start px-3 py-1 rounded-full text-xs {{ $badges[$withdrawal->status] ?? '' }}">{{ ucfirst($withdrawal->status) }}</span>
                </div>
                <div class="grid md:grid-cols-3 gap-4 mt-4 text-sm">
                    <div class="md:col-span-2">
                        <div class="text-xs uppercase tracking-wider text-zinc-500">Usage · {{ $withdrawal->usageLabel() }}</div>
                        <p class="text-zinc-200 mt-1 whitespace-pre-line">{{ $withdrawal->usage_description }}</p>
                        @if($withdrawal->receipts->isNotEmpty())
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach($withdrawal->receipts as $receipt)
                                    @if($receipt->fileUrl())
                                        <a href="{{ $receipt->fileUrl() }}" target="_blank" class="px-3 py-1 rounded-xl bg-zinc-800 text-xs text-zinc-200 hover:bg-zinc-700"><i class="fas fa-paperclip mr-1"></i>{{ $receipt->original_name ?: 'Receipt' }}</a>
                                    @endif
                                    @if($receipt->note)<span class="px-3 py-1 rounded-xl bg-zinc-800 text-xs text-zinc-400">{{ $receipt->note }}</span>@endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wider text-zinc-500">Pay to · {{ $withdrawal->payoutMethodLabel() }}</div>
                        <p class="text-zinc-200 mt-1 break-words">{{ $withdrawal->payout_account }}</p>
                        @if($withdrawal->payout_reference)<p class="text-xs text-emerald-300 mt-2">Paid · ref {{ $withdrawal->payout_reference }} · {{ $withdrawal->paid_at?->format('d M Y') }}</p>@endif
                        @if($withdrawal->admin_note)<p class="text-xs text-zinc-400 mt-2">Note: {{ $withdrawal->admin_note }}</p>@endif
                    </div>
                </div>

                @if($withdrawal->status === 'approved')
                    {{-- Approving does not move money: OneKitty has no payout API, so the admin sends it by hand. --}}
                    <div class="mt-5 rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-100" data-payout-steps>
                        <p class="font-semibold text-amber-300"><i class="fas fa-triangle-exclamation mr-1"></i> Approved, but not sent yet. This site cannot send money.</p>
                        <ol class="mt-2 list-decimal pl-5 space-y-1 text-amber-50/90">
                            <li>In OneKitty, withdraw <strong>{{ $money($withdrawal->payoutAmount()) }}</strong> from the kitty to <strong>{{ $withdrawal->payoutMethodLabel() }} {{ $withdrawal->payout_account }}</strong>.</li>
                            <li>Copy the M-Pesa (or bank) confirmation code from that payment.</li>
                            <li>Enter it below and click <strong>Mark paid</strong>. The aspirant and their contributors are then told.</li>
                        </ol>
                    </div>
                @endif

                @if($canReview && in_array($withdrawal->status, ['pending', 'approved'], true))
                    <div class="mt-5 pt-4 border-t border-zinc-800 flex flex-wrap gap-3 items-end">
                        @if($withdrawal->status === 'pending')
                            <form method="POST" action="{{ route('funding.withdrawals.review', $withdrawal) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="action" value="approve">
                                <button class="bg-sky-600 hover:bg-sky-700 rounded-xl px-4 py-2 text-xs font-medium text-white">Approve</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('funding.withdrawals.review', $withdrawal) }}" class="flex flex-wrap gap-2 items-end">
                            @csrf @method('PATCH')
                            <input type="hidden" name="action" value="pay">
                            <input type="text" name="payout_reference" required maxlength="120" placeholder="Payout reference (e.g. M-Pesa code)" class="bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-white text-sm min-w-[240px]">
                            <input type="text" name="admin_note" maxlength="500" placeholder="Note (optional)" class="bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-white text-sm">
                            <button class="bg-emerald-600 hover:bg-emerald-700 rounded-xl px-4 py-2 text-xs font-medium text-white" onclick="return confirm(@js('Mark '.$money($withdrawal->payoutAmount()).' as paid to '.($withdrawal->candidate?->name ?? 'the aspirant').'?'))">Mark paid</button>
                        </form>
                        <form method="POST" action="{{ route('funding.withdrawals.review', $withdrawal) }}" class="flex flex-wrap gap-2 items-end">
                            @csrf @method('PATCH')
                            <input type="hidden" name="action" value="reject">
                            <input type="text" name="admin_note" required maxlength="500" placeholder="Reason for rejecting" class="bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-white text-sm">
                            <button class="bg-red-600/80 hover:bg-red-600 rounded-xl px-4 py-2 text-xs font-medium text-white">Reject</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-zinc-900 border border-zinc-800 rounded-3xl p-10 text-center text-zinc-500">No withdrawal requests.</div>
        @endforelse
    </div>
    <div class="mt-6">{{ $withdrawals->links() }}</div>
</div>
@endsection
