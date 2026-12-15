@extends('layouts.landing')

@section('content')
@php
    $money = fn ($v) => 'KES '.number_format((float) $v, 2);
    $goal = (int) ($account?->goal_amount ?? 0);
    $progress = $goal > 0 ? min(100, round($totals['raised'] / $goal * 100)) : null;
    // Contributions are only shown once an admin has activated them; before
    // that the page says the aspirant is not taking support.
    $activated = $account && in_array($account->status, ['active', 'paused', 'closed'], true);
    $chargeRules = $charges->map(fn ($c) => ['name' => $c->name, 'rate' => $c->label(), 'type' => $c->type, 'value' => (float) $c->value])->values();
@endphp

@include('aspirants.funding._styles')

<div class="flag-stripe"></div>
@include('components.frontend-nav')

<div class="fs-hero">
    <div class="fs-hero-inner">
        <div class="fs-avatar">
            @if($candidate->profile_picture)
                <img src="{{ Storage::url($candidate->profile_picture) }}" alt="">
            @else
                {{ strtoupper(substr($candidate->name, 0, 1)) }}
            @endif
        </div>
        <div>
            <div class="fs-eyebrow"><i class="fas fa-hand-holding-heart"></i> Support a campaign</div>
            <h1>Support {{ $candidate->name }}</h1>
            <p>{{ collect([$candidate->position?->name, $candidate->politicalParty?->name])->filter()->join(' · ') }} · <a href="{{ route('aspirants.show', $candidate) }}">View profile</a></p>
        </div>
    </div>
</div>

@if($activated)
<div class="fs-top">
    @if($account?->pitch)
        <div class="fs-card fs-top-pitch">
            <h2>From {{ $candidate->name }}</h2>
            <p class="fs-muted" style="white-space:pre-line">{{ $account->pitch }}</p>
        </div>
    @endif
    <div class="fs-card fs-top-raised">
        <h2>Raised so far</h2>
        @if($progress !== null)
            <div class="fs-progress"><span style="width: {{ $progress }}%"></span></div>
            <div class="fs-small">{{ $progress }}% of the {{ $money($goal) }} goal</div>
        @endif
        <div class="fs-figures">
            <div class="fs-figure"><strong>{{ $money($totals['raised']) }}</strong><span>Raised</span></div>
            <div class="fs-figure"><strong>{{ number_format($totals['contributions']) }}</strong><span>Contributions</span></div>
            <div class="fs-figure"><strong>{{ $money($totals['paid_out']) }}</strong><span>Spent</span></div>
        </div>
    </div>
</div>

