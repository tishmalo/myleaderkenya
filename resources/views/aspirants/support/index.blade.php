@extends('layouts.aspirant')
@section('title', 'Support & Contributions')
@section('content')
@php
    $money = fn ($v) => 'KES '.number_format((float) $v, 2);
    $status = $account?->status;
    $open = in_array($status, ['active', 'paused', 'closed'], true);
    $badges = ['pending' => 'is-amber', 'approved' => 'is-sky', 'paid' => 'is-green', 'rejected' => 'is-red', 'cancelled' => 'is-grey'];
@endphp
<style>
.fund-layout{display:flex;gap:28px;padding:28px;min-height:100vh;background:var(--lt-bg-080808, #080808);color:var(--lt-fg-f5f5f0, #f5f5f0)}
.fund-main{min-width:0;flex:1;display:grid;gap:22px;align-content:start}
.fund-kicker{color:var(--lt-fg-34d399, #34d399);font-size:11px;font-weight:900;letter-spacing:.22em;text-transform:uppercase}
.fund-title{margin:7px 0 6px;font:700 36px 'Oswald',sans-serif}
.fund-muted{color:var(--lt-fg-a1a1aa, #a1a1aa);font-size:14px;line-height:1.55}
.fund-alert{border-radius:12px;padding:12px 14px;font-size:14px}
.fund-alert.ok{background:rgba(16,185,129,.12);color:var(--lt-fg-a7f3d0, #a7f3d0)}
.fund-alert.err{background:rgba(239,68,68,.12);color:var(--lt-fg-fecaca, #fecaca)}
.fund-card{border:1px solid var(--lt-bd-29292d, #29292d);border-radius:18px;background:var(--lt-bg-151517, #151517);padding:22px}
.fund-card h2{font:600 20px 'Oswald',sans-serif;margin:0 0 6px}
.fund-limit-bar{height:10px;margin:12px 0 8px;border-radius:999px;background:rgba(var(--lt-ink, 255,255,255),calc(.08 * var(--lt-tint, 1)));overflow:hidden}.fund-limit-bar span{display:block;height:100%;background:linear-gradient(90deg,#a88a20,#D4AF37)}
.fund-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px}
.fund-stat{border:1px solid var(--lt-bd-29292d, #29292d);border-radius:16px;background:var(--lt-bg-111113, #111113);padding:16px}
.fund-stat span{display:block;color:var(--lt-fg-a1a1aa, #a1a1aa);font-size:11px;letter-spacing:.12em;text-transform:uppercase}
.fund-stat strong{display:block;margin-top:6px;font:700 22px 'Oswald',sans-serif}
.fund-stat.hl{border-color:rgba(16,185,129,.4);background:rgba(16,185,129,.08)}
.fund-stat.hl strong{color:var(--lt-fg-6ee7b7, #6ee7b7)}
.fund-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.fund-field{display:grid;gap:6px;font-size:13px;color:var(--lt-fg-d4d4d8, #d4d4d8)}
.fund-field.full{grid-column:1/-1}
.fund-field input,.fund-field select,.fund-field textarea{width:100%;border:1px solid var(--lt-bd-3f3f46, #3f3f46);border-radius:12px;background:var(--lt-bg-0d0d0f, #0d0d0f);padding:11px 12px;color:var(--lt-fg-ffffff, #fff);font:inherit}
.fund-field textarea{min-height:96px;resize:vertical}
.fund-btn{display:inline-flex;align-items:center;gap:8px;border:0;border-radius:11px;background:#059669;padding:11px 16px;color:#fff;font-weight:800;font-size:14px;cursor:pointer;text-decoration:none}
.fund-btn.ghost{background:var(--lt-bg-242427, #242427);color:var(--lt-fg-e4e4e7, #e4e4e7)}
.fund-btn.small{padding:7px 11px;font-size:12px}
.fund-share{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-top:12px}
.fund-share input{flex:1;min-width:220px;border:1px solid var(--lt-bd-3f3f46, #3f3f46);border-radius:11px;background:var(--lt-bg-0d0d0f, #0d0d0f);padding:10px 12px;color:var(--lt-fg-d4d4d8, #d4d4d8)}
.fund-badge{display:inline-block;border-radius:999px;padding:4px 10px;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.06em}
.fund-badge.is-amber{background:rgba(245,158,11,.15);color:var(--lt-fg-fcd34d, #fcd34d)}.fund-badge.is-sky{background:rgba(14,165,233,.15);color:var(--lt-fg-7dd3fc, #7dd3fc)}
.fund-badge.is-green{background:rgba(16,185,129,.15);color:var(--lt-fg-6ee7b7, #6ee7b7)}.fund-badge.is-red{background:rgba(239,68,68,.15);color:var(--lt-fg-fca5a5, #fca5a5)}
.fund-badge.is-grey{background:var(--lt-bg-27272a, #27272a);color:var(--lt-fg-a1a1aa, #a1a1aa)}
.fund-list{display:grid;gap:12px;margin-top:14px}
.fund-item{border:1px solid var(--lt-bd-27272a, #27272a);border-radius:14px;background:var(--lt-bg-111113, #111113);padding:16px}
.fund-item-head{display:flex;justify-content:space-between;gap:14px;align-items:flex-start}
.fund-item-head strong{font-size:16px}
.fund-item p{margin:8px 0 0;color:var(--lt-fg-d4d4d8, #d4d4d8);font-size:14px;white-space:pre-line}
.fund-meta{color:var(--lt-fg-a1a1aa, #a1a1aa);font-size:12px;margin-top:4px}
.fund-receipts{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.fund-receipts a,.fund-receipts span{border-radius:9px;background:var(--lt-bg-1f1f23, #1f1f23);padding:5px 9px;color:var(--lt-fg-d4d4d8, #d4d4d8);font-size:12px;text-decoration:none}
.fund-inline{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:12px}
.fund-inline input[type=text]{flex:1;min-width:180px;border:1px solid var(--lt-bd-3f3f46, #3f3f46);border-radius:10px;background:var(--lt-bg-0d0d0f, #0d0d0f);padding:8px 10px;color:var(--lt-fg-ffffff, #fff);font-size:13px}
.fund-inline input[type=file]{color:var(--lt-fg-a1a1aa, #a1a1aa);font-size:12px}
.fund-table{width:100%;border-collapse:collapse;font-size:14px;margin-top:12px}
.fund-table th{color:var(--lt-fg-a1a1aa, #a1a1aa);font-size:11px;letter-spacing:.1em;text-transform:uppercase;text-align:left;padding:8px 10px;border-bottom:1px solid var(--lt-bd-27272a, #27272a)}
.fund-table td{padding:12px 10px;border-bottom:1px solid var(--lt-bd-1f1f23, #1f1f23);vertical-align:top}
.fund-table .num{text-align:right;white-space:nowrap}
.fund-note{margin-top:6px;color:var(--lt-fg-a1a1aa, #a1a1aa);font-size:13px;font-style:italic}
.fund-old{margin-top:8px;border-left:3px solid #10b981;padding:10px 14px;background:var(--lt-bg-101412, #101412);color:var(--lt-fg-d4d4d8, #d4d4d8)}
.fund-reply-form{display:grid;gap:9px;margin-top:12px}
.fund-reply-form textarea{min-height:80px;border:1px solid var(--lt-bd-3f3f46, #3f3f46);border-radius:12px;background:var(--lt-bg-242427, #242427);padding:12px;color:var(--lt-fg-ffffff, #fff)}
.fund-reply-form button{justify-self:start}
.fund-charts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:16px}
.fund-chart{border:1px solid var(--lt-bd-27272a, #27272a);border-radius:14px;background:var(--lt-bg-111113, #111113);padding:14px 14px 10px}
.fund-chart h3{margin:0;font:600 15px 'Oswald',sans-serif}
.fund-chart .fund-meta{margin:2px 0 8px}
.fund-chart-box{position:relative;height:220px}
.fund-legend{display:flex;flex-wrap:wrap;gap:14px;margin:4px 0 8px;font-size:12px;color:var(--lt-fg-d4d4d8, #d4d4d8)}
.fund-legend span{display:inline-flex;align-items:center;gap:6px}
.fund-swatch{display:inline-block;width:18px;height:0;border-top:3px solid var(--sw)}
.fund-swatch.dashed{border-top-style:dashed}
.fund-swatch.box{width:11px;height:11px;border:0;border-radius:3px;background:var(--sw)}
.fund-cats{display:grid;gap:8px;margin-top:14px}
.fund-cat{display:grid;grid-template-columns:minmax(120px,220px) 1fr auto;gap:10px;align-items:center;font-size:13px}
.fund-cat-bar{height:8px;border-radius:999px;background:rgba(var(--lt-ink, 255,255,255),calc(.08 * var(--lt-tint, 1)));overflow:hidden}
.fund-cat-bar span{display:block;height:100%;border-radius:999px;background:var(--fund-spent)}
.fund-timeline{position:relative;margin-top:18px;padding-left:30px}
.fund-timeline:before{content:"";position:absolute;left:11px;top:4px;bottom:4px;width:2px;background:var(--lt-bd-29292d, #29292d)}
.fund-tl{position:relative;padding:0 0 18px}
.fund-tl-dot{position:absolute;left:-30px;top:0;display:grid;place-items:center;width:24px;height:24px;border-radius:999px;font-size:11px;border:2px solid var(--lt-bg-151517, #151517)}
.fund-tl-dot.paid{background:#059669;color:#fff}.fund-tl-dot.pending{background:#b45309;color:#fff}.fund-tl-dot.failed{background:#b91c1c;color:#fff}
.fund-tl-card{border:1px solid var(--lt-bd-27272a, #27272a);border-radius:14px;background:var(--lt-bg-111113, #111113);padding:12px 14px}
.fund-tl-card.failed{opacity:.75}
.fund-tl-amounts{display:flex;flex-wrap:wrap;gap:6px 16px;margin-top:6px;font-size:13px;color:var(--lt-fg-d4d4d8, #d4d4d8)}
.fund-fee-preview{grid-column:1/-1;border-radius:12px;background:var(--lt-bg-0d0d0f, #0d0d0f);border:1px dashed var(--lt-bd-3f3f46, #3f3f46);padding:10px 12px;font-size:13px;color:var(--lt-fg-d4d4d8, #d4d4d8)}
:root{--fund-raised:#10b981;--fund-spent:#b8962e}
html[data-theme="light"]{--fund-raised:#059669;--fund-spent:#b07d12}
@media(max-width:1100px){.fund-charts{grid-template-columns:1fr}}
@media(max-width:900px){.fund-layout{display:block;padding:16px}.fund-main{margin-top:22px}.fund-grid{grid-template-columns:1fr}.fund-item-head{display:block}.fund-table{display:block;overflow-x:auto}}
.agr-dialog{width:min(920px,calc(100vw - 24px));max-height:calc(100vh - 24px);padding:0;border:0;border-radius:18px;background:var(--lt-bg-151517, #151517);color:var(--lt-fg-f5f5f0, #f5f5f0);box-shadow:0 30px 80px rgba(0,0,0,.6)}
.agr-dialog[open]{display:flex;flex-direction:column}
.agr-dialog::backdrop{background:rgba(0,0,0,.7);backdrop-filter:blur(3px)}
.agr-dialog-bar{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 20px;border-bottom:1px solid var(--lt-bd-29292d, #29292d);font:600 18px 'Oswald',sans-serif}
.agr-dialog-close{background:none;border:0;color:inherit;font-size:28px;line-height:1;cursor:pointer}
.agr-dialog-body{overflow:auto;padding:20px;background:var(--lt-bg-0d0d0f, #0d0d0f)}
.agr-dialog-foot{display:grid;gap:12px;padding:16px 20px;border-top:1px solid var(--lt-bd-29292d, #29292d)}
.agr-check{display:flex;gap:10px;align-items:flex-start;font-size:14px;line-height:1.45;color:var(--lt-fg-d4d4d8, #d4d4d8)}
.agr-check input{margin-top:3px;width:18px;height:18px;accent-color:#10b981}
.agr-dialog-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap}
</style>
<div class="fund-layout">
    @include('components.aspirant-sidebar')
    <main class="fund-main">
        <header>
            <p class="fund-kicker">{{ $candidate->name }}</p>
            <h1 class="fund-title">Support &amp; Contributions</h1>
            <p class="fund-muted">Supporters contribute to your campaign through My Leader Kenya. Every shilling you withdraw is recorded with what it was used for, and your contributors can follow it.</p>
        </header>

        @if(session('success'))<div class="fund-alert ok">{{ session('success') }}</div>@endif
        @if($errors->any())
            <div class="fund-alert err">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif

        @unless($open)
            <section class="fund-card">
                @if($status === 'requested')
                    <h2><i class="fas fa-hourglass-half" style="color:var(--lt-fg-fcd34d, #fcd34d)"></i> Request sent</h2>
                    <p class="fund-muted">An admin is reviewing your request to receive contributions. You will get an email once it is switched on. You can still edit what supporters will read.</p>
                @else
                    <h2>Receive contributions from supporters</h2>
                    <p class="fund-muted">Ask the My Leader Kenya team to switch on contributions for your profile. Supporters pay by M-Pesa, Airtel Money, T-Kash or card.</p>
                @endif
                @if($charges->isNotEmpty())
                    <p class="fund-muted" style="margin-top:8px">Platform charges per contribution: {{ $charges->map(fn ($c) => $c->name.' '.$c->label())->join(', ') }}.</p>
                @endif
                @if($signedAgreement)
                    <p class="fund-muted" style="margin-top:8px" data-signed-agreement>
                        <i class="fas fa-file-signature" style="color:var(--lt-fg-34d399, #34d399)"></i>
                        You signed the Code of Conduct and Funds Undertaking on {{ $signedAgreement->signed_at->timezone('Africa/Nairobi')->format('j M Y') }}.
                        <a href="{{ route('aspirant.support.agreement') }}" target="_blank" style="color:var(--lt-fg-34d399, #34d399)">View or print it</a>
                    </p>
                @endif
                <form method="POST" action="{{ route('aspirant.support.activation') }}" class="fund-grid" style="margin-top:16px" id="fundActivationForm">
                    @csrf
                    <label class="fund-field full">Tell supporters why they should back your campaign
                        <textarea name="pitch" required minlength="30" maxlength="2000" placeholder="What you stand for and what the money will do…">{{ old('pitch', $account?->pitch) }}</textarea>
                    </label>
                    <label class="fund-field">Fundraising goal in KES (optional)
                        <input type="number" name="goal_amount" min="1000" value="{{ old('goal_amount', $account?->goal_amount) }}">
                    </label>
                    <div class="fund-field" style="align-content:end">
                        @if($needsAgreement)
                            <button class="fund-btn" type="button" data-open-agreement><i class="fas fa-file-signature"></i> Request activation</button>
                            <span class="fund-meta">You will be asked to sign the Code of Conduct and Funds Undertaking.</span>
                        @else
                            <button class="fund-btn" type="submit"><i class="fas fa-paper-plane"></i> {{ $status === 'requested' ? 'Update request' : 'Request activation' }}</button>
                        @endif
                    </div>

                    @if($needsAgreement)
                        <dialog class="agr-dialog" id="agreementDialog" aria-labelledby="agreementDialogTitle" @if($errors->hasAny(['signature_name', 'agreement_accepted'])) data-open-on-load @endif>
                            <div class="agr-dialog-bar">
                                <strong id="agreementDialogTitle">Sign before sending your request</strong>
                                <button type="button" class="agr-dialog-close" data-close-agreement aria-label="Close">&times;</button>
                            </div>
                            <div class="agr-dialog-body">
                                @include('aspirants.funding.agreement._document', [
                                    'body' => $agreementTerms,
                                    'candidateName' => $candidate->name,
                                    'positionLabel' => $candidate->position?->name,
                                    'version' => $agreementVersion,
                                    'signatureSlot' => '<div class="agr-sign-line empty" data-signature-preview>Your typed name appears here</div>',
                                ])
                            </div>
                            <div class="agr-dialog-foot">
                                <label class="fund-field">Type your full name to sign
                                    <input type="text" name="signature_name" maxlength="120" autocomplete="name" required
                                           value="{{ old('signature_name') }}" placeholder="{{ auth()->user()->name }}" data-signature-input>
                                </label>
                                <label class="agr-check">
                                    <input type="checkbox" name="agreement_accepted" value="1" required @checked(old('agreement_accepted'))>
                                    <span>I have read this undertaking, I agree to be bound by it, and I accept my typed name as my signature.</span>
                                </label>
                                <div class="agr-dialog-actions">
                                    <button type="button" class="fund-btn ghost" data-close-agreement>Cancel</button>
                                    <button type="submit" class="fund-btn" data-sign-agreement><i class="fas fa-pen-nib"></i> Sign and send request</button>
                                </div>
                            </div>
                        </dialog>
                    @endif
                </form>
            </section>
        @else
            @if($status !== 'active')
                <div class="fund-alert err">Contributions are <strong>{{ $status }}</strong> for your profile{{ $account->admin_note ? ': '.$account->admin_note : '' }}. You can still withdraw your balance.</div>
            @endif

            <section class="fund-card" id="contributions">
                <h2>Contributions</h2>
                <p class="fund-muted">Money your supporters have sent, and how it has been spent.</p>

                <div class="fund-stats" style="margin-top:14px">
                    <div class="fund-stat"><span>Raised</span><strong>{{ $money($totals['raised']) }}</strong><div class="fund-meta">{{ $totals['contributions'] }} contributions</div></div>
                    <div class="fund-stat"><span>Platform charges</span><strong>{{ $money($totals['fees']) }}</strong></div>
                    <div class="fund-stat"><span>Spent (paid out)</span><strong>{{ $money($totals['paid_out']) }}</strong></div>
                    <div class="fund-stat"><span>In review</span><strong>{{ $money($totals['in_review']) }}</strong></div>
                    <div class="fund-stat hl"><span>Available</span><strong>{{ $money($totals['available']) }}</strong></div>
                </div>

                @if(count($activity['labels']) > 0)
                    <div class="fund-charts">
                        <div class="fund-chart">
                            <h3>Raised and spent so far</h3>
                            <div class="fund-meta">Running totals, by {{ $activity['unit'] }}</div>
                            <div class="fund-legend" aria-hidden="true">
                                <span><i class="fund-swatch" style="--sw:var(--fund-raised)"></i> Raised</span>
                                <span><i class="fund-swatch dashed" style="--sw:var(--fund-spent)"></i> Spent</span>
                            </div>
                            <div class="fund-chart-box"><canvas id="fundLineChart" role="img" aria-label="Running totals of money raised and spent"></canvas></div>
                        </div>
                        <div class="fund-chart">
                            <h3>Each {{ $activity['unit'] }}: contributions and spending</h3>
                            <div class="fund-meta">Money in and money out per {{ $activity['unit'] }}</div>
                            <div class="fund-legend" aria-hidden="true">
                                <span><i class="fund-swatch box" style="--sw:var(--fund-raised)"></i> Contributions</span>
                                <span><i class="fund-swatch box" style="--sw:var(--fund-spent)"></i> Spending</span>
                            </div>
                            <div class="fund-chart-box"><canvas id="fundBarChart" role="img" aria-label="Contributions and spending per {{ $activity['unit'] }}"></canvas></div>
                        </div>
                    </div>

                    @if($activity['byCategory'] !== [])
                        @php $maxCat = max(array_column($activity['byCategory'], 'amount')) ?: 1; @endphp
                        <h3 style="margin:18px 0 0;font:600 15px 'Oswald',sans-serif">What the money was spent on</h3>
                        <div class="fund-cats">
                            @foreach($activity['byCategory'] as $cat)
                                <div class="fund-cat">
                                    <span>{{ $cat['label'] }}</span>
                                    <div class="fund-cat-bar"><span style="width: {{ max(2, round($cat['amount'] / $maxCat * 100)) }}%"></span></div>
                                    <strong>{{ $money($cat['amount']) }}</strong>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <details style="margin-top:14px">
                        <summary class="fund-muted" style="cursor:pointer">Show the chart figures as a table</summary>
                        <table class="fund-table">
                            <thead><tr><th>{{ ucfirst($activity['unit']) }}</th><th class="num">Contributions</th><th class="num">Spending</th><th class="num">Raised so far</th><th class="num">Spent so far</th></tr></thead>
                            <tbody>
                                @foreach($activity['labels'] as $i => $label)
                                    @if($activity['raised'][$i] > 0 || $activity['spent'][$i] > 0)
                                        <tr><td>{{ $label }}</td><td class="num">{{ $money($activity['raised'][$i]) }}</td><td class="num">{{ $money($activity['spent'][$i]) }}</td><td class="num">{{ $money($activity['raisedTotal'][$i]) }}</td><td class="num">{{ $money($activity['spentTotal'][$i]) }}</td></tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </details>
                @endif

                <h3 style="margin:22px 0 0;font:600 15px 'Oswald',sans-serif">History</h3>
                @if($contributions->isEmpty())
                    <p class="fund-muted" style="margin-top:6px">No contributions yet. Share your support page to get started.</p>
                @else
                    @php
                        $tlIcons = ['paid' => 'fa-check', 'pending' => 'fa-hourglass-half', 'failed' => 'fa-xmark'];
                        $tlLabels = ['paid' => 'Received', 'pending' => 'Waiting for payment', 'failed' => 'Not completed'];
                    @endphp
                    <ol class="fund-timeline" style="list-style:none;margin-bottom:0">
                        @foreach($contributions as $contribution)
                            <li class="fund-tl">
                                <span class="fund-tl-dot {{ $contribution->status }}" title="{{ $tlLabels[$contribution->status] ?? $contribution->status }}"><i class="fas {{ $tlIcons[$contribution->status] ?? 'fa-circle' }}"></i></span>
                                <div class="fund-tl-card {{ $contribution->status }}">
                                    <div class="fund-item-head">
                                        <div>
                                            <strong>{{ $money($contribution->amount) }}</strong> from {{ $contribution->displayName() }}
                                            <div class="fund-meta">{{ ($contribution->paid_at ?? $contribution->created_at)->timezone('Africa/Nairobi')->format('d M Y, H:i') }} · {{ $contribution->channelLabel() }}{{ $contribution->transaction_code ? ' · '.$contribution->transaction_code : '' }}</div>
                                        </div>
                                        <span class="fund-badge {{ ['paid' => 'is-green', 'pending' => 'is-amber', 'failed' => 'is-red'][$contribution->status] ?? 'is-grey' }}">{{ $tlLabels[$contribution->status] ?? $contribution->status }}</span>
                                    </div>
                                    @if($contribution->status === 'paid')
                                        <div class="fund-tl-amounts">
                                            <span>To you: <strong>{{ $money($contribution->net_amount) }}</strong></span>
                                            <span>Spent: <strong>{{ $money($contribution->spent_amount ?? 0) }}</strong></span>
                                            <span>Left: <strong>{{ $money(max(0, (float) $contribution->net_amount - (float) ($contribution->spent_amount ?? 0))) }}</strong></span>
                                        </div>
                                    @elseif($contribution->status === 'failed' && $contribution->result_desc)
                                        <div class="fund-meta">{{ $contribution->result_desc }}</div>
                                    @endif
                                    @if($contribution->message)<div class="fund-note">“{{ $contribution->message }}”</div>@endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                    <div>{{ $contributions->links() }}</div>
                @endif
            </section>

            @if($spendingLimit)
                <section class="fund-card" data-spending-limit>
                    <h2><i class="fas fa-scale-balanced" style="color:var(--gold, #D4AF37)"></i> Campaign spending limit</h2>
                    <p class="fund-muted">{{ $spendingLimit['message'] }}</p>
                    <div class="fund-limit-bar"><span style="width: {{ $spendingLimit['percent'] }}%"></span></div>
                    <p class="fund-muted">{{ $money($spendingLimit['raised']) }} raised of the {{ $money($spendingLimit['limit']) }} limit &middot; {{ $money($spendingLimit['remaining']) }} remaining. Plan your spending to stay within the limit.</p>
                </section>
            @endif

            <section class="fund-card">
                <h2>Your support page</h2>
                <p class="fund-muted">Share this link with your supporters.@if($signedAgreement) <a href="{{ route('aspirant.support.agreement') }}" target="_blank" style="color:var(--lt-fg-34d399, #34d399)" data-signed-agreement><i class="fas fa-file-signature"></i> Your signed undertaking</a>@endif</p>
                <div class="fund-share">
                    <input type="text" readonly value="{{ route('aspirants.support', $candidate) }}" onclick="this.select()">
                    <a class="fund-btn ghost" href="{{ route('aspirants.support', $candidate) }}" target="_blank"><i class="fas fa-arrow-up-right-from-square"></i> Open</a>
                </div>
                <details style="margin-top:14px">
                    <summary class="fund-muted" style="cursor:pointer">Edit your message to supporters</summary>
                    <form method="POST" action="{{ route('aspirant.support.activation') }}" class="fund-grid" style="margin-top:12px">
                        @csrf
                        <label class="fund-field full">Message
                            <textarea name="pitch" required minlength="30" maxlength="2000">{{ old('pitch', $account->pitch) }}</textarea>
                        </label>
                        <label class="fund-field">Goal in KES (optional)
                            <input type="number" name="goal_amount" min="1000" value="{{ old('goal_amount', $account->goal_amount) }}">
                        </label>
                        <div class="fund-field" style="align-content:end"><button class="fund-btn" type="submit">Save</button></div>
                    </form>
                </details>
            </section>

            <section class="fund-card">
                <h2>Withdraw</h2>
                <p class="fund-muted">State what the money is for. Your contributors will see this, along with any receipts you add after the payout. Minimum {{ $money($minWithdrawal) }}.</p>
                @if($withdrawalCharges->isNotEmpty())
                    <p class="fund-muted" style="margin-top:6px">Withdrawal fees, taken from the amount you withdraw: {{ $withdrawalCharges->map(fn ($c) => $c->name.' '.$c->label())->join(', ') }}.</p>
                @endif
                @if($totals['available'] >= $minWithdrawal)
                    <form method="POST" action="{{ route('aspirant.support.withdrawals.store') }}" class="fund-grid" style="margin-top:14px">
                        @csrf
                        <label class="fund-field">Amount (KES)
                            <input type="number" name="amount" step="0.01" min="{{ $minWithdrawal }}" max="{{ $totals['available'] }}" value="{{ old('amount') }}" required data-withdraw-amount>
                        </label>
                        <label class="fund-field">Usage
                            <select name="usage_category" required>
                                <option value="">Choose…</option>
                                @foreach($usageCategories as $key => $label)
                                    <option value="{{ $key }}" @selected(old('usage_category') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="fund-field full">What exactly will this money pay for?
                            <textarea name="usage_description" required minlength="20" maxlength="2000" placeholder="e.g. Printing 2,000 posters and 500 T-shirts for the Kiambu ward tour.">{{ old('usage_description') }}</textarea>
                        </label>
                        <label class="fund-field">Pay me by
                            <select name="payout_method" required>
                                @foreach($payoutMethods as $key => $label)
                                    <option value="{{ $key }}" @selected(old('payout_method') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="fund-field">M-Pesa number or bank details
                            <input type="text" name="payout_account" maxlength="255" value="{{ old('payout_account') }}" required placeholder="0712 345 678 / Bank, branch, account name & number">
                        </label>
                        @if($withdrawalCharges->isNotEmpty())
                            <div class="fund-fee-preview" data-withdraw-preview
                                 data-charges='@json($withdrawalCharges->map(fn ($c) => ['name' => $c->name, 'type' => $c->type, 'value' => (float) $c->value])->values())'>
                                Enter an amount to see the fees and what you will receive.
                            </div>
                        @endif
                        <div class="fund-field full"><button class="fund-btn" type="submit"><i class="fas fa-money-bill-transfer"></i> Request withdrawal</button></div>
                    </form>
                @else
                    <p class="fund-muted" style="margin-top:10px">You need at least {{ $money($minWithdrawal) }} available to withdraw.</p>
                @endif

                <div class="fund-list">
                    @foreach($withdrawals as $withdrawal)
                        <article class="fund-item">
                            <div class="fund-item-head">
                                <div>
                                    <strong>{{ $money($withdrawal->amount) }}</strong> · {{ $withdrawal->usageLabel() }}
                                    @if((float) $withdrawal->fees_total > 0)
                                        <div class="fund-meta">Fees {{ $money($withdrawal->fees_total) }} · you receive {{ $money($withdrawal->payoutAmount()) }}</div>
                                    @endif
                                    <div class="fund-meta">Requested {{ $withdrawal->created_at->format('d M Y') }} · to {{ $withdrawal->payoutMethodLabel() }}{{ $withdrawal->payout_reference ? ' · ref '.$withdrawal->payout_reference : '' }}</div>
                                </div>
                                <span class="fund-badge {{ $badges[$withdrawal->status] ?? 'is-grey' }}">{{ $withdrawal->status }}</span>
                            </div>
                            <p>{{ $withdrawal->usage_description }}</p>
                            @if($withdrawal->status === 'approved')<div class="fund-note" data-payout-pending>Approved. My Leader Kenya is sending {{ 'KES '.number_format((float) $withdrawal->payoutAmount(), 2) }} to {{ $withdrawal->payout_account }}; it shows as paid, with the payment code, once sent.</div>@endif
                            @if($withdrawal->admin_note)<div class="fund-note">Admin: {{ $withdrawal->admin_note }}</div>@endif
                            @if($withdrawal->receipts->isNotEmpty())
                                <div class="fund-receipts">
                                    @foreach($withdrawal->receipts as $receipt)
                                        @if($receipt->fileUrl())<a href="{{ $receipt->fileUrl() }}" target="_blank"><i class="fas fa-paperclip"></i> {{ $receipt->original_name ?: 'Receipt' }}</a>@endif
                                        @if($receipt->note)<span>{{ $receipt->note }}</span>@endif
                                    @endforeach
                                </div>
                            @endif
                            @if($withdrawal->status === 'pending')
                                <form method="POST" action="{{ route('aspirant.support.withdrawals.cancel', $withdrawal) }}" class="fund-inline">
                                    @csrf
                                    <button class="fund-btn ghost small" type="submit">Cancel request</button>
                                </form>
                            @elseif(in_array($withdrawal->status, ['approved', 'paid'], true))
                                <form method="POST" action="{{ route('aspirant.support.withdrawals.receipts', $withdrawal) }}" enctype="multipart/form-data" class="fund-inline">
                                    @csrf
                                    <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf">
                                    <input type="text" name="note" maxlength="500" placeholder="Note on how it was spent">
                                    <button class="fund-btn ghost small" type="submit"><i class="fas fa-upload"></i> Add receipt</button>
                                </form>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>

        @endunless

        @if($supports->isNotEmpty())
            <section class="fund-card">
                <h2>Earlier direct support</h2>
                <p class="fund-muted">Support received before contributions moved to OneKitty. Total after fees: {{ $money($supportTotal) }}.</p>
                <div class="fund-list">
                    @foreach($supports as $support)
                        <article class="fund-item">
                            <div class="fund-item-head">
                                <div><strong>{{ $support->supporter_name }}</strong><div class="fund-meta">{{ $support->paid_at?->format('d M Y, H:i') }}</div></div>
                                <strong style="color:var(--lt-fg-6ee7b7, #6ee7b7)">{{ $money($support->aspirant_amount) }}</strong>
                            </div>
                            <div class="fund-old">{{ $support->message }}</div>
                            @if($support->replied_at)
                                <div class="fund-note">Your reply: {{ $support->aspirant_reply }}</div>
                            @else
                                <form method="POST" action="{{ route('aspirant.support.reply', $support) }}" class="fund-reply-form">@csrf<textarea name="reply" maxlength="1000" required placeholder="Write a thank-you reply..."></textarea><button class="fund-btn small" type="submit">Send reply</button></form>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </main>
</div>

<script>
(function () {
    var dialog = document.getElementById('agreementDialog');
    if (!dialog) return;
    var form = document.getElementById('fundActivationForm');
    var input = dialog.querySelector('[data-signature-input]');
    var preview = dialog.querySelector('[data-signature-preview]');
    var placeholder = preview.textContent;

    var showName = function () {
        var name = input.value.trim();
        preview.textContent = name || placeholder;
        preview.classList.toggle('empty', !name);
    };
    var open = function () { dialog.showModal(); dialog.querySelector('.agr-dialog-body').scrollTop = 0; };

    document.querySelector('[data-open-agreement]').addEventListener('click', function () {
        // Check the request itself first; the undertaking is the last step.
        var pitch = form.querySelector('[name="pitch"]');
        var goal = form.querySelector('[name="goal_amount"]');
        if (!pitch.reportValidity() || !goal.reportValidity()) return;
        open();
    });
    dialog.querySelectorAll('[data-close-agreement]').forEach(function (button) {
        button.addEventListener('click', function () { dialog.close(); });
    });
    input.addEventListener('input', showName);
    showName();
    if (dialog.hasAttribute('data-open-on-load')) open();
})();
</script>
<script>
(function () {
    var preview = document.querySelector('[data-withdraw-preview]');
    var input = document.querySelector('[data-withdraw-amount]');
    if (preview && input) {
        var charges = JSON.parse(preview.dataset.charges || '[]');
        var fmt = function (v) { return 'KES ' + v.toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
        var update = function () {
            var amount = parseFloat(input.value);
            if (!(amount > 0)) { preview.textContent = 'Enter an amount to see the fees and what you will receive.'; return; }
            var total = 0, parts = [];
            charges.forEach(function (c) {
                var fee = c.type === 'percent' ? Math.round(amount * c.value) / 100 : c.value;
                fee = Math.min(fee, Math.max(0, amount - total));
                total = Math.round((total + fee) * 100) / 100;
                parts.push(c.name + ' ' + fmt(fee));
            });
            preview.textContent = 'Fees: ' + parts.join(', ') + ' · You receive ' + fmt(Math.max(0, amount - total));
        };
        input.addEventListener('input', update);
        update();
    }
})();
</script>

@if($open && count($activity['labels']) > 0)
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var data = @json($activity);
    var charts = [];
    var money = function (v) { return 'KES ' + Number(v).toLocaleString('en-KE', { maximumFractionDigits: 2 }); };
    var short = function (v) { return v >= 1e6 ? (v / 1e6).toFixed(1) + 'M' : v >= 1e3 ? Math.round(v / 1e3) + 'k' : v; };

    function colours() {
        var styles = getComputedStyle(document.documentElement);
        var t = window.mlkChartTheme ? window.mlkChartTheme() : { text: 'rgba(245,245,240,0.55)', grid: 'rgba(255,255,255,0.04)', surface: '#161616' };
        return { raised: styles.getPropertyValue('--fund-raised').trim() || '#10b981', spent: styles.getPropertyValue('--fund-spent').trim() || '#b8962e', t: t };
    }

    function options(c) {
        return {
            responsive: true, maintainAspectRatio: false, animation: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: function (ctx) { return ' ' + ctx.dataset.label + ': ' + money(ctx.parsed.y); } } }
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: c.t.text, maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } },
                y: { beginAtZero: true, grid: { color: c.t.grid }, border: { display: false }, ticks: { color: c.t.text, callback: short, maxTicksLimit: 5 } }
            }
        };
    }

    function draw() {
        charts.forEach(function (chart) { chart.destroy(); });
        charts = [];
        var c = colours();
        var line = document.getElementById('fundLineChart');
        var bar = document.getElementById('fundBarChart');
        if (line) charts.push(new Chart(line, {
            type: 'line',
            data: { labels: data.labels, datasets: [
                { label: 'Raised', data: data.raisedTotal, borderColor: c.raised, backgroundColor: c.raised, borderWidth: 2, pointRadius: 0, pointHoverRadius: 5, tension: 0.2 },
                { label: 'Spent', data: data.spentTotal, borderColor: c.spent, backgroundColor: c.spent, borderWidth: 2, borderDash: [6, 4], pointRadius: 0, pointHoverRadius: 5, tension: 0.2 }
            ] },
            options: options(c)
        }));
        if (bar) charts.push(new Chart(bar, {
            type: 'bar',
            data: { labels: data.labels, datasets: [
                { label: 'Contributions', data: data.raised, backgroundColor: c.raised, borderRadius: 4, borderSkipped: 'start', maxBarThickness: 18 },
                { label: 'Spending', data: data.spent, backgroundColor: c.spent, borderRadius: 4, borderSkipped: 'start', maxBarThickness: 18 }
            ] },
            options: Object.assign(options(c), { datasets: { bar: { categoryPercentage: 0.7, barPercentage: 0.9 } } })
        }));
    }

    draw();
    window.addEventListener('mlk:themechange', draw);
})();
</script>
@endif
@endsection
