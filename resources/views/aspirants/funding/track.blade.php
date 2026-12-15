@extends('layouts.landing')

@section('content')
@php
    $money = fn ($v) => 'KES '.number_format((float) $v, 2);
    $icons = ['pending' => 'fa-hourglass-half', 'paid' => 'fa-check', 'failed' => 'fa-xmark'];
    $titles = ['pending' => 'Waiting for your payment', 'paid' => 'Thank you for your contribution', 'failed' => 'Payment not completed'];
@endphp

@include('aspirants.funding._styles')

<div class="flag-stripe"></div>
@include('components.frontend-nav')

<div class="fs-hero">
    <div class="fs-hero-inner">
        <div>
            <div class="fs-eyebrow"><i class="fas fa-route"></i> Contribution tracker</div>
            <h1>Your contribution to {{ $candidate->name }}</h1>
            <p>Reference {{ $contribution->reference }} · {{ $contribution->created_at->format('d M Y, H:i') }}</p>
        </div>
    </div>
</div>

<div class="fs-shell single">
    <div>
        @if(session('success') && $contribution->status === 'pending')
            <div class="fs-alert ok">{{ session('success') }}</div>
        @endif

        <div class="fs-card">
            <div class="fs-status" id="fsStatus" data-status="{{ $contribution->status }}" data-url="{{ route('contributions.status', $contribution->tracking_token) }}">
                <div class="fs-status-icon {{ $contribution->status }}"><i class="fas {{ $icons[$contribution->status] ?? 'fa-circle' }}"></i></div>
                <div>
                    <h2 style="margin:0">{{ $titles[$contribution->status] ?? ucfirst($contribution->status) }}</h2>
                    <p class="fs-muted" id="fsStatusText" style="margin:4px 0 0">
                        @if($contribution->status === 'pending')
                            @if($contribution->channel === 'checkout' && $contribution->checkout_url)
                                Finish paying on the <a href="{{ $contribution->checkout_url }}" style="color:var(--lt-fg-34d399, #34d399)">OneKitty checkout page</a>. This page updates by itself.
                            @else
                                Check your phone ({{ $contribution->maskedPhone() }}) and enter your {{ $contribution->channelLabel() }} PIN. This page updates by itself.
                            @endif
                        @elseif($contribution->status === 'failed')
                            {{ $contribution->result_desc ?: 'The payment was not completed.' }} <a href="{{ route('aspirants.support', $candidate) }}" style="color:var(--lt-fg-34d399, #34d399)">Try again</a>
                        @else
                            Received {{ $contribution->paid_at?->format('d M Y, H:i') }}{{ $contribution->transaction_code ? ' · '.$contribution->transaction_code : '' }}.
                        @endif
                    </p>
                </div>
            </div>

            <div class="fs-breakdown">
                <div><span>Your contribution</span><span>{{ $money($contribution->amount) }}</span></div>
                @foreach((array) $contribution->fee_breakdown as $fee)
                    <div><span>{{ $fee['name'] }} ({{ $fee['rate'] }})</span><span>{{ $money($fee['amount']) }}</span></div>
                @endforeach
                <div class="total"><span>Credited to the campaign</span><span>{{ $money($contribution->net_amount) }}</span></div>
            </div>

            @guest
                <p class="fs-small" style="margin-top:14px">Keep this page's link to come back to it. Anyone with the link can see this contribution.</p>
                <div class="fs-copy">
                    <input class="fs-input" type="text" readonly value="{{ url()->current() }}" onclick="this.select()">
                    <button type="button" onclick="navigator.clipboard && navigator.clipboard.writeText(this.previousElementSibling.value); this.textContent='Copied'">Copy</button>
                </div>
            @endguest
        </div>

        @if($contribution->isPaid())
            <div class="fs-card">
                <h2>How your contribution was used</h2>
                <div class="fs-figures">
                    <div class="fs-figure"><strong>{{ $money($contribution->net_amount) }}</strong><span>Credited</span></div>
                    <div class="fs-figure"><strong>{{ $money($spent) }}</strong><span>Used</span></div>
                    <div class="fs-figure"><strong>{{ $money($unspent) }}</strong><span>Not yet used</span></div>
                </div>
                @forelse($allocations as $allocation)
                    @php $withdrawal = $allocation->withdrawal; @endphp
                    <div class="fs-usage">
                        <strong>{{ $money($allocation->amount) }} of your money · {{ $withdrawal->usageLabel() }}</strong>
                        <span class="fs-small">Paid out {{ $withdrawal->paid_at?->format('d M Y') }} as part of a {{ $money($withdrawal->amount) }} withdrawal</span>
                        <p>{{ $withdrawal->usage_description }}</p>
                        @if($withdrawal->receipts->isNotEmpty())
                            <div class="fs-receipts">
                                @foreach($withdrawal->receipts as $receipt)
                                    @if($receipt->fileUrl())<a href="{{ $receipt->fileUrl() }}" target="_blank" rel="noopener"><i class="fas fa-paperclip"></i> {{ $receipt->original_name ?: 'Receipt' }}</a>@endif
                                    @if($receipt->note)<span>{{ $receipt->note }}</span>@endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="fs-muted" style="margin-top:12px">{{ $candidate->name }} has not withdrawn this money yet. When they do, you will see here exactly what it paid for.</p>
                @endforelse
            </div>
        @endif

        <p class="fs-small" style="text-align:center;margin-top:18px">
            <a href="{{ route('aspirants.support', $candidate) }}" style="color:var(--lt-fg-34d399, #34d399)">Back to {{ $candidate->name }}'s support page</a>
            @auth · <a href="{{ route('account.contributions.index') }}" style="color:var(--lt-fg-34d399, #34d399)">My contributions</a>@endauth
        </p>
    </div>
</div>

@if($contribution->status === 'pending')
<script>
(function () {
    var box = document.getElementById('fsStatus');
    if (!box) return;
    var text = document.getElementById('fsStatusText');
    var started = Date.now();
    // Every 5 seconds for the first five minutes, then every 20 seconds for
    // up to an hour: M-Pesa confirmations can take a while to reach OneKitty.
    function check() {
        var elapsed = Date.now() - started;
        if (elapsed > 3600000) return;
        fetch(box.dataset.url, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (data && data.status && data.status !== 'pending') {
                    window.location.reload();
                    return;
                }
                if (data && data.message && text && elapsed > 110000) text.textContent = data.message;
                setTimeout(check, elapsed < 300000 ? 5000 : 20000);
            })
            .catch(function () { setTimeout(check, 20000); });
    }
    setTimeout(check, 5000);
})();
</script>
@endif
@endsection
