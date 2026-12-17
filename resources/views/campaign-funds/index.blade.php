@extends('layouts.landing')

{{--
    Public campaign contributions tracker: money contributed to every approved aspirant
    and what the campaigns spent it on, with charts and both histories. One filter row
    scopes every figure, chart and list on the page.
--}}
@section('title', '2027 General Elections Campaign Contributions Tracker | My Leader Kenya')
@section('meta_description', 'Follow the money: contributions to Kenya 2027 aspirants on My Leader Kenya and how each campaign spent it, with charts, spending categories and full history.')

@php
    $money = fn ($v) => 'KES '.number_format((float) $v, 0);
    $compact = function ($v) {
        $v = (float) $v;
        return $v >= 1e9 ? round($v / 1e9, 1).'B' : ($v >= 1e6 ? round($v / 1e6, 1).'M' : ($v >= 1e4 ? round($v / 1e3, 1).'K' : number_format($v, 0)));
    };
    $hasMoney = $totals['contributions'] > 0 || $totals['payments'] > 0;
    $spentShare = $totals['raised'] > 0 ? min(100, (int) round($totals['spent'] / $totals['raised'] * 100)) : 0;
    $unitLabel = $series['unit'] === 'day' ? 'day' : 'month';
    $filtered = $filters['period'] !== 'all' || $filters['position'] || $filters['county'];
    $categoryMax = collect($byCategory)->max('amount') ?: 1;
@endphp

