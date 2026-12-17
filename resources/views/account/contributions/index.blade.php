@extends('layouts.landing')

@section('title', 'My Contributions - My Leader Kenya')

@push('styles')
@include('account.partials.account-styles')
@include('aspirants.funding._styles')
<style>
.mc-figures{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:22px}
.mc-figure{border:1px solid var(--lt-bd-29292d, #29292d);border-radius:15px;background:var(--lt-bg-17171a, #17171a);padding:16px}
.mc-figure strong{display:block;font:700 22px 'Oswald',sans-serif}
.mc-figure span{color:var(--lt-fg-a1a1aa, #a1a1aa);font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
.mc-aspirant{display:flex;flex-direction:column;gap:12px}
.mc-aspirant-head{display:flex;align-items:center;gap:12px}
.mc-avatar{display:grid;width:46px;height:46px;flex:0 0 auto;place-items:center;overflow:hidden;border-radius:50%;background:var(--lt-bg-202023, #202023);color:var(--lt-fg-34d399, #34d399);font:700 18px 'Oswald',sans-serif}
.mc-avatar img{width:100%;height:100%;object-fit:cover}
.mc-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;font-size:12px;color:var(--lt-fg-a1a1aa, #a1a1aa)}
.mc-stats strong{display:block;color:var(--lt-fg-ffffff, #fff);font-size:14px}
.mc-actions{display:flex;flex-wrap:wrap;gap:8px}
.mc-button{display:inline-flex;align-items:center;gap:7px;border-radius:10px;padding:9px 13px;font-size:12px;font-weight:900;text-decoration:none}
.mc-button.primary{background:#059669;color:#fff}
.mc-button.primary:hover{background:#047857}
.mc-button.ghost{border:1px solid var(--lt-bd-3f3f46, #3f3f46);color:var(--lt-fg-ffffff, #fff)}
.mc-table-wrap{overflow-x:auto;border:1px solid var(--lt-bd-29292d, #29292d);border-radius:15px;background:var(--lt-bg-17171a, #17171a);padding:6px 14px}
.mc-table-wrap a{color:var(--lt-fg-34d399, #34d399)}
@media(max-width:640px){.mc-figures{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
@php
    $money = fn ($v) => 'KES '.number_format((float) $v, 2);
    $initials = fn (string $name) => collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
@endphp
<div class="flag-stripe"></div>
@include('components.frontend-nav')

<main class="account-shell">
    <div class="account-layout">
        @include('components.my-account-sidebar')

        <div class="account-content">
            <header>
                <p class="account-kicker">My Account</p>
                <h1 class="account-title">My contributions</h1>
                <p class="account-subtitle">Every aspirant you contribute to is added here. Follow all the money they receive and how it is spent.</p>
            </header>

            <div class="mc-figures">
                <div class="mc-figure"><strong>{{ $money($totalGiven) }}</strong><span>Given by you</span></div>
                <div class="mc-figure"><strong>{{ number_format($aspirants->count()) }}</strong><span>Aspirants supported</span></div>
                <div class="mc-figure"><strong>{{ number_format($contributions->where('status', 'paid')->count()) }}</strong><span>Paid contributions</span></div>
            </div>

            <section class="account-section" id="aspirants">
                <div class="account-section-head"><h2>Aspirants you support</h2><span class="account-count">{{ $aspirants->count() }}</span></div>
                @if($aspirants->isEmpty())
                    <div class="account-empty">
                        You have not contributed to an aspirant yet. Look for the <strong>Support</strong> button on an aspirant's profile.
                        <div class="mc-actions" style="margin-top:12px"><a class="mc-button primary" href="{{ route('aspirants.public') }}"><i class="fas fa-users"></i> Browse aspirants</a></div>
                    </div>
                @else
                    <div class="account-grid">
                        @foreach($aspirants as $row)
                            @php($candidate = $row['candidate'])
                            <article class="account-card mc-aspirant" data-contributed-aspirant="{{ $candidate->id }}">
                                <div class="mc-aspirant-head">
                                    <span class="mc-avatar">
                                        @if($candidate->profile_picture)
                                            <img src="{{ Storage::url($candidate->profile_picture) }}" alt="{{ $candidate->name }}">
                                        @else
                                            {{ $initials($candidate->name) }}
                                        @endif
                                    </span>
                                    <div>
                                        <h3>{{ $candidate->name }}</h3>
                                        <p class="account-meta">{{ $candidate->position?->name ?: 'Aspirant' }}@if($candidate->display_area) &middot; {{ $candidate->display_area }}@endif</p>
                                    </div>
                                </div>
                                <div class="mc-stats">
                                    <div><strong>{{ $money($row['given']) }}</strong>You gave</div>
                                    <div><strong>{{ $money($row['raised']) }}</strong>Raised in all</div>
                                    <div><strong>{{ $money($row['spent']) }}</strong>Spent</div>
                                </div>
                                <div class="mc-actions">
                                    <a class="mc-button primary" href="{{ route('account.contributions.show', $candidate) }}"><i class="fas fa-chart-line"></i> Track contributions &amp; spending</a>
                                    <a class="mc-button ghost" href="{{ route('aspirants.support', $candidate) }}"><i class="fas fa-heart"></i> Give again</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            @if($contributions->isNotEmpty())
                <section class="account-section" id="history">
                    <div class="account-section-head"><h2>Your contribution history</h2><span class="account-count">{{ $contributions->count() }}</span></div>
                    <div class="mc-table-wrap">
                        <table class="fs-table">
                            <thead><tr><th>Aspirant</th><th>Date</th><th class="num">Amount</th><th class="num">Used</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @foreach($contributions as $contribution)
                                    <tr>
                                        <td>{{ $contribution->candidate?->name }}</td>
                                        <td>{{ $contribution->created_at->format('d M Y') }}</td>
                                        <td class="num">{{ $money($contribution->amount) }}</td>
                                        <td class="num">{{ $contribution->isPaid() ? $money($contribution->spent_amount ?? 0) : '—' }}</td>
                                        <td><span class="fs-pill {{ $contribution->status }}">{{ $contribution->status }}</span></td>
                                        <td class="num"><a href="{{ route('contributions.track', $contribution->tracking_token) }}">Track</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif
        </div>
    </div>
</main>
@endsection
