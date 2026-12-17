@extends('layouts.landing')

@section('title', 'My Account - My Leader Kenya')

@push('styles')
@include('account.partials.account-styles')
<style>
.account-manage{display:flex;align-items:center;gap:16px;margin-top:26px;border:1px solid rgba(16,185,129,.35);border-radius:16px;background:linear-gradient(120deg,rgba(16,185,129,.12),rgba(185,28,28,.08));padding:18px 20px}
.account-manage-icon{display:grid;width:48px;height:48px;flex:0 0 auto;place-items:center;border-radius:14px;background:rgba(16,185,129,.16);color:var(--lt-fg-34d399, #34d399);font-size:20px}
.account-manage-copy{flex:1;min-width:0}
.account-manage-copy h2{font:700 21px 'Oswald',sans-serif}
.account-manage-copy p{margin-top:3px;color:var(--lt-fg-a1a1aa, #a1a1aa);font-size:14px}
.account-manage-actions{display:flex;flex-wrap:wrap;gap:8px}
.account-manage-button{display:inline-flex;align-items:center;gap:8px;border:1px solid var(--lt-bd-3f3f46, #3f3f46);border-radius:10px;padding:10px 14px;color:var(--lt-fg-ffffff, #fff);font-size:12px;font-weight:900;text-decoration:none;white-space:nowrap}
.account-manage-button:hover{background:var(--lt-bg-202023, #202023)}
.account-manage-button.primary{border-color:#059669;background:#059669;color:#fff}
.account-manage-button.primary:hover{background:#047857}
.account-quick{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-top:16px}
.account-quick a{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;min-height:88px;border:1px solid var(--lt-bd-29292d, #29292d);border-radius:14px;background:var(--lt-bg-17171a, #17171a);padding:12px 8px;color:var(--lt-fg-ffffff, #fff);font-size:12px;font-weight:800;text-align:center;text-decoration:none}
.account-quick a:hover{border-color:var(--lt-bd-3f3f46, #3f3f46);background:var(--lt-bg-202023, #202023)}
.account-quick i{color:var(--lt-fg-34d399, #34d399);font-size:18px}
@media(max-width:1200px){.account-quick{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:760px){.account-manage{flex-direction:column;align-items:flex-start}.account-quick{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
@endpush

@section('content')
<div class="flag-stripe"></div>
@include('components.frontend-nav')

<main class="account-shell">
    <div class="account-layout">
        @include('components.my-account-sidebar')

        <div class="account-content">
            <header id="overview">
                <p class="account-kicker">Account overview</p>
                <h1 class="account-title">Welcome, {{ auth()->user()->name }}</h1>
                <p class="account-subtitle">Manage your aspirant claims and open approved campaign dashboards.</p>
            </header>

            @if(session('success'))<div class="account-alert success">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="account-alert error">{{ $errors->first() }}</div>@endif

            <section class="account-manage" data-manage-aspirant aria-labelledby="manageAspirantTitle">
                <div class="account-manage-icon"><i class="fas fa-user-tie"></i></div>
                <div class="account-manage-copy">
                    <h2 id="manageAspirantTitle">Do you manage an aspirant?</h2>
                    <p>Get aspirant dashboards by claiming or adding an aspirant.</p>
                </div>
                <div class="account-manage-actions">
                    <a href="{{ route('aspirants.register') }}" class="account-manage-button primary"><i class="fas fa-user-plus"></i> Add aspirant</a>
                    <a href="{{ route('aspirants.public') }}" class="account-manage-button"><i class="fas fa-users"></i> Browse &amp; claim aspirants</a>
                </div>
            </section>

            <nav class="account-quick" aria-label="Quick links" data-quick-links>
                <a href="{{ route('aspirants.register') }}"><i class="fas fa-user-plus"></i><span>Add aspirant</span></a>
                <a href="{{ route('aspirants.public') }}"><i class="fas fa-users"></i><span>Browse aspirants</span></a>
                <a href="{{ route('account.contributions.index') }}"><i class="fas fa-hand-holding-heart"></i><span>My contributions</span></a>
                <a href="{{ route('account.links.create') }}"><i class="fas fa-link"></i><span>Add link/page</span></a>
                <a href="{{ route('account.news.create') }}"><i class="fas fa-pen-to-square"></i><span>Submit news</span></a>
                <a href="{{ route('account.events.create') }}"><i class="fas fa-calendar-plus"></i><span>Submit event</span></a>
            </nav>

            <section class="account-section" id="dashboards">
                <div class="account-section-head"><h2>Available dashboards</h2><span class="account-count">{{ $candidates->count() }}</span></div>
                <div class="account-grid">
                    @forelse($candidates as $candidate)
                        <article class="account-card">
                            <h3>{{ $candidate->name }}</h3>
                            <p class="account-meta">{{ $candidate->position?->name ?: 'Aspirant' }} @if($candidate->politicalParty) &middot; {{ $candidate->politicalParty->name }} @endif</p>
                            <form method="POST" action="{{ route('my-account.aspirants.select') }}">@csrf<input type="hidden" name="candidate_id" value="{{ $candidate->id }}"><button class="account-dashboard-button">Login to Dashboard</button></form>
                        </article>
                    @empty
                        <div class="account-empty">No approved aspirant dashboards yet. Approved claims will appear here.</div>
                    @endforelse
                </div>
            </section>

            <section class="account-section" id="claims">
                <div class="account-section-head"><h2>Claim requests</h2><span class="account-count">{{ $claims->count() }}</span></div>
                <div class="account-claims">
                    @forelse($claims as $claim)
                        <article class="account-claim"><div><strong>{{ $claim->candidate?->name ?? 'Aspirant' }}</strong><p class="account-meta">{{ str($claim->relationship)->headline() }}</p></div><span class="account-status {{ $claim->status }}">{{ $claim->status }}</span></article>
                    @empty
                        <div class="account-empty">You have not submitted any claims.</div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</main>
@endsection