@section('content')
<style>
@import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;600;700&family=Barlow:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap');
body { font-family:'Barlow',sans-serif; background:var(--lt-bg-0a0a0a, #0a0a0a); }
/* Money in / money out keep the colours of the aspirants' own funding charts
   (validated as a pair on both chart surfaces). Text never takes them. */
.cf { --cf-in:#10b981; --cf-out:#b8962e; --cf-surface:#141416; --cf-ink:rgba(245,245,240,.94); --cf-ink2:rgba(245,245,240,.62); --cf-line:rgba(255,255,255,.08); --cf-track:rgba(184,150,46,.22);
      font-family:'Barlow',system-ui,sans-serif; background:var(--lt-bg-0a0a0a, #0a0a0a); color:var(--cf-ink); }
html[data-theme="light"] .cf { --cf-in:#059669; --cf-out:#b07d12; --cf-surface:#fdfcf8; --cf-ink:#1d1b17; --cf-ink2:#5a554b; --cf-line:rgba(29,27,23,.12); --cf-track:rgba(176,125,18,.2); }
.cf-wrap { max-width:1320px; margin:0 auto; padding:0 var(--site-pad, 24px); }
.cf-hero { padding:44px 0 36px; background:linear-gradient(135deg, rgba(187,0,0,.14), rgba(0,102,0,.12)); border-bottom:1px solid var(--cf-line); }
/* A compact band: the title on the left, the filters beside it on wide screens. */
.cf-hero-row { display:flex; flex-wrap:wrap; align-items:flex-end; justify-content:space-between; gap:16px 32px; }
.cf-hero-text { flex:1 1 520px; min-width:0; }
.cf-kicker { color:var(--lt-fg-00a651, #00a651); text-transform:uppercase; letter-spacing:.14em; font-weight:700; font-size:11px; }
.cf-hero h1 { font-family:'Oswald',sans-serif; font-size:clamp(28px,3vw,42px); line-height:1.05; margin:6px 0 6px; color:var(--cf-ink); }
.cf-hero p { max-width:640px; margin:0; color:var(--cf-ink2); font-size:15px; line-height:1.5; }

.cf-filters { display:flex; flex-wrap:wrap; align-items:flex-end; gap:10px; }
.cf-filters label { display:grid; gap:4px; color:var(--cf-ink2); font-size:12px; font-weight:700; letter-spacing:.04em; }
.cf-filters select { min-width:150px; min-height:40px; border:1px solid var(--cf-line); border-radius:10px; background:var(--cf-surface); color:var(--cf-ink); padding:0 12px; font:inherit; font-size:14px; }
.cf-btn { display:inline-flex; align-items:center; gap:8px; min-height:40px; border:1px solid var(--cf-line); border-radius:10px; padding:0 16px; background:transparent; color:var(--cf-ink); font-weight:700; font-size:14px; text-decoration:none; cursor:pointer; }
.cf-btn.primary { background:#006600; border-color:#006600; color:#fff; }

.cf-body { padding:24px 0 80px; }
.cf-figures { display:grid; grid-template-columns:1.6fr repeat(3,1fr); gap:14px; }
.cf-tile { border:1px solid var(--cf-line); border-radius:16px; background:var(--cf-surface); padding:20px 22px; }
.cf-tile-label { display:flex; align-items:center; gap:8px; color:var(--cf-ink2); font-size:13px; font-weight:600; }
.cf-key { width:12px; height:12px; border-radius:3px; background:var(--k); flex:none; }
.cf-key.line { height:3px; border-radius:2px; width:16px; }
.cf-tile-value { margin-top:8px; font-size:30px; font-weight:700; line-height:1.1; color:var(--cf-ink); }
.cf-tile.hero .cf-tile-value { font-size:clamp(40px,3.6vw,52px); white-space:nowrap; }
.cf-unit { font-size:.42em; font-weight:700; color:var(--cf-ink2); margin-right:6px; letter-spacing:.04em; }
.cf-tile-sub { margin-top:6px; color:var(--cf-ink2); font-size:13px; }
.cf-meter { height:8px; margin-top:12px; border-radius:999px; background:var(--cf-track); overflow:hidden; }
.cf-meter span { display:block; height:100%; border-radius:999px; background:var(--cf-out); }

.cf-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; margin-top:14px; }
.cf-card { border:1px solid var(--cf-line); border-radius:16px; background:var(--cf-surface); padding:20px 22px; min-width:0; }
.cf-card h2 { margin:0; font-family:'Oswald',sans-serif; font-size:21px; font-weight:600; color:var(--cf-ink); }
.cf-card-sub { margin:4px 0 0; color:var(--cf-ink2); font-size:14px; }
.cf-legend { display:flex; flex-wrap:wrap; gap:16px; margin:12px 0 6px; color:var(--cf-ink2); font-size:13px; font-weight:600; }
.cf-legend span { display:inline-flex; align-items:center; gap:7px; }
.cf-chart { position:relative; height:300px; }
.cf-table-toggle { margin-top:10px; color:var(--cf-ink2); font-size:13px; }
.cf-table-toggle summary { cursor:pointer; font-weight:600; }
.cf-table { width:100%; border-collapse:collapse; margin-top:10px; font-size:13px; font-variant-numeric:tabular-nums; }
.cf-table th { text-align:left; color:var(--cf-ink2); font-weight:700; padding:6px 8px; border-bottom:1px solid var(--cf-line); }
.cf-table td { padding:6px 8px; border-bottom:1px solid var(--cf-line); color:var(--cf-ink); }
.cf-table td.num, .cf-table th.num { text-align:right; }
.cf-scroll { max-height:260px; overflow:auto; }

.cf-cats { display:grid; gap:12px; margin-top:16px; }
.cf-cat { display:grid; grid-template-columns:minmax(140px,220px) 1fr auto; align-items:center; gap:12px; font-size:14px; }
.cf-cat-name { color:var(--cf-ink); }
.cf-cat-bar { height:16px; }
.cf-cat-bar span { display:block; height:100%; border-radius:0 4px 4px 0; background:var(--cf-out); min-width:2px; }
.cf-cat-amount { color:var(--cf-ink); font-weight:700; font-variant-numeric:tabular-nums; }

.cf-section { margin-top:14px; }
.cf-board { width:100%; border-collapse:collapse; margin-top:14px; font-variant-numeric:tabular-nums; }
.cf-board th { text-align:left; color:var(--cf-ink2); font-size:12px; font-weight:700; letter-spacing:.04em; padding:0 10px 10px; border-bottom:1px solid var(--cf-line); }
.cf-board td { padding:12px 10px; border-bottom:1px solid var(--cf-line); color:var(--cf-ink); vertical-align:middle; }
.cf-board .num { text-align:right; white-space:nowrap; }
.cf-who { display:flex; align-items:center; gap:12px; min-width:0; }
.cf-who img, .cf-who .cf-avatar { width:40px; height:40px; flex:none; border-radius:50%; object-fit:cover; background:var(--cf-line); display:grid; place-items:center; color:var(--cf-ink2); }
.cf-who a { color:var(--cf-ink); font-weight:700; text-decoration:none; }
.cf-who a:hover { text-decoration:underline; }
.cf-who small { display:block; color:var(--cf-ink2); font-size:12px; }
.cf-split { display:flex; align-items:center; gap:10px; min-width:150px; }
.cf-split .cf-meter { flex:1; margin:0; height:8px; }
.cf-split b { min-width:40px; text-align:right; font-weight:700; font-size:13px; }

.cf-history { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; margin-top:14px; }
.cf-feed { list-style:none; margin:14px 0 0; padding:0; }
.cf-feed li { display:grid; grid-template-columns:1fr auto; gap:4px 14px; padding:12px 0; border-bottom:1px solid var(--cf-line); }
.cf-feed .cf-feed-main { color:var(--cf-ink); font-weight:700; }
.cf-feed .cf-feed-main i { width:16px; color:var(--cf-ink2); margin-right:6px; }
.cf-feed .cf-feed-amount { font-weight:700; font-variant-numeric:tabular-nums; text-align:right; }
.cf-feed .cf-feed-meta { grid-column:1 / -1; color:var(--cf-ink2); font-size:13px; }
.cf-feed .cf-feed-meta a { color:var(--cf-ink2); }
.cf-feed .cf-feed-note { grid-column:1 / -1; margin:2px 0 0; color:var(--cf-ink); font-size:14px; line-height:1.5; }
.cf-receipts { grid-column:1 / -1; display:flex; flex-wrap:wrap; gap:10px; font-size:13px; }
.cf-receipts a { color:var(--lt-fg-34d399, #34d399); }
.cf-pages { margin-top:14px; max-width:100%; overflow-x:auto; }
.cf-pages nav { display:flex; flex-wrap:wrap; gap:10px; }
.cf-card, .cf-history > *, .cf-grid > * { min-width:0; }
.cf-empty { border:1px dashed var(--cf-line); border-radius:16px; padding:36px; text-align:center; color:var(--cf-ink2); }
.cf-note { margin-top:18px; color:var(--cf-ink2); font-size:13px; line-height:1.6; }

@media (max-width:1100px) { .cf-figures { grid-template-columns:repeat(2,minmax(0,1fr)); } .cf-grid, .cf-history { grid-template-columns:1fr; } }
@media (max-width:640px) {
    .cf-figures { grid-template-columns:1fr; }
    .cf-cat { grid-template-columns:1fr auto; } .cf-cat-bar { grid-column:1 / -1; grid-row:2; }
    .cf-board .cf-hide-sm { display:none; }
    .cf-filters select { min-width:0; width:100%; } .cf-filters label { flex:1 1 140px; }
}
</style>

@include('components.frontend-nav')

<div class="cf" data-campaign-funds>
    <header class="cf-hero">
        <div class="cf-wrap">
            <div class="cf-hero-row">
            <div class="cf-hero-text">
                <div class="cf-kicker">Follow the money</div>
                <h1>2027 General Elections Campaign Contributions Tracker</h1>
                <p>Every shilling contributed to aspirants on My Leader Kenya, and what each campaign spent it on.</p>
            </div>

            <form method="GET" action="{{ route('campaign-funds.public') }}" class="cf-filters" data-cf-filters>
                <label>Period
                    <select name="period">
                        @foreach($periods as $value => $label)
                            <option value="{{ $value }}" @selected($filters['period'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Seat
                    <select name="position">
                        <option value="">All seats</option>
                        @foreach($positions as $position)
                            <option value="{{ $position->id }}" @selected($filters['position'] === $position->id)>{{ $position->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>County
                    <select name="county">
                        <option value="">All counties</option>
                        @foreach($counties as $county)
                            <option value="{{ $county }}" @selected($filters['county'] === $county)>{{ $county }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="cf-btn primary"><i class="fas fa-filter"></i> Apply</button>
                @if($filtered)<a href="{{ route('campaign-funds.public') }}" class="cf-btn">Clear</a>@endif
            </form>
            </div>
        </div>
    </header>

    <div class="cf-body">
        <div class="cf-wrap">
            @unless($hasMoney)
                <div class="cf-empty" data-cf-empty>
                    <p style="font-size:18px;color:var(--cf-ink);margin:0 0 6px"><strong>No contributions {{ $filtered ? 'match these filters' : 'yet' }}.</strong></p>
                    <p style="margin:0">When supporters contribute to aspirants on My Leader Kenya, the money and how it is spent will show here.</p>
                </div>
            @else
                {{-- Headline figures --}}
                <div class="cf-figures" aria-label="Totals">
                    <div class="cf-tile hero">
                        <div class="cf-tile-label"><i class="cf-key" style="--k:var(--cf-in)"></i> Total contributed</div>
                        <div class="cf-tile-value" data-cf-raised><span class="cf-unit">KES</span>{{ number_format($totals['raised'], 0) }}</div>
                        <div class="cf-tile-sub">{{ $periods[$filters['period']] }}{{ $filters['position'] ? ' · '.($positions->firstWhere('id', $filters['position'])->name ?? '') : '' }}{{ $filters['county'] ? ' · '.$filters['county'] : '' }}</div>
                    </div>
                    <div class="cf-tile">
                        <div class="cf-tile-label"><i class="cf-key" style="--k:var(--cf-out)"></i> Spent by campaigns</div>
                        <div class="cf-tile-value" data-cf-spent>{{ $money($totals['spent']) }}</div>
                        <div class="cf-meter" role="img" aria-label="{{ $spentShare }}% of the money contributed has been spent"><span style="width:{{ $spentShare }}%"></span></div>
                        <div class="cf-tile-sub">{{ $spentShare }}% of the money contributed &middot; {{ number_format($totals['payments']) }} {{ Str::plural('payment', $totals['payments']) }}</div>
                    </div>
                    <div class="cf-tile">
                        <div class="cf-tile-label"><i class="fas fa-hand-holding-heart"></i> Contributions</div>
                        <div class="cf-tile-value">{{ number_format($totals['contributions']) }}</div>
                        <div class="cf-tile-sub">Average {{ $money($totals['contributions'] ? $totals['raised'] / $totals['contributions'] : 0) }}</div>
                    </div>
                    <div class="cf-tile">
                        <div class="cf-tile-label"><i class="fas fa-user-tie"></i> Aspirants receiving</div>
                        <div class="cf-tile-value">{{ number_format($totals['aspirants']) }}</div>
                        <div class="cf-tile-sub">with at least one paid contribution</div>
                    </div>
                </div>

                {{-- Charts --}}
                <div class="cf-grid">
                    <section class="cf-card" aria-labelledby="cfLineTitle">
                        <h2 id="cfLineTitle">Raised and spent over time</h2>
                        <p class="cf-card-sub">Running totals, by {{ $unitLabel }}</p>
                        <div class="cf-legend">
                            <span><i class="cf-key line" style="--k:var(--cf-in)"></i> Contributed</span>
                            <span><i class="cf-key line" style="--k:var(--cf-out)"></i> Spent</span>
                        </div>
                        <div class="cf-chart"><canvas id="cfLineChart" role="img" aria-label="Running totals: {{ $money($totals['raised']) }} contributed and {{ $money($totals['spent']) }} spent"></canvas></div>
                        <details class="cf-table-toggle">
                            <summary>Show the figures as a table</summary>
                            <div class="cf-scroll">
                                <table class="cf-table">
                                    <thead><tr><th>{{ ucfirst($unitLabel) }}</th><th class="num">Contributed to date</th><th class="num">Spent to date</th></tr></thead>
                                    <tbody>
                                        @foreach($series['labels'] as $i => $label)
                                            <tr><td>{{ $label }}</td><td class="num">{{ $money($series['raisedTotal'][$i]) }}</td><td class="num">{{ $money($series['spentTotal'][$i]) }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    </section>

                    <section class="cf-card" aria-labelledby="cfBarTitle">
                        <h2 id="cfBarTitle">Contributions and spending each {{ $unitLabel }}</h2>
                        <p class="cf-card-sub">Money in and money out per {{ $unitLabel }}</p>
                        <div class="cf-legend">
                            <span><i class="cf-key" style="--k:var(--cf-in)"></i> Contributed</span>
                            <span><i class="cf-key" style="--k:var(--cf-out)"></i> Spent</span>
                        </div>
                        <div class="cf-chart"><canvas id="cfBarChart" role="img" aria-label="Contributions and spending per {{ $unitLabel }}"></canvas></div>
                        <details class="cf-table-toggle">
                            <summary>Show the figures as a table</summary>
                            <div class="cf-scroll">
                                <table class="cf-table">
                                    <thead><tr><th>{{ ucfirst($unitLabel) }}</th><th class="num">Contributed</th><th class="num">Spent</th></tr></thead>
                                    <tbody>
                                        @foreach($series['labels'] as $i => $label)
                                            @if($series['raised'][$i] || $series['spent'][$i])
                                                <tr><td>{{ $label }}</td><td class="num">{{ $money($series['raised'][$i]) }}</td><td class="num">{{ $money($series['spent'][$i]) }}</td></tr>
                                            @endif
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    </section>
                </div>

                <div class="cf-grid">
                    <section class="cf-card" aria-labelledby="cfCatTitle">
                        <h2 id="cfCatTitle">What the money was spent on</h2>
                        <p class="cf-card-sub">Paid-out spending by category, largest first</p>
                        @if(count($byCategory))
                            <div class="cf-cats" data-cf-categories>
                                @foreach($byCategory as $category)
                                    <div class="cf-cat" title="{{ $category['label'] }}: {{ $money($category['amount']) }}">
                                        <span class="cf-cat-name">{{ $category['label'] }}</span>
                                        <span class="cf-cat-bar"><span style="width:{{ max(1, round($category['amount'] / $categoryMax * 100, 1)) }}%"></span></span>
                                        <span class="cf-cat-amount">{{ $money($category['amount']) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="cf-card-sub" style="margin-top:16px">No spending has been paid out {{ $filtered ? 'for these filters' : 'yet' }}.</p>
                        @endif
                    </section>

                    <section class="cf-card" aria-labelledby="cfTopTitle">
                        <h2 id="cfTopTitle">Top aspirants by money raised</h2>
                        <p class="cf-card-sub">Contributed and spent, top {{ count($topAspirants) }}</p>
                        <div class="cf-legend">
                            <span><i class="cf-key" style="--k:var(--cf-in)"></i> Contributed</span>
                            <span><i class="cf-key" style="--k:var(--cf-out)"></i> Spent</span>
                        </div>
                        <div class="cf-chart"><canvas id="cfTopChart" role="img" aria-label="Money contributed and spent for the aspirants who raised the most"></canvas></div>
                        <p class="cf-card-sub" style="margin-top:8px">The full list with figures is below.</p>
                    </section>
                </div>

                {{-- Every aspirant --}}
                <section class="cf-card cf-section" id="aspirants" aria-labelledby="cfBoardTitle">
                    <h2 id="cfBoardTitle">Aspirants receiving contributions</h2>
                    <p class="cf-card-sub">Open an aspirant to see every contribution and payment on their support page.</p>
                    <div class="cf-legend">
                        <span><i class="cf-key" style="--k:var(--cf-out)"></i> Spent</span>
                        <span><i class="cf-key" style="--k:var(--cf-track)"></i> Not yet spent</span>
                    </div>
                    <div style="overflow-x:auto">
                        <table class="cf-board" data-cf-board>
                            <thead><tr><th>Aspirant</th><th class="num cf-hide-sm">Contributions</th><th class="num">Contributed</th><th class="num cf-hide-sm">Spent</th><th>Share of money spent</th></tr></thead>
                            <tbody>
                                @foreach($aspirants as $row)
                                    @php $c = $row['candidate']; @endphp
                                    <tr>
                                        <td>
                                            <div class="cf-who">
                                                @if($c->profile_picture)
                                                    <img src="{{ Storage::url($c->profile_picture) }}" alt="" loading="lazy">
                                                @else
                                                    <span class="cf-avatar"><i class="fas fa-user"></i></span>
                                                @endif
                                                <div>
                                                    <a href="{{ route('aspirants.support', $c) }}">{{ $c->name }}</a>
                                                    <small>{{ $c->position->name ?? 'Aspirant' }}{{ $c->county ? ' · '.$c->county : '' }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="num cf-hide-sm">{{ number_format($row['contributions']) }}</td>
                                        <td class="num"><strong>{{ $money($row['raised']) }}</strong></td>
                                        <td class="num cf-hide-sm">{{ $money($row['spent']) }}</td>
                                        <td>
                                            <div class="cf-split">
                                                <span class="cf-meter" role="img" aria-label="{{ $row['spentShare'] }}% of the money received spent"><span style="width:{{ $row['spentShare'] }}%"></span></span>
                                                <b>{{ $row['spentShare'] }}%</b>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="cf-pages">{{ $aspirants->onEachSide(1)->links() }}</div>
                </section>

                {{-- History --}}
                <div class="cf-history">
                    <section class="cf-card" id="contribution-history" aria-labelledby="cfInTitle">
                        <h2 id="cfInTitle"><i class="cf-key" style="--k:var(--cf-in);display:inline-block;margin-right:8px"></i>Contribution history</h2>
                        <p class="cf-card-sub">Paid contributions, newest first. Supporters who asked to stay anonymous are shown as such.</p>
                        <ul class="cf-feed" data-cf-contributions>
                            @forelse($contributionHistory as $item)
                                <li>
                                    <span class="cf-feed-main"><i class="fas {{ $item->is_anonymous ? 'fa-user-secret' : 'fa-hand-holding-heart' }}"></i>{{ $item->displayName() }}</span>
                                    <span class="cf-feed-amount">{{ $money($item->amount) }}</span>
                                    <span class="cf-feed-meta">to @if($item->candidate)<a href="{{ route('aspirants.support', $item->candidate) }}">{{ $item->candidate->name }}</a>@endif &middot; {{ $item->paid_at->timezone('Africa/Nairobi')->format('j M Y, g:i a') }}</span>
                                </li>
                            @empty
                                <li><span class="cf-feed-meta">No contributions for these filters.</span></li>
                            @endforelse
                        </ul>
                        <div class="cf-pages">{{ $contributionHistory->onEachSide(1)->links() }}</div>
                    </section>

                    <section class="cf-card" id="expenditure-history" aria-labelledby="cfOutTitle">
                        <h2 id="cfOutTitle"><i class="cf-key" style="--k:var(--cf-out);display:inline-block;margin-right:8px"></i>Expenditure history</h2>
                        <p class="cf-card-sub">Money paid out to campaigns, what it was for, and receipts where uploaded.</p>
                        <ul class="cf-feed" data-cf-expenditure>
                            @forelse($expenditureHistory as $item)
                                <li>
                                    <span class="cf-feed-main"><i class="fas fa-receipt"></i>{{ $item->usageLabel() }}</span>
                                    <span class="cf-feed-amount">{{ $money($item->amount) }}</span>
                                    <span class="cf-feed-meta">by @if($item->candidate)<a href="{{ route('aspirants.support', $item->candidate) }}">{{ $item->candidate->name }}</a>@endif &middot; {{ $item->paid_at->timezone('Africa/Nairobi')->format('j M Y') }}</span>
                                    @if($item->usage_description)<p class="cf-feed-note">{{ $item->usage_description }}</p>@endif
                                    @if($item->receipts->isNotEmpty())
                                        <div class="cf-receipts">
                                            @foreach($item->receipts as $receipt)
                                                @if($receipt->fileUrl())<a href="{{ $receipt->fileUrl() }}" target="_blank" rel="noopener"><i class="fas fa-paperclip"></i> Receipt</a>@endif
                                            @endforeach
                                        </div>
                                    @endif
                                </li>
                            @empty
                                <li><span class="cf-feed-meta">No spending has been paid out for these filters.</span></li>
                            @endforelse
                        </ul>
                        <div class="cf-pages">{{ $expenditureHistory->onEachSide(1)->links() }}</div>
                    </section>
                </div>

                <p class="cf-note">Contributed amounts are what supporters paid. Campaigns spend from the money they receive after platform charges, so "share of money spent" is measured against that. Spending shows once the platform has paid it out.</p>
            @endunless
        </div>
    </div>
</div>

@if($hasMoney)
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var series = @json($series);
    var top = @json($topAspirants);
    var FONT = "Barlow, system-ui, -apple-system, 'Segoe UI', sans-serif";
    Chart.defaults.font.family = FONT;
    var charts = [];
    var root = document.querySelector('[data-campaign-funds]');
    var money = function (v) { return 'KES ' + Number(v).toLocaleString('en-KE', { maximumFractionDigits: 0 }); };
    // Axis ticks: in full under 10,000, compact above (10K, 1.2M).
    var tick = function (v) { v = Number(v); return v >= 1e6 ? +(v / 1e6).toFixed(1) + 'M' : v >= 1e4 ? +(v / 1e3).toFixed(1) + 'K' : v.toLocaleString('en-KE'); };

    function palette() {
        var css = getComputedStyle(root);
        var t = window.mlkChartTheme ? window.mlkChartTheme() : { text: 'rgba(245,245,240,0.55)', grid: 'rgba(255,255,255,0.06)', surface: '#141416' };
        return { inn: css.getPropertyValue('--cf-in').trim(), out: css.getPropertyValue('--cf-out').trim(), surface: css.getPropertyValue('--cf-surface').trim(), ink: css.getPropertyValue('--cf-ink').trim(), ink2: css.getPropertyValue('--cf-ink2').trim(), grid: css.getPropertyValue('--cf-line').trim() || t.grid };
    }

    // A hairline follows the pointer to the nearest date on the line chart.
    var crosshair = {
        id: 'cfCrosshair',
        afterDatasetsDraw: function (chart) {
            var active = chart.tooltip && chart.tooltip.getActiveElements();
            if (!active || !active.length) return;
            var x = active[0].element.x, area = chart.chartArea, ctx = chart.ctx;
            ctx.save(); ctx.beginPath(); ctx.moveTo(x, area.top); ctx.lineTo(x, area.bottom);
            ctx.lineWidth = 1; ctx.strokeStyle = chart.options.plugins.cfCrosshair.color; ctx.stroke(); ctx.restore();
        }
    };
    // Each line's latest total at its end, unless the two ends sit too close to read apart.
    var endLabels = {
        id: 'cfEndLabels',
        afterDatasetsDraw: function (chart) {
            var o = chart.options.plugins.cfEndLabels, ctx = chart.ctx, ends = [];
            chart.data.datasets.forEach(function (ds, i) {
                var meta = chart.getDatasetMeta(i), last = meta.data[meta.data.length - 1];
                if (last) ends.push({ x: last.x, y: last.y, text: tick(ds.data[ds.data.length - 1]) });
            });
            if (ends.length === 2 && Math.abs(ends[0].y - ends[1].y) < 16) return;
            ctx.save(); ctx.font = '700 12px ' + FONT; ctx.fillStyle = o.color; ctx.textAlign = 'right'; ctx.textBaseline = 'bottom';
            ends.forEach(function (e) { ctx.fillText(e.text, e.x - 6, e.y - 6); });
            ctx.restore();
        }
    };

    function base(c, extra) {
        return Object.assign({
            responsive: true, maintainAspectRatio: false, animation: false,
            interaction: { mode: 'index', intersect: false },
            layout: { padding: { top: 18, right: 8 } },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: c.surface, borderColor: c.grid, borderWidth: 1, titleColor: c.ink2, bodyColor: c.ink,
                    bodyFont: { weight: '700' }, padding: 10, usePointStyle: true, boxWidth: 14, boxHeight: 2,
                    callbacks: {
                        label: function (ctx) { return ' ' + money(ctx.parsed[ctx.chart.options.indexAxis === 'y' ? 'x' : 'y']) + '  ' + ctx.dataset.label; },
                        labelPointStyle: function () { return { pointStyle: 'line', rotation: 0 }; }
                    }
                }
            },
            scales: {
                x: { grid: { display: false }, border: { color: c.grid }, ticks: { color: c.ink2, maxRotation: 0, autoSkip: true, maxTicksLimit: 8, font: { family: FONT } } },
                y: { beginAtZero: true, grid: { color: c.grid }, border: { display: false }, ticks: { color: c.ink2, callback: tick, maxTicksLimit: 6, font: { family: FONT } } }
            }
        }, extra || {});
    }

    function bars(color, c, label, data) {
        return { label: label, data: data, backgroundColor: color, hoverBackgroundColor: color, borderRadius: 4, borderSkipped: 'start', maxBarThickness: 24, borderWidth: 0 };
    }

    function draw() {
        charts.forEach(function (chart) { chart.destroy(); });
        charts = [];
        var c = palette();

        var line = document.getElementById('cfLineChart');
        if (line) {
            var lineOptions = base(c);
            lineOptions.plugins.cfCrosshair = { color: c.ink2 };
            lineOptions.plugins.cfEndLabels = { color: c.ink };
            charts.push(new Chart(line, {
                type: 'line',
                data: { labels: series.labels, datasets: [
                    { label: 'Contributed', data: series.raisedTotal, borderColor: c.inn, backgroundColor: c.inn, borderWidth: 2, borderCapStyle: 'round', borderJoinStyle: 'round', pointRadius: 0, pointHoverRadius: 5, pointHoverBorderWidth: 2, pointHoverBorderColor: c.surface, pointHitRadius: 12, tension: 0.15 },
                    { label: 'Spent', data: series.spentTotal, borderColor: c.out, backgroundColor: c.out, borderWidth: 2, borderCapStyle: 'round', borderJoinStyle: 'round', pointRadius: 0, pointHoverRadius: 5, pointHoverBorderWidth: 2, pointHoverBorderColor: c.surface, pointHitRadius: 12, tension: 0.15 }
                ] },
                options: lineOptions,
                plugins: [crosshair, endLabels]
            }));
        }

        var bar = document.getElementById('cfBarChart');
        if (bar) {
            charts.push(new Chart(bar, {
                type: 'bar',
                data: { labels: series.labels, datasets: [bars(c.inn, c, 'Contributed', series.raised), bars(c.out, c, 'Spent', series.spent)] },
                options: Object.assign(base(c), { datasets: { bar: { categoryPercentage: 0.72, barPercentage: 0.86 } } })
            }));
        }

        var topCanvas = document.getElementById('cfTopChart');
        if (topCanvas) {
            if (!top.length) { topCanvas.closest('.cf-card').hidden = true; return; }
            var topOptions = base(c, { indexAxis: 'y' });
            topOptions.interaction = { mode: 'index', axis: 'y', intersect: false };
            topOptions.scales = {
                x: { beginAtZero: true, grid: { color: c.grid }, border: { display: false }, ticks: { color: c.ink2, callback: tick, maxTicksLimit: 5, font: { family: FONT } } },
                y: { grid: { display: false }, border: { color: c.grid }, ticks: { color: c.ink, font: { family: FONT, weight: '600' }, callback: function (v) { var n = this.getLabelForValue(v); return n.length > 22 ? n.slice(0, 21) + '…' : n; } } }
            };
            charts.push(new Chart(topCanvas, {
                type: 'bar',
                data: { labels: top.map(function (r) { return r.name; }), datasets: [bars(c.inn, c, 'Contributed', top.map(function (r) { return r.raised; })), bars(c.out, c, 'Spent', top.map(function (r) { return r.spent; }))] },
                options: Object.assign(topOptions, { datasets: { bar: { categoryPercentage: 0.74, barPercentage: 0.86, maxBarThickness: 14 } } })
            }));
        }
    }

    draw();
    window.addEventListener('mlk:themechange', draw);
})();
</script>
@endif
@endsection