<div class="fs-shell">
    <div>
        <div class="fs-card">
            <h2>Make a contribution</h2>

            @if($errors->any())
                <div class="fs-alert err">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif

            @if(! $open)
                <div class="fs-alert warn" data-support-unavailable>{{ $candidate->name }} is not taking support at the moment.</div>
            @else
                <form method="POST" action="{{ route('aspirants.support.store', $candidate) }}" id="fsForm" @if($display['show_charges']) data-charges='@json($chargeRules)' @endif>
                    @csrf
                    <span class="fs-label">Amount (KES)</span>
                    <div class="fs-presets">
                        @foreach($presets as $preset)
                            <label class="fs-chip"><input type="radio" name="preset" value="{{ $preset }}" @checked((int) old('amount', 1000) === $preset)><span>{{ number_format($preset) }}</span></label>
                        @endforeach
                    </div>
                    <input class="fs-input" style="margin-top:8px" type="number" name="amount" id="fsAmount" min="{{ $minAmount }}" max="{{ $maxAmount }}" step="1" value="{{ old('amount', 1000) }}" required aria-label="Amount in shillings">

                    <span class="fs-label">Pay with</span>
                    <div class="fs-channels">
                        @foreach($channels as $key => $channel)
                            <label class="fs-chip"><input type="radio" name="channel" value="{{ $key }}" @checked(old('channel', 'mpesa') === $key) required><span>{{ $channel['label'] }}</span></label>
                        @endforeach
                    </div>

                    <div class="fs-row">
                        <div>
                            <label class="fs-label" for="fsPhone">Phone number</label>
                            <input class="fs-input" id="fsPhone" type="tel" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" placeholder="0712 345 678" required maxlength="20">
                        </div>
                        <div>
                            <label class="fs-label" for="fsName">Your name</label>
                            <input class="fs-input" id="fsName" type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" maxlength="120" @guest required @endguest>
                        </div>
                    </div>
                    <label class="fs-label" for="fsEmail">Email (for your receipt and usage updates)</label>
                    <input class="fs-input" id="fsEmail" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" maxlength="190">

                    <label class="fs-label" for="fsMessage">Message to {{ $candidate->name }} (optional)</label>
                    <textarea class="fs-input" id="fsMessage" name="message" rows="3" maxlength="500">{{ old('message') }}</textarea>

                    <label class="fs-check"><input type="checkbox" name="anonymous" value="1" @checked(old('anonymous'))> Hide my name from the public list of supporters</label>

                    @if($display['show_charges'])
                        <div class="fs-breakdown" id="fsBreakdown" aria-live="polite"></div>
                    @endif

                    @guest
                        <div class="fs-account">
                            <strong>Want to follow this campaign?</strong>
                            <button type="button" onclick="window.openFrontendAuth('register')">Create a free account</button>
                            or <button type="button" onclick="window.openFrontendAuth('login')">log in</button>
                            to keep all your contributions and their usage in one place. Or just continue: you will get a private link to track this contribution.
                        </div>
                    @else
                        <div class="fs-account">Signed in as <strong>{{ auth()->user()->name }}</strong>. This contribution will appear under <a href="{{ route('account.contributions.index') }}">My contributions</a>.</div>
                    @endguest

                    <button class="fs-submit" type="submit" data-submit-loading-text="Starting payment…"><i class="fas fa-lock"></i> Contribute</button>
                    <p class="fs-small" style="margin-top:10px">Payments are processed by OneKitty. For mobile money you will get a prompt on your phone to enter your PIN.</p>
                </form>
            @endif
        </div>

        @include('aspirants.funding._adopt')
    </div>

    <div>
        @if($spendingLimit)
            <div class="fs-card fs-limit" data-spending-limit>
                <h2><i class="fas fa-scale-balanced"></i> Campaign spending limit</h2>
                <p class="fs-muted">{{ $spendingLimit['message'] }}</p>
                <div class="fs-progress"><span style="width: {{ $spendingLimit['percent'] }}%"></span></div>
                <div class="fs-small">{{ $money($spendingLimit['raised']) }} raised of the {{ $money($spendingLimit['limit']) }} limit &middot; {{ $money($spendingLimit['remaining']) }} remaining</div>
            </div>
        @endif

        <div class="fs-card">
            <h2>How the money is used</h2>
            @if($usage['byCategory']->isEmpty())
                <p class="fs-muted">Nothing has been withdrawn yet. Every withdrawal is published here with what it paid for.</p>
            @else
                <ul class="fs-list">
                    @foreach($usage['byCategory'] as $row)
                        <li><span>{{ $row['label'] }}</span><strong>{{ $money($row['amount']) }}</strong></li>
                    @endforeach
                </ul>
                @foreach($usage['recent'] as $withdrawal)
                    <div class="fs-usage">
                        <strong>{{ $money($withdrawal->amount) }} · {{ $withdrawal->usageLabel() }}</strong>
                        <span class="fs-small">{{ $withdrawal->paid_at?->format('d M Y') }}</span>
                        <p>{{ $withdrawal->usage_description }}</p>
                        @if($withdrawal->receipts->isNotEmpty())
                            <div class="fs-receipts">
                                @foreach($withdrawal->receipts as $receipt)
                                    @if($receipt->fileUrl())<a href="{{ $receipt->fileUrl() }}" target="_blank" rel="noopener"><i class="fas fa-paperclip"></i> Receipt</a>@endif
                                    @if($receipt->note)<span>{{ $receipt->note }}</span>@endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>

        <div class="fs-card">
            <h2>{{ $display['show_charges'] ? 'Charges' : 'How withdrawals work' }}</h2>
            <p class="fs-muted">
                @if($display['show_charges'])
                    @if($charges->isEmpty())
                        The full contribution goes to {{ $candidate->name }}.
                    @else
                        My Leader Kenya keeps {{ $charges->map(fn ($c) => $c->label().' ('.strtolower($c->name).')')->join(', ', ' and ') }} of each contribution to run the platform; the rest goes to {{ $candidate->name }}'s campaign balance.
                    @endif
                @endif
                Withdrawals are approved by the My Leader Kenya team and must state what they are for.
            </p>
        </div>
    </div>
