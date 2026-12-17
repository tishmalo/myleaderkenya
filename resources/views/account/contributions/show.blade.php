@extends('layouts.landing')

@section('title', $candidate->name.' - My Contributions - My Leader Kenya')

@push('styles')
@include('account.partials.account-styles')
@include('aspirants.funding._styles')
<style>
.mc-back{display:inline-flex;align-items:center;gap:7px;color:var(--lt-fg-a1a1aa, #a1a1aa);font-size:13px;font-weight:800;text-decoration:none}
.mc-back:hover{color:var(--lt-fg-ffffff, #fff)}
.mc-figures{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-top:22px}
.mc-figure{border:1px solid var(--lt-bd-29292d, #29292d);border-radius:15px;background:var(--lt-bg-17171a, #17171a);padding:16px}
.mc-figure strong{display:block;font:700 22px 'Oswald',sans-serif}
.mc-figure span{color:var(--lt-fg-a1a1aa, #a1a1aa);font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
.mc-figure.mine{border-color:rgba(16,185,129,.45)}
.mc-history{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:18px;margin-top:28px;align-items:start}
.mc-history .fs-card + .fs-card{margin-top:0}
.mc-table-wrap{overflow-x:auto;border:1px solid var(--lt-bd-29292d, #29292d);border-radius:15px;background:var(--lt-bg-17171a, #17171a);padding:6px 14px}
.mc-table-wrap a{color:var(--lt-fg-34d399, #34d399)}
.mc-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}
.mc-button{display:inline-flex;align-items:center;gap:7px;border-radius:10px;padding:9px 13px;font-size:12px;font-weight:900;text-decoration:none}
.mc-button.primary{background:#059669;color:#fff}
.mc-button.ghost{border:1px solid var(--lt-bd-3f3f46, #3f3f46);color:var(--lt-fg-ffffff, #fff)}
@media(max-width:1100px){.mc-history{grid-template-columns:1fr}.mc-figures{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:520px){.mc-figures{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
@php $money = fn ($v) => 'KES '.number_format((float) $v, 2); @endphp
<div class="flag-stripe"></div>
@include('components.frontend-nav')

<main class="account-shell">
    <div class="account-layout">
        @include('components.my-account-sidebar')

        <div class="account-content">
            <a class="mc-back" href="{{ route('account.contributions.index') }}"><i class="fas fa-arrow-left"></i> My contributions</a>
            <header style="margin-top:14px">
                <p class="account-kicker">Contribution tracker</p>
                <h1 class="account-title">{{ $candidate->name }}</h1>
                <p class="account-subtitle">
                    {{ $candidate->position?->name ?: 'Aspirant' }}@if($candidate->display_area) &middot; {{ $candidate->display_area }}@endif.
                    You are following this aspirant because you contributed. Every contribution they receive and every payment made from the money shows here.
                </p>
                <div class="mc-actions">
                    <a class="mc-button primary" href="{{ route('aspirants.support', $candidate) }}"><i class="fas fa-heart"></i> Give again</a>
                    <a class="mc-button ghost" href="{{ route('aspirants.show', $candidate) }}"><i class="fas fa-user"></i> View profile</a>
                </div>
            </header>

            <div class="mc-figures">
                <div class="mc-figure mine"><strong>{{ $money($myGiven) }}</strong><span>Given by you</span></div>
                <div class="mc-figure"><strong>{{ $money($totals['raised']) }}</strong><span>Raised in all</span></div>
                <div class="mc-figure"><strong>{{ number_format($totals['contributions']) }}</strong><span>Contributions</span></div>
                <div class="mc-figure"><strong>{{ $money($totals['paid_out']) }}</strong><span>Spent</span></div>
            </div>

            <div class="mc-history">
                <section class="fs-card fs-in-card" aria-labelledby="mcContribTitle" data-tracker-contributions>
                    <div class="fs-history-head">
                        <h2 id="mcContribTitle">All contributions</h2>
                        <span>{{ number_format($totals['contributions']) }} so far &middot; {{ $money($totals['raised']) }}</span>
                    </div>
                    @if($supporterMonths->isEmpty())
                        <p class="fs-muted">No paid contributions yet.</p>
                    @else
                        @include('aspirants.funding._thread', ['months' => $supporterMonths, 'kind' => 'contributions'])
                    @endif
                </section>

                <section class="fs-card fs-in-card" aria-labelledby="mcUsageTitle" data-tracker-usage>
                    <div class="fs-history-head">
                        <h2 id="mcUsageTitle">How the money is used</h2>
                        <span>{{ $money($totals['paid_out']) }} spent</span>
                    </div>
                    @if($byCategory->isEmpty())
                        <p class="fs-muted">Nothing has been withdrawn yet. Every withdrawal is published here with what it paid for.</p>
                    @else
                        <ul class="fs-list fs-usage-totals">
                            @foreach($byCategory as $row)
                                <li><span>{{ $row['label'] }}</span><strong>{{ $money($row['amount']) }}</strong></li>
                            @endforeach
                        </ul>
                        @include('aspirants.funding._thread', ['months' => $usageMonths, 'kind' => 'usage'])
                    @endif
                </section>
            </div>

            <section class="account-section" id="mine">
                <div class="account-section-head"><h2>Your contributions to {{ $candidate->name }}</h2><span class="account-count">{{ $mine->count() }}</span></div>
                <div class="mc-table-wrap">
                    <table class="fs-table">
                        <thead><tr><th>Date</th><th class="num">Amount</th><th class="num">Used</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @foreach($mine as $contribution)
                                <tr>
                                    <td>{{ $contribution->created_at->format('d M Y') }}</td>
                                    <td class="num">{{ $money($contribution->amount) }}</td>
                                    <td class="num">{{ $contribution->isPaid() ? $money($contribution->spent_amount ?? 0) : '—' }}</td>
                                    <td><span class="fs-pill {{ $contribution->status }}">{{ $contribution->status }}</span></td>
                                    <td class="num"><a href="{{ route('contributions.track', $contribution->tracking_token) }}">Where it went</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</main>
@endsection