</div>

@if($supporterMonths->isNotEmpty())
<section class="fs-history" aria-labelledby="fsHistoryTitle" data-supporter-timeline>
    <div class="fs-history-head">
        <h2 id="fsHistoryTitle">Contributions</h2>
        <span>{{ number_format($totals['contributions']) }} so far &middot; {{ $money($totals['raised']) }}</span>
    </div>
    <div class="fs-history-timeline">
        @foreach($supporterMonths as $month)
            <div class="fs-history-month">
                <h3>{{ $month['date']->format('F Y') }}</h3>
                @foreach($month['days'] as $day)
                    @php($n = $day['items']->count())
                    <div class="fs-thread">
                        <div class="fs-thread-label">
                            <span><i class="far fa-calendar"></i> {{ $day['day']->format('j M Y') }}</span>
                            <span>{{ $n }} contribution{{ $n === 1 ? '' : 's' }}</span>
                            <strong>{{ $money($day['total']) }}</strong>
                        </div>
                        <div class="fs-thread-rail"><div class="fs-thread-track">
                            @foreach($day['items'] as $supporter)
                                <div class="fs-thread-item">
                                    <article class="fs-thread-card">
                                        <div class="fs-thread-who"><i class="fas {{ $supporter->is_anonymous ? 'fa-user-secret' : 'fa-hand-holding-heart' }}"></i> {{ $supporter->displayName() }}</div>
                                        <div class="fs-thread-amount">{{ $money($supporter->amount) }}</div>
                                        @if($supporter->message)<p>“{{ $supporter->message }}”</p>@endif
                                        <div class="fs-small">{{ $supporter->paid_at->format('g:i a') }}</div>
                                    </article>
                                </div>
                            @endforeach
                        </div></div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</section>
@endif

@else
<div class="fs-closed">
    <div class="fs-card fs-closed-card" data-support-unavailable>
        <span class="fs-closed-icon"><i class="fas fa-hourglass-half"></i></span>
        <h2>{{ $candidate->name }} is not taking support at the moment.</h2>
        <p class="fs-muted">Contributions open once {{ $candidate->name }} is activated by My Leader Kenya. Please check back later.</p>
        <a href="{{ route('aspirants.show', $candidate) }}" class="fs-closed-link"><i class="fas fa-arrow-left"></i> Back to {{ $candidate->name }}’s profile</a>
    </div>
    @include('aspirants.funding._adopt')
</div>
@endif

@if($open)
<script>
(function () {
    var form = document.getElementById('fsForm');
    if (!form) return;
    var amount = document.getElementById('fsAmount');
    var out = document.getElementById('fsBreakdown');
    var charges = [];
    try { charges = JSON.parse(form.dataset.charges || '[]'); } catch (e) {}
    var fmt = function (v) { return 'KES ' + v.toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

    function render() {
        if (!out) return;
        var gross = Math.max(0, parseInt(amount.value, 10) || 0);
        var total = 0;
        var rows = charges.map(function (c) {
            var fee = c.type === 'percent' ? Math.round(gross * c.value) / 100 : c.value;
            fee = Math.min(fee, Math.max(0, gross - total));
            total += fee;
            return '<div><span>' + c.name.replace(/[<>&]/g, '') + ' (' + c.rate + ')</span><span>' + fmt(fee) + '</span></div>';
        });
        out.innerHTML = '<div><span>You pay</span><span>' + fmt(gross) + '</span></div>' + rows.join('') +
            '<div class="total"><span>Goes to the campaign</span><span>' + fmt(Math.max(0, gross - total)) + '</span></div>';
    }

    form.querySelectorAll('input[name="preset"]').forEach(function (radio) {
        radio.addEventListener('change', function () { amount.value = radio.value; render(); });
    });
    amount.addEventListener('input', function () {
        form.querySelectorAll('input[name="preset"]').forEach(function (radio) { radio.checked = radio.value === amount.value; });
        render();
    });
    render();
})();
</script>
@endif
@endsection
