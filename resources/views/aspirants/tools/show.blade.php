@extends('layouts.landing')

@section('title', $module['title'] . ' - Aspirant Dashboard')

@section('content')
<style>
@import url('https://fonts.googleapis.com/css2?family=Oswald:wght@400;600;700&family=Barlow:wght@400;500;600;700;800&display=swap');
body { font-family:'Barlow',sans-serif; background:var(--lt-bg-090909, #090909); color:var(--lt-fg-f5f5f0, #f5f5f0); }
h1,h2,h3 { font-family:'Oswald',sans-serif; }
.flag-stripe { height:4px; background:linear-gradient(90deg,#006600 33%,var(--lt-bg-111111, #111) 33% 66%,#BB0000 66%); }
.tool-page { min-height:100vh; background:var(--lt-bg-090909, #090909); }
.tool-wrap { max-width:1440px; margin:0 auto; padding:26px 32px 84px; display:grid; grid-template-columns:280px minmax(0,1fr); gap:22px; align-items:start; }
.tool-content { min-width:0; }
.asp-sidebar { position:sticky; top:18px; max-height:calc(100vh - 36px); overflow:auto; border:1px solid rgba(var(--lt-ink, 255,255,255),calc(.09 * var(--lt-line, 1))); border-radius:8px; background:var(--lt-bg-101010, #101010); padding:18px; display:flex; flex-direction:column; }
.asp-sidebar-brand { border-bottom:1px solid rgba(var(--lt-ink, 255,255,255),calc(.08 * var(--lt-line, 1))); padding-bottom:16px; margin-bottom:14px; }
.asp-sidebar-brand span { display:block; color:#00A86B; font-size:11px; font-weight:900; letter-spacing:.16em; text-transform:uppercase; }
.asp-sidebar-brand strong { display:block; margin-top:4px; color:var(--lt-fg-ffffff, #fff); font-family:'Oswald',sans-serif; font-size:25px; line-height:1; }
.asp-sidebar-nav { display:grid; gap:7px; flex:1; }
.asp-sidebar-link { display:flex; align-items:center; gap:11px; min-height:42px; padding:0 12px; border:1px solid transparent; border-radius:8px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .66 * var(--lt-text-k, 1))); text-decoration:none; font-weight:800; font-size:13px; }
.asp-sidebar-link i { width:18px; color:#00A86B; text-align:center; }
.asp-sidebar-link:hover,.asp-sidebar-link.active { color:var(--lt-fg-ffffff, #fff); background:var(--lt-bg-171717, #171717); border-color:rgba(0,168,107,.26); }
.asp-sidebar-footer { margin-top:18px; padding-top:14px; border-top:1px solid rgba(var(--lt-ink, 255,255,255),calc(.08 * var(--lt-line, 1))); }
.asp-sidebar-logout { width:100%; display:flex; align-items:center; gap:11px; min-height:42px; padding:0 12px; border:1px solid rgba(239,68,68,.22); border-radius:8px; background:rgba(239,68,68,.08); color:var(--lt-fg-ffb4b4, #ffb4b4); font:inherit; font-size:13px; font-weight:900; cursor:pointer; }
.asp-sidebar-logout i { width:18px; text-align:center; }
.tool-top { display:flex; align-items:flex-start; justify-content:space-between; gap:18px; margin-bottom:24px; }
.tool-kicker { color:#00A86B; font-size:12px; font-weight:800; letter-spacing:.18em; text-transform:uppercase; }
.tool-title { margin:8px 0 0; color:var(--lt-fg-ffffff, #fff); font-size:42px; line-height:1; }
.tool-sub { margin:12px 0 0; max-width:720px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .62 * var(--lt-text-k, 1))); line-height:1.55; }
.tool-btn { display:inline-flex; align-items:center; gap:8px; border-radius:8px; border:1px solid rgba(var(--lt-ink, 255,255,255),calc(.12 * var(--lt-line, 1))); padding:11px 14px; color:var(--lt-fg-f5f5f0, #f5f5f0); text-decoration:none; font-size:13px; font-weight:800; text-transform:uppercase; letter-spacing:.06em; background:var(--lt-bg-141414, #141414); }
.tool-btn.primary { border-color:rgba(0,168,107,.45); background:#006600; }
.tool-btn[disabled] { opacity:.7; cursor:wait; }
.tool-spinner { display:none; width:14px; height:14px; border:2px solid rgba(var(--lt-ink, 255,255,255),calc(.45 * var(--lt-line, 1))); border-top-color:#fff; border-radius:999px; animation:tool-spin .8s linear infinite; }
.tool-btn.loading .tool-spinner { display:inline-block; }
@keyframes tool-spin { to { transform:rotate(360deg); } }
.tool-grid { display:grid; grid-template-columns:minmax(0,1.5fr) minmax(320px,.8fr); gap:22px; }
.support-groups-grid { grid-template-columns:1fr; }
.support-groups-grid > aside { display:none; }
.support-groups-layout { display:grid; grid-template-columns:minmax(300px,.7fr) minmax(0,1.3fr); gap:18px; align-items:start; }
.support-import-panel { margin-top:16px; border-top:1px solid rgba(var(--lt-ink, 255,255,255),calc(.08 * var(--lt-line, 1))); padding-top:16px; }
.support-contact-list { display:grid; gap:12px; }
.support-contact-card { border:1px solid rgba(var(--lt-ink, 255,255,255),calc(.07 * var(--lt-line, 1))); border-radius:8px; background:var(--lt-bg-0d0d0d, #0d0d0d); padding:14px; min-width:0; overflow:hidden; }
.support-contact-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:10px; align-items:end; min-width:0; }
.support-contact-grid label { min-width:0; }
.support-contact-grid input,.support-contact-grid select { min-width:0; background-color:var(--lt-bg-0b0b0b, #0b0b0b); color:var(--lt-fg-ffffff, #fff); border-color:rgba(var(--lt-ink, 255,255,255),calc(.1 * var(--lt-line, 1))); border-radius:8px; appearance:auto; }
.support-contact-grid .tool-btn { width:100%; justify-content:center; min-height:46px; }
.support-contact-remove { margin-top:10px; }
.tool-panel { border:1px solid rgba(var(--lt-ink, 255,255,255),calc(.08 * var(--lt-line, 1))); border-radius:8px; background:var(--lt-bg-121212, #121212); padding:22px; }
.tool-panel h2 { margin:0 0 18px; font-size:24px; }
.tool-stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin-bottom:20px; }
.tool-stat { border:1px solid rgba(var(--lt-ink, 255,255,255),calc(.07 * var(--lt-line, 1))); border-radius:8px; background:var(--lt-bg-0d0d0d, #0d0d0d); padding:16px; }
.tool-label { display:block; margin-bottom:7px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .48 * var(--lt-text-k, 1))); font-size:11px; font-weight:800; letter-spacing:.11em; text-transform:uppercase; }
.tool-value { color:var(--lt-fg-ffffff, #fff); font-size:28px; font-weight:800; }
.tool-note { color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .62 * var(--lt-text-k, 1))); line-height:1.6; }
.tool-alert { border:1px solid rgba(245,158,11,.3); border-radius:8px; background:rgba(245,158,11,.12); color:var(--lt-fg-fde68a, #fde68a); padding:16px; line-height:1.55; }
.tool-success { border:1px solid rgba(34,197,94,.3); border-radius:8px; background:rgba(34,197,94,.12); color:var(--lt-fg-bbf7d0, #bbf7d0); padding:16px; line-height:1.55; margin-bottom:18px; }
.poll-result { margin-top:14px; border-top:1px solid rgba(var(--lt-ink, 255,255,255),calc(.07 * var(--lt-line, 1))); padding-top:14px; }
.poll-bar { height:8px; border-radius:999px; overflow:hidden; background:var(--lt-bg-242424, #242424); margin-top:7px; }
.poll-bar span { display:block; height:100%; background:#00A86B; }
.poll-preview { display:none; margin-top:18px; border:1px solid rgba(0,168,107,.25); border-radius:8px; background:var(--lt-bg-0b0f0d, #0b0f0d); padding:18px; }
.poll-preview.is-visible { display:block; }
.poll-preview h3 { margin:0 0 10px; font-size:20px; }
.poll-preview p { margin:0 0 14px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .84 * var(--lt-text-k, 1))); font-weight:800; line-height:1.45; }
.poll-preview ol { margin:0; padding-left:20px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .72 * var(--lt-text-k, 1))); line-height:1.75; }
.poll-list { display:grid; gap:12px; margin-top:22px; }
.poll-card { border:1px solid rgba(var(--lt-ink, 255,255,255),calc(.07 * var(--lt-line, 1))); border-radius:8px; background:var(--lt-bg-0d0d0d, #0d0d0d); padding:15px; }
.poll-card[id] { scroll-margin-top:24px; }
.poll-card-top { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:10px; }
.poll-card h3 { margin:0; font-size:18px; color:var(--lt-fg-ffffff, #fff); line-height:1.3; }
.poll-status { border-radius:999px; padding:4px 8px; color:var(--lt-fg-bbf7d0, #bbf7d0); background:rgba(34,197,94,.12); font-size:10px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; }
.poll-status.draft { color:var(--lt-fg-fde68a, #fde68a); background:rgba(245,158,11,.12); }
.poll-options { margin:0; padding-left:20px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .68 * var(--lt-text-k, 1))); line-height:1.7; }
.tool-form { display:grid; gap:14px; }
.tool-form label { display:grid; gap:7px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .58 * var(--lt-text-k, 1))); font-size:12px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; }
.tool-form input,.tool-form textarea,.tool-form select { width:100%; border:1px solid rgba(var(--lt-ink, 255,255,255),calc(.1 * var(--lt-line, 1))); border-radius:8px; background:var(--lt-bg-0b0b0b, #0b0b0b); color:var(--lt-fg-ffffff, #fff); padding:12px 13px; font:inherit; }
.tool-actions { display:flex; flex-wrap:wrap; gap:10px; margin-top:4px; }
.call-log-form { display:grid; gap:8px; min-width:260px; }
.call-log-form .call-log-row { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
.call-log-form input,.call-log-form select { width:100%; border:1px solid rgba(var(--lt-ink, 255,255,255),calc(.1 * var(--lt-line, 1))); border-radius:8px; background:var(--lt-bg-0b0b0b, #0b0b0b); color:var(--lt-fg-ffffff, #fff); padding:8px 9px; font:inherit; }
.call-log-status { min-height:18px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .62 * var(--lt-text-k, 1))); font-size:12px; line-height:1.4; }
.call-log-status.success { color:var(--lt-fg-86efac, #86efac); }
.call-log-status.error { color:var(--lt-fg-fca5a5, #fca5a5); }
.call-row-logged td { background:rgba(34,197,94,.04); }
.tool-pagination { margin-top:14px; }
.tool-table { width:100%; border-collapse:collapse; }
.tool-table th,.tool-table td { padding:12px 10px; border-top:1px solid rgba(var(--lt-ink, 255,255,255),calc(.06 * var(--lt-line, 1))); text-align:left; font-size:13px; }
.tool-table th { color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .48 * var(--lt-text-k, 1))); font-size:11px; text-transform:uppercase; letter-spacing:.09em; }
.tool-table td { color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .74 * var(--lt-text-k, 1))); }
.tool-empty { color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .5 * var(--lt-text-k, 1))); line-height:1.6; }
.tool-balance-strip { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin:0 0 20px; }
.tool-balance-card { border:1px solid rgba(var(--lt-ink, 255,255,255),calc(.08 * var(--lt-line, 1))); border-radius:8px; background:var(--lt-bg-0d0d0d, #0d0d0d); padding:15px; }
.tool-balance-card span { display:block; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .48 * var(--lt-text-k, 1))); font-size:11px; font-weight:800; letter-spacing:.1em; text-transform:uppercase; }
.tool-balance-card strong { display:block; margin-top:6px; color:var(--lt-fg-ffffff, #fff); font-size:24px; line-height:1; }
.tool-balance-card a { color:var(--lt-fg-4ade80, #4ade80); text-decoration:none; }
.tool-balance-card small { display:block; margin-top:8px; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .55 * var(--lt-text-k, 1))); line-height:1.35; }
.token-summary { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; margin-bottom:18px; }
.token-summary div { border:1px solid rgba(var(--lt-ink, 255,255,255),calc(.07 * var(--lt-line, 1))); border-radius:8px; background:var(--lt-bg-0d0d0d, #0d0d0d); padding:12px; }
.token-summary span { display:block; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .5 * var(--lt-text-k, 1))); font-size:11px; text-transform:uppercase; font-weight:800; }
.token-summary strong { display:block; margin-top:4px; color:var(--lt-fg-ffffff, #fff); font-size:18px; }
.sms-cost-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; margin:14px 0; }
.sms-cost-grid div { border:1px solid rgba(0,168,107,.18); border-radius:8px; background:var(--lt-bg-0b0f0d, #0b0f0d); padding:12px; }
.sms-cost-grid span { display:block; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .5 * var(--lt-text-k, 1))); font-size:10px; text-transform:uppercase; font-weight:800; }
.sms-cost-grid strong { display:block; margin-top:4px; color:var(--lt-fg-ffffff, #fff); font-size:17px; }
@media (max-width:1100px) { .tool-wrap { grid-template-columns:1fr; } .asp-sidebar { position:static; max-height:none; } .asp-sidebar-nav { display:flex; overflow-x:auto; padding-bottom:4px; } .asp-sidebar-link { flex:0 0 auto; } .asp-sidebar-footer { margin-top:12px; } }
@media (max-width:980px) { .tool-grid,.tool-stats,.tool-balance-strip,.sms-cost-grid,.support-groups-layout,.support-contact-grid { grid-template-columns:1fr; } .tool-top { flex-direction:column; } }
@media (max-width:760px) { .tool-wrap { padding:22px 16px 64px; } .tool-actions { display:grid; grid-template-columns:1fr; } .tool-actions .tool-btn,.support-contact-remove .tool-btn,.support-import-panel .tool-btn { width:100%; justify-content:center; min-height:46px; } .tool-btn { max-width:100%; white-space:normal; text-align:center; } }
</style>

<div class="flag-stripe"></div>
@include('components.frontend-nav')

<main class="tool-page">
    <div class="tool-wrap">
        @include('components.aspirant-sidebar')

        <div class="tool-content">
        <div class="tool-top">
            <div>
                <div class="tool-kicker">Aspirant Tool</div>
                <h1 class="tool-title">{{ $module['title'] }}</h1>
                <p class="tool-sub">{{ $module['summary'] }}</p>
            </div>
            <a href="/aspirant/dashboard" class="tool-btn"><i class="fas fa-arrow-left"></i> Dashboard</a>
        </div>

        @if(session('success'))
            <div class="tool-success">{{ session('success') }}</div>
        @endif

        @if(session('warning'))
            <div class="tool-alert" style="margin-bottom:18px;">{{ session('warning') }}</div>
        @endif

        <div class="tool-grid {{ $module['key'] === 'support-groups' ? 'support-groups-grid' : '' }}">
            <section class="tool-panel">
                <h2>Workspace</h2>

                <div class="tool-balance-strip" data-tool-balance-strip>
                    <div class="tool-balance-card">
                        <span>Remaining Tokens</span>
                        <strong>{{ number_format($tokenWallet?->balance ?? 0) }}</strong>
                        <small><a href="{{ route('aspirant.tokens.index') }}">Buy tokens</a> before running paid actions.</small>
                    </div>
                    <div class="tool-balance-card">
                        <span>This Tool Rate</span>
                        @php
                            $currentRate = $module['key'] === 'bulk-sms' ? $tokenRates->get('bulk-sms') : null;
                        @endphp
                        <strong>{{ $currentRate ? number_format($currentRate->token_amount) : '-' }}</strong>
                        <small>{{ $currentRate ? str_replace('_', ' ', $currentRate->calculation_type) : 'Configured by admin' }}</small>
                    </div>
                    @if($module['key'] === 'bulk-sms')
                        <div class="tool-balance-card">
                            <span>SMS Balance</span>
                            <strong>{{ $smsProviderBalance['formatted'] ?? 'Unavailable' }}</strong>
                            <small>
                                Pulled from the Bulk SMS provider account.
                                @if(! empty($smsProviderBalance['error']))
                                    {{ $smsProviderBalance['error'] }}
                                @elseif($smsBalanceRequest)
                                    Latest support request: {{ str_replace('_', ' ', ucfirst($smsBalanceRequest->status)) }}.
                                @endif
                            </small>
                        </div>
                    @else
                        <div class="tool-balance-card">
                            <span>Token Ledger</span>
                            <strong><a href="{{ route('aspirant.tokens.index') }}">View</a></strong>
                            <small>See purchases, debits, and remaining balance.</small>
                        </div>
                    @endif
                </div>

                @if($isBlocked)
                    <div class="tool-alert">{{ $scope['message'] }}</div>
                @else
                    @if($module['voter_facing'])
                        <div class="tool-stats">
                            <div class="tool-stat">
                                <span class="tool-label">Voting Bloc</span>
                                <div class="tool-value" style="font-size:20px;">{{ $scope['label'] }}</div>
                            </div>
                            <div class="tool-stat">
                                <span class="tool-label">Scoped Voters</span>
                                <div class="tool-value">{{ number_format($voterCount ?? 0) }}</div>
                            </div>
                            <div class="tool-stat">
                                <span class="tool-label">Access Rule</span>
                                <div class="tool-value" style="font-size:20px;">{{ ucfirst($scope['type']) }}</div>
                            </div>
                        </div>
                    @endif

                    @if($module['key'] === 'campaign-website')
                        @if($websiteRequest)
                            <div class="tool-success">
                                Latest request status: <strong>{{ str_replace('_', ' ', ucfirst($websiteRequest->status)) }}</strong>
                                @if($websiteRequest->admin_notes)
                                    <br>{{ $websiteRequest->admin_notes }}
                                @endif
                            </div>
                        @endif

                        <form class="tool-form" method="POST" action="{{ route('aspirant.tools.campaign-website.request') }}" data-loading-form>
                            @csrf
                            <label>Candidate / Campaign Name
                                <input type="text" name="candidate_name" value="{{ old('candidate_name', $websiteRequest->candidate_name ?? $candidate->name) }}" required maxlength="255">
                            </label>
                            @error('candidate_name')<div class="tool-alert">{{ $message }}</div>@enderror

                            <label>Phone
                                <input type="text" name="phone" value="{{ old('phone', $websiteRequest->phone ?? $candidate->phone) }}" maxlength="50">
                            </label>
                            @error('phone')<div class="tool-alert">{{ $message }}</div>@enderror

                            <label>Email
                                <input type="email" name="email" value="{{ old('email', $websiteRequest->email ?? $candidate->email) }}" maxlength="255">
                            </label>
                            @error('email')<div class="tool-alert">{{ $message }}</div>@enderror

                            <label>Preferred Domain / Website Name
                                <input type="text" name="preferred_domain" value="{{ old('preferred_domain', $websiteRequest->preferred_domain ?? '') }}" placeholder="example.co.ke or candidate name" maxlength="255">
                            </label>
                            @error('preferred_domain')<div class="tool-alert">{{ $message }}</div>@enderror

                            <label>Website Package
                                <select name="website_type" required>
                                    @php
                                        $selectedType = old('website_type', $websiteRequest->website_type ?? 'standard');
                                    @endphp
                                    <option value="standard" {{ $selectedType === 'standard' ? 'selected' : '' }}>Standard campaign website</option>
                                    <option value="premium" {{ $selectedType === 'premium' ? 'selected' : '' }}>Premium campaign website</option>
                                    <option value="custom" {{ $selectedType === 'custom' ? 'selected' : '' }}>Custom website</option>
                                </select>
                            </label>
                            @error('website_type')<div class="tool-alert">{{ $message }}</div>@enderror

                            <label>Reference Link
                                <input type="url" name="reference_url" value="{{ old('reference_url', $websiteRequest->reference_url ?? '') }}" placeholder="https://..." maxlength="500">
                            </label>
                            @error('reference_url')<div class="tool-alert">{{ $message }}</div>@enderror

                            <label>Notes For Admin
                                <textarea name="notes" rows="6" maxlength="2000" placeholder="Share colors, sections, donation links, photos needed, timeline, or any special request.">{{ old('notes', $websiteRequest->notes ?? '') }}</textarea>
                            </label>
                            @error('notes')<div class="tool-alert">{{ $message }}</div>@enderror

                            <div class="tool-actions">
                                <button type="submit" class="tool-btn primary" data-loading-button data-loading-text="Submitting..."><span class="tool-spinner" aria-hidden="true"></span><i class="fas fa-paper-plane" data-loading-icon></i> <span data-loading-label>Submit Request</span></button>
                                <a href="{{ route('aspirant.campaign-website.samples') }}" class="tool-btn"><i class="fas fa-images"></i> View Samples</a>
                            </div>
                        </form>
                    @elseif($module['key'] === 'support-groups')
                        <div class="support-groups-layout">
                            <div>
                                @if($supportGroupTypes->isEmpty())
                                    <div class="tool-alert">Ask an admin to add active support group types before adding campaign support contacts.</div>
                                @else
                                    <form class="tool-form" method="POST" action="{{ route('aspirant.tools.support-groups.contacts.store') }}" data-loading-form>
                                        @csrf
                                        <label>Group
                                            <select name="support_group_type_id" required>
                                                <option value="">Select group</option>
                                                @foreach($supportGroupTypes as $type)
                                                    <option value="{{ $type->id }}" {{ old('support_group_type_id') == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        @error('support_group_type_id')<div class="tool-alert">{{ $message }}</div>@enderror

                                        <label>Name
                                            <input type="text" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Contact name">
                                        </label>
                                        @error('name')<div class="tool-alert">{{ $message }}</div>@enderror

                                        <label>Email
                                            <input type="email" name="email" value="{{ old('email') }}" maxlength="255" placeholder="name@example.com">
                                        </label>
                                        @error('email')<div class="tool-alert">{{ $message }}</div>@enderror

                                        <label>Phone
                                            <input type="text" name="phone" value="{{ old('phone') }}" maxlength="50" placeholder="+254...">
                                        </label>
                                        @error('phone')<div class="tool-alert">{{ $message }}</div>@enderror

                                        <div class="tool-actions">
                                            <button type="submit" class="tool-btn primary" data-loading-button data-loading-text="Adding..."><span class="tool-spinner" aria-hidden="true"></span><i class="fas fa-plus" data-loading-icon></i> <span data-loading-label>Add Contact</span></button>
                                        </div>
                                    </form>

                                    <form class="tool-form support-import-panel" method="POST" action="{{ route('aspirant.tools.support-groups.contacts.import') }}" enctype="multipart/form-data" data-loading-form>
                                        @csrf
                                        <h2 style="font-size:22px;margin:0;">Import Contacts</h2>
                                        <p class="tool-note" style="margin:0;">Upload XLSX or CSV with headers: group, name, email, phone. If group is blank, the default group below is used.</p>
                                        <label>Default Group
                                            <select name="support_group_type_id">
                                                <option value="">Use group column</option>
                                                @foreach($supportGroupTypes as $type)
                                                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        <label>Excel or CSV File
                                            <input type="file" name="contacts_file" accept=".xlsx,.xls,.csv,.txt" required>
                                        </label>
                                        @error('contacts_file')<div class="tool-alert">{{ $message }}</div>@enderror
                                        <div class="tool-actions">
                                            <button type="submit" class="tool-btn" data-loading-button data-loading-text="Importing..."><span class="tool-spinner" aria-hidden="true"></span><i class="fas fa-file-import" data-loading-icon></i> <span data-loading-label>Import File</span></button>
                                        </div>
                                    </form>
                                @endif
                            </div>

                            <div class="poll-card" style="margin:0;">
                                <div class="poll-card-top">
                                    <h3>Support Contacts</h3>
                                    <span class="poll-status">{{ number_format($supportContacts->count()) }} contacts</span>
                                </div>

                                @if($supportContacts->isEmpty())
                                    <p class="tool-empty">No support contacts have been added yet.</p>
                                @else
                                    <div class="support-contact-list">
                                        @foreach($supportContacts as $contact)
                                            <div class="support-contact-card">
                                                <form method="POST" action="{{ route('aspirant.tools.support-groups.contacts.update', $contact) }}" data-loading-form>
                                                    @csrf
                                                    @method('PATCH')
                                                    <div class="support-contact-grid">
                                                        <label>Group
                                                            <select name="support_group_type_id" required>
                                                                @foreach($supportGroupTypes as $type)
                                                                    <option value="{{ $type->id }}" {{ (int) $contact->support_group_type_id === (int) $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </label>
                                                        <label>Name
                                                            <input type="text" name="name" value="{{ $contact->name }}" required maxlength="255">
                                                        </label>
                                                        <label>Email
                                                            <input type="email" name="email" value="{{ $contact->email }}" maxlength="255">
                                                        </label>
                                                        <label>Phone
                                                            <input type="text" name="phone" value="{{ $contact->phone }}" maxlength="50">
                                                        </label>
                                                        <button type="submit" class="tool-btn primary" data-loading-button data-loading-text="Saving..."><span class="tool-spinner" aria-hidden="true"></span><i class="fas fa-save" data-loading-icon></i> <span data-loading-label>Save</span></button>
                                                    </div>
                                                </form>
                                                <form method="POST" action="{{ route('aspirant.tools.support-groups.contacts.destroy', $contact) }}" class="support-contact-remove" onsubmit="return confirm('Remove this support contact?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="tool-btn" style="border-color:rgba(239,68,68,.35);color:var(--lt-fg-fca5a5, #fca5a5);" data-loading-label="Removing..."><i class="fas fa-trash"></i> Remove {{ $contact->name }}</button>
                                                </form>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @elseif($module['key'] === 'opinion-polls')
                        <form class="tool-form" method="POST" action="{{ route('aspirant.tools.polls.store') }}" data-loading-form data-poll-form>
                            @csrf
                            <label>Poll Question
                                <input type="text" name="question" value="{{ old('question', 'What issue should our campaign prioritize first?') }}" required maxlength="255" data-poll-question>
                            </label>
                            @error('question')
                                <div class="tool-alert">{{ $message }}</div>
                            @enderror
                            <label>Audience
                                <input type="text" value="{{ $scope['label'] }}" readonly>
                            </label>
                            <label>Options
                                <textarea rows="5" name="options" required data-poll-options>{{ old('options', "Roads and transport\nWater access\nJobs and business support\nEducation services") }}</textarea>
                            </label>
                            @error('options')
                                <div class="tool-alert">{{ $message }}</div>
                            @enderror
                            <div class="tool-actions">
                                <button type="submit" name="status" value="draft" class="tool-btn primary" data-loading-button data-loading-text="Saving..."><span class="tool-spinner" aria-hidden="true"></span><i class="fas fa-save" data-loading-icon></i> <span data-loading-label>Save Draft</span></button>
                                <button type="submit" name="status" value="published" class="tool-btn" data-loading-label="Publishing..."><i class="fas fa-paper-plane"></i> Publish Poll</button>
                                <button type="button" class="tool-btn" data-preview-poll><i class="fas fa-chart-simple"></i> Preview Poll</button>
                            </div>
                            <div class="poll-preview" data-poll-preview aria-live="polite">
                                <h3>Poll Preview</h3>
                                <p data-preview-question></p>
                                <ol data-preview-options></ol>
                            </div>
                        </form>

                        @if($polls->isNotEmpty())
                            <div class="poll-list">
                                @foreach($polls as $poll)
                                    @php
                                        $totalResponses = $poll->responses->count();
                                    @endphp
                                    <article class="poll-card">
                                        <div class="poll-card-top">
                                            <h3>{{ $poll->question }}</h3>
                                            <span class="poll-status {{ $poll->status === 'draft' ? 'draft' : '' }}">{{ $poll->status }}</span>
                                        </div>
                                        <ol class="poll-options">
                                            @foreach($poll->options ?? [] as $index => $option)
                                                @php
                                                    $count = $poll->responses->where('option_index', $index)->count();
                                                    $percent = $totalResponses > 0 ? round(($count / $totalResponses) * 100) : 0;
                                                @endphp
                                                <li>
                                                    {{ $option }} - {{ number_format($count) }} votes
                                                    <div class="poll-bar"><span style="width:{{ $percent }}%;"></span></div>
                                                </li>
                                            @endforeach
                                        </ol>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    @elseif($module['key'] === 'bulk-sms')
                        <div class="tool-alert" style="border-color:rgba(245,158,11,.42);background:rgba(245,158,11,.1);color:var(--lt-fg-fde68a, #fde68a);">
                            <strong><i class="fas fa-shield-halved"></i> Kenya data protection responsibility</strong>
                            <p style="margin-top:6px;">Contact data must be collected, stored, and used lawfully under Kenya's Data Protection Act, 2019. You are responsible for having a valid lawful basis, respecting data-subject rights, keeping the data secure, and using it only for the stated purpose. You - not My Leader Kenya - may be held liable for unlawful uploads, disclosure, or messaging.</p>
                        </div>

                        <form class="tool-form" method="POST" action="{{ route('aspirant.tools.bulk-sms.send') }}" data-loading-form data-sms-send-form>
                            @csrf
                            <label>Recipient source
                                <select name="recipient_source" required data-sms-recipient-source>
                                    <option value="registered_voters" data-count="{{ $voterCount ?? 0 }}" @selected(old('recipient_source', 'registered_voters') === 'registered_voters')>{{ number_format($voterCount ?? 0) }} registered voters in {{ $scope['label'] }}</option>
                                    <option value="uploaded_contacts" data-count="{{ $uploadedContactCount ?? 0 }}" @selected(old('recipient_source') === 'uploaded_contacts')>{{ number_format($uploadedContactCount ?? 0) }} uploaded contacts</option>
                                </select>
                            </label>
                            <label data-sms-classification-wrap @if(old('recipient_source', 'registered_voters') !== 'uploaded_contacts') hidden @endif>Contact classification
                                <select name="support_group_type_id" data-sms-classification>
                                    <option value="">Choose a classification</option>
                                    @foreach($supportGroupTypes as $type)
                                        <option value="{{ $type->id }}" data-count="{{ (int) ($uploadedContactCounts[$type->id] ?? 0) }}" @selected((int) old('support_group_type_id') === (int) $type->id)>{{ $type->name }} ({{ number_format((int) ($uploadedContactCounts[$type->id] ?? 0)) }})</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>Message
                                <textarea name="message" rows="6" maxlength="918" required placeholder="Write a focused SMS update for your selected contacts." data-sms-message>{{ old('message') }}</textarea>
                            </label>
                            <div class="sms-cost-grid" data-sms-cost data-recipient-count="{{ $voterCount ?? 0 }}" data-token-rate="{{ $tokenRates->get('bulk-sms')?->token_amount ?? 0 }}" data-token-balance="{{ $tokenWallet?->balance ?? 0 }}">
                                <div><span>Recipients</span><strong data-sms-recipients>{{ number_format($voterCount ?? 0) }}</strong></div>
                                <div><span>Characters</span><strong data-sms-characters>0</strong></div>
                                <div><span>Encoding</span><strong data-sms-encoding>GSM-7</strong></div>
                                <div><span>Segments</span><strong data-sms-segments>0</strong></div>
                                <div><span>SMS Units</span><strong data-sms-units>0</strong></div>
                                <div><span>Required Tokens</span><strong data-sms-tokens>0</strong></div>
                                <div><span>After Send</span><strong data-sms-projected>{{ number_format($tokenWallet?->balance ?? 0) }}</strong></div>
                            </div>
                            @error('message')<div class="tool-alert">{{ $message }}</div>@enderror
                            @error('recipient_source')<div class="tool-alert">{{ $message }}</div>@enderror
                            @error('support_group_type_id')<div class="tool-alert">{{ $message }}</div>@enderror
                            @error('privacy_acknowledged')<div class="tool-alert">{{ $message }}</div>@enderror
                            <label style="display:flex;grid-template-columns:auto 1fr;align-items:flex-start;gap:10px;text-transform:none;letter-spacing:0;">
                                <input type="checkbox" name="privacy_acknowledged" value="1" required style="width:auto;margin-top:3px;" @checked(old('privacy_acknowledged'))>
                                <span>I confirm that I have a lawful basis to contact these recipients and accept responsibility for complying with Kenya's Data Protection Act, 2019.</span>
                            </label>
                            <div class="tool-actions">
                                <button type="submit" class="tool-btn primary" data-loading-button data-loading-text="Queueing..."><span class="tool-spinner" aria-hidden="true"></span><i class="fas fa-paper-plane" data-loading-icon></i> <span data-loading-label>Queue SMS</span></button><a href="{{ route('aspirant.tokens.index') }}" class="tool-btn"><i class="fas fa-coins"></i> Buy Tokens</a>
                            </div>
                        </form>

                        <div class="poll-card" style="margin-top:18px;">
                            <div class="poll-card-top"><h3>Upload your own contacts</h3><span class="poll-status draft">Background import</span></div>
                            <p class="tool-note">Upload CSV, TXT, or XLSX with columns for name and phone. Email is optional. Every contact is assigned to the classification selected below; a file's optional <strong>group</strong> column may provide a different active classification per row.</p>
                            <form class="tool-form" method="POST" action="{{ route('aspirant.tools.bulk-sms.contacts.import') }}" enctype="multipart/form-data" data-loading-form>
                                @csrf
                                <label>Default classification
                                    <select name="support_group_type_id" required>
                                        <option value="">Choose a classification</option>
                                        @foreach($supportGroupTypes as $type)<option value="{{ $type->id }}" @selected((int) old('support_group_type_id') === (int) $type->id)>{{ $type->name }}</option>@endforeach
                                    </select>
                                </label>
                                <label>Contact file
                                    <input type="file" name="contacts_file" accept=".xlsx,.csv,.txt" required>
                                </label>
                                @error('contacts_file')<div class="tool-alert">{{ $message }}</div>@enderror
                                <label style="display:flex;grid-template-columns:auto 1fr;align-items:flex-start;gap:10px;text-transform:none;letter-spacing:0;">
                                    <input type="checkbox" name="privacy_acknowledged" value="1" required style="width:auto;margin-top:3px;">
                                    <span>I confirm I am authorized to upload and process these contacts, and I accept liability for their lawful use.</span>
                                </label>
                                <button type="submit" class="tool-btn" data-loading-button data-loading-text="Queueing import..."><span class="tool-spinner" aria-hidden="true"></span><i class="fas fa-file-arrow-up" data-loading-icon></i> <span data-loading-label>Upload and Import</span></button>
                            </form>
                        </div>
                        <div class="poll-card" style="margin-top:18px;">
                            <div class="poll-card-top"><h3>SMS Provider Balance Support</h3><span class="poll-status draft">Admin follow-up</span></div>
                            <p class="tool-note">SMS provider balance is separate from tokens. Send this to admin when the SMS account needs top-up or support.</p>
                            <form class="tool-form" method="POST" action="{{ route('aspirant.sms-balance-requests.store') }}">
                                @csrf
                                <label>Requested Amount
                                    <input type="number" name="requested_amount" min="1" placeholder="Optional amount">
                                </label>
                                <label>Notes
                                    <textarea name="message" rows="3" maxlength="1000" placeholder="Explain the SMS balance/top-up issue for admin."></textarea>
                                </label>
                                <button type="submit" class="tool-btn" data-loading-label="Submitting..."><i class="fas fa-paper-plane"></i> Request Support</button>
                            </form>
                        </div>
                    @elseif($module['key'] === 'bulk-whatsapp')
                        <form class="tool-form">
                            <label>Group / Segment
                                <input type="text" value="{{ $scope['label'] }} WhatsApp audience" readonly>
                            </label>
                            <label>Campaign Update
                                <textarea rows="6" placeholder="Prepare a WhatsApp update for your scoped campaign audience."></textarea>
                            </label>
                            <div class="tool-actions">
                                <button type="button" class="tool-btn primary"><i class="fas fa-save"></i> Save Update</button>
                                <button type="button" class="tool-btn"><i class="fab fa-whatsapp"></i> Prepare Contacts</button>
                            </div>
                        </form>
                    @elseif($module['key'] === 'call-center')
                        @php
                            $savedPriority = old('callback_priority', $callScript->callback_priority ?? 'undecided');
                            $defaultScript = "Hello, this is the campaign team for {$candidate->name}. We are listening to voters in {$scope['label']} and would like to hear what matters most to you.";
                        @endphp
                        <form class="tool-form" method="POST" action="{{ route('aspirant.tools.call-center.script') }}" data-loading-form>
                            @csrf
                            <label>Call Script
                                <textarea name="script" rows="6" required maxlength="5000">{{ old('script', $callScript->script ?? $defaultScript) }}</textarea>
                            </label>
                            @error('script')
                                <div class="tool-alert">{{ $message }}</div>
                            @enderror
                            <label>Callback Priority
                                <select name="callback_priority" required>
                                    <option value="undecided" {{ $savedPriority === 'undecided' ? 'selected' : '' }}>Undecided voters</option>
                                    <option value="supporters" {{ $savedPriority === 'supporters' ? 'selected' : '' }}>Registered supporters</option>
                                    <option value="volunteers" {{ $savedPriority === 'volunteers' ? 'selected' : '' }}>Volunteer leads</option>
                                </select>
                            </label>
                            @error('callback_priority')
                                <div class="tool-alert">{{ $message }}</div>
                            @enderror
                            <div class="tool-actions">
                                <button type="submit" class="tool-btn primary" data-loading-button data-loading-text="Saving..."><span class="tool-spinner" aria-hidden="true"></span><i class="fas fa-save" data-loading-icon></i> <span data-loading-label>Save Script</span></button>
                                <a href="{{ route('aspirant.tools.show', ['key' => 'call-center', 'call_list' => 1]) }}" class="tool-btn"><i class="fas fa-phone"></i> Start Call List</a>
                            </div>
                        </form>

                        @if($callListActive)
                            <div class="poll-list">
                                <div class="poll-card" id="call-list">
                                    <div class="poll-card-top">
                                        <h3>Call List</h3>
                                        <span class="poll-status">{{ number_format(method_exists($callListContacts, 'total') ? $callListContacts->total() : $callListContacts->count()) }} ready</span>
                                    </div>
                                    @if($callScript)
                                        <p class="tool-note" style="margin-top:0;">Use the saved script above while calling voters in {{ $scope['label'] }}.</p>
                                    @else
                                        <div class="tool-alert" style="margin-bottom:12px;">Save the script first so the call team has the latest talking points.</div>
                                    @endif

                                    @if($callListContacts->isEmpty())
                                        <p class="tool-empty">No callable contacts with phone numbers were found in {{ $scope['label'] }}.</p>
                                    @else
                                        <div style="overflow-x:auto;">
                                            <table class="tool-table">
                                                <thead>
                                                    <tr>
                                                        <th>Name</th>
                                                        <th>Phone</th>
                                                        <th>Ward</th>
                                                        <th>Log Call</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($callListContacts as $contact)
                                                        <tr data-call-row>
                                                            <td>{{ $contact->name ?: $contact->username }}</td>
                                                            <td>{{ $contact->phone }}</td>
                                                            <td>{{ $contact->ward ?: '-' }}</td>
                                                            <td>
                                                                <form class="call-log-form" method="POST" action="{{ route('aspirant.tools.call-center.calls') }}" data-call-log-form>
                                                                    @csrf
                                                                    <input type="hidden" name="voter_user_id" value="{{ $contact->id }}">
                                                                    <div class="call-log-row">
                                                                        <a class="tool-btn" style="padding:8px 10px; justify-content:center;" href="tel:{{ preg_replace('/\s+/', '', $contact->phone) }}" data-call-button><span class="tool-spinner" aria-hidden="true"></span><i class="fas fa-phone" data-call-icon></i> <span data-call-label>Call</span></a>
                                                                        <select name="outcome" required>
                                                                            <option value="reached">Reached</option>
                                                                            <option value="no_answer">No answer</option>
                                                                            <option value="busy">Busy</option>
                                                                            <option value="callback">Callback</option>
                                                                            <option value="supporter">Supporter</option>
                                                                            <option value="volunteer">Volunteer</option>
                                                                            <option value="not_interested">Not interested</option>
                                                                            <option value="wrong_number">Wrong number</option>
                                                                        </select>
                                                                    </div>
                                                                    <div class="call-log-row">
                                                                        <input type="datetime-local" name="callback_at" aria-label="Callback time">
                                                                        <input type="text" name="notes" maxlength="1000" placeholder="Notes">
                                                                    </div>
                                                                    <button type="submit" class="tool-btn primary" style="padding:8px 10px; justify-content:center;" data-call-log-button><span class="tool-spinner" aria-hidden="true"></span><i class="fas fa-check" data-call-log-icon></i> <span data-call-log-label>Log Call</span></button>
                                                                    <div class="call-log-status" data-call-log-status aria-live="polite"></div>
                                                                </form>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                        @if(method_exists($callListContacts, 'links'))
                                            <div class="tool-pagination">{{ $callListContacts->links() }}</div>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        @endif
                        @if($callLogs->isNotEmpty())
                            <div class="poll-list">
                                <div class="poll-card">
                                    <div class="poll-card-top">
                                        <h3>Recent Call Logs</h3>
                                        <span class="poll-status">{{ number_format($callLogs->count()) }} latest</span>
                                    </div>
                                    <div style="overflow-x:auto;">
                                        <table class="tool-table">
                                            <thead>
                                                <tr>
                                                    <th>Voter</th>
                                                    <th>Outcome</th>
                                                    <th>Callback</th>
                                                    <th>Notes</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($callLogs as $log)
                                                    <tr>
                                                        <td>{{ $log->voter_name ?: ($log->voter->name ?? $log->voter->username ?? '-') }}</td>
                                                        <td>{{ str_replace('_', ' ', ucfirst($log->outcome)) }}</td>
                                                        <td>{{ $log->callback_at ? $log->callback_at->format('M j, H:i') : '-' }}</td>
                                                        <td>{{ $log->notes ?: '-' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @else
                        <p class="tool-note">Use this workspace to inspect and organize registered voters inside {{ $scope['label'] }}. The list below is already restricted to your voting bloc.</p>
                    @endif
                @endif
            </section>

            <aside class="tool-panel">
                <h2>{{ $module['voter_facing'] ? 'Scoped Contacts' : 'Profile Context' }}</h2>

                @if(! $module['voter_facing'])
                    <p class="tool-note"><strong>{{ $candidate->name }}</strong><br>{{ $candidate->position->name ?? 'Aspirant' }}<br>{{ collect([$candidate->county, $candidate->constituency, $candidate->ward])->filter()->join(' / ') ?: 'Jurisdiction not set' }}</p>
                @elseif($isBlocked)
                    <p class="tool-empty">Voter contacts are hidden until the aspirant jurisdiction is complete.</p>
                @elseif($recentVoters->isEmpty())
                    <p class="tool-empty">No registered voters found in {{ $scope['label'] }} yet.</p>
                @else
                    <div style="overflow-x:auto;">
                        <table class="tool-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Ward</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentVoters as $voter)
                                    <tr>
                                        <td>{{ $voter->name ?: $voter->username }}</td>
                                        <td>{{ $voter->phone ?: '-' }}</td>
                                        <td>{{ $voter->ward ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </aside>
        </div>
    </div>
    </div>
</main>

<script>
document.querySelectorAll('form').forEach((form) => {
    if (form.matches('[data-call-log-form], [data-no-loader="true"]')) return;

    form.addEventListener('submit', (event) => {
        const button = event.submitter instanceof HTMLButtonElement
            ? event.submitter
            : form.querySelector('button[type="submit"]');
        if (!button) return;

        const label = button.querySelector('[data-loading-label]');
        const icon = button.querySelector('[data-loading-icon]');
        button.classList.add('loading');
        if (icon) icon.style.display = 'none';
        if (label) label.textContent = button.dataset.loadingText || button.dataset.loadingLabel || 'Submitting...';
    });
});
document.querySelectorAll('[data-poll-form]').forEach((form) => {
    const previewButton = form.querySelector('[data-preview-poll]');
    const preview = form.querySelector('[data-poll-preview]');
    const previewQuestion = form.querySelector('[data-preview-question]');
    const previewOptions = form.querySelector('[data-preview-options]');

    if (!previewButton || !preview || !previewQuestion || !previewOptions) return;

    previewButton.addEventListener('click', () => {
        const question = form.querySelector('[data-poll-question]').value.trim();
        const options = form.querySelector('[data-poll-options]').value
            .split(/\r\n|\r|\n/)
            .map((option) => option.trim())
            .filter(Boolean);

        previewQuestion.textContent = question || 'Add a poll question to preview it here.';
        previewOptions.innerHTML = '';

        if (options.length === 0) {
            const item = document.createElement('li');
            item.textContent = 'Add at least two options, one per line.';
            previewOptions.appendChild(item);
        } else {
            options.forEach((option) => {
                const item = document.createElement('li');
                item.textContent = option;
                previewOptions.appendChild(item);
            });
        }

        preview.classList.add('is-visible');
    });
});

document.querySelectorAll('[data-call-log-form]').forEach((form) => {
    const button = form.querySelector('[data-call-log-button]');
    const label = form.querySelector('[data-call-log-label]');
    const icon = form.querySelector('[data-call-log-icon]');
    const status = form.querySelector('[data-call-log-status]');
    const token = form.querySelector('input[name="_token"]')?.value || '';
    const row = form.closest('[data-call-row]');
    const callButton = form.querySelector('[data-call-button]');
    const callLabel = form.querySelector('[data-call-label]');
    const callIcon = form.querySelector('[data-call-icon]');

    const setStatus = (message, type = '') => {
        if (!status) return;
        status.textContent = message;
        status.classList.remove('success', 'error');
        if (type) status.classList.add(type);
    };

    const setLoading = (loading) => {
        if (!button) return;
        button.disabled = loading;
        button.classList.toggle('loading', loading);
        if (icon) icon.style.display = loading ? 'none' : '';
        if (label) label.textContent = loading ? 'Logging...' : 'Log Call';
    };
    const acknowledgeCallOpened = () => {
        if (!callButton) return;
        callButton.classList.add('loading');
        if (callIcon) callIcon.style.display = 'none';
        if (callLabel) callLabel.textContent = 'Calling...';
        setStatus('Opening phone dialer...');

        window.setTimeout(() => {
            callButton.classList.remove('loading');
            if (callIcon) callIcon.style.display = '';
            if (callLabel) callLabel.textContent = 'Call opened';
            setStatus('Call opened. Log the outcome here when done.', 'success');
        }, 900);
    };

    callButton?.addEventListener('click', acknowledgeCallOpened);


    const submitWithRetry = async (attempt = 1) => {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': token,
            },
            body: new FormData(form),
        });

        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            if (response.status >= 500 && attempt < 3) {
                return submitWithRetry(attempt + 1);
            }

            const validationMessage = payload.errors
                ? Object.values(payload.errors).flat().join(' ')
                : null;
            throw new Error(validationMessage || payload.message || 'Call log could not be saved.');
        }

        return payload;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        setLoading(true);
        setStatus('Saving call log...');

        try {
            const payload = await submitWithRetry();
            setStatus(payload.message || 'Call log recorded.', 'success');
            row?.classList.add('call-row-logged');
            if (label) label.textContent = 'Logged';
            const notesInput = form.querySelector('input[name="notes"]');
            const callbackInput = form.querySelector('input[name="callback_at"]');
            if (notesInput) notesInput.value = '';
            if (callbackInput) callbackInput.value = '';
        } catch (error) {
            setStatus(`${error.message} You can retry.`, 'error');
        } finally {
            setLoading(false);
            if (row?.classList.contains('call-row-logged') && label) {
                label.textContent = 'Logged';
            }
        }
    });
});

function smsDetails(message) {
    const gsmExtended = new Set(['^', '{', '}', '\\', '[', ']', '~', '|', '\u20ac']);
    const gsmNonAscii = new Set([
        '\u00a3', '\u00a5', '\u00e8', '\u00e9', '\u00f9', '\u00ec', '\u00f2', '\u00c7',
        '\u00d8', '\u00f8', '\u00c5', '\u00e5', '\u0394', '\u03a6', '\u0393', '\u039b',
        '\u03a9', '\u03a0', '\u03a8', '\u03a3', '\u0398', '\u039e', '\u00c6', '\u00e6',
        '\u00df', '\u00c9', '\u00a4', '\u00a1', '\u00c4', '\u00d6', '\u00d1', '\u00dc',
        '\u00a7', '\u00bf', '\u00e4', '\u00f6', '\u00f1', '\u00fc', '\u00e0'
    ]);
    let gsm = true;
    let length = 0;
    Array.from(message).forEach((character) => {
        if (gsmExtended.has(character)) length += 2;
        else if (/^[\x20-\x7e\r\n]$/.test(character) || gsmNonAscii.has(character)) length += 1;
        else { gsm = false; length += 1; }
    });
    const encoding = gsm ? 'GSM-7' : 'Unicode';
    const count = gsm ? length : Array.from(message).length;
    const segments = count === 0 ? 0 : (gsm ? (count <= 160 ? 1 : Math.ceil(count / 153)) : (count <= 70 ? 1 : Math.ceil(count / 67)));
    return { count, encoding, segments };
}
document.querySelectorAll('[data-sms-cost]').forEach((panel) => {
    const form = panel.closest('[data-sms-send-form]');
    const textarea = form?.querySelector('[data-sms-message]');
    const source = form?.querySelector('[data-sms-recipient-source]');
    const classification = form?.querySelector('[data-sms-classification]');
    const classificationWrap = form?.querySelector('[data-sms-classification-wrap]');
    if (!textarea || !source) return;
    const unitTokens = Number(panel.dataset.tokenRate || 1);
    const balance = Number(panel.dataset.tokenBalance || 0);
    const set = (selector, value) => { const node = panel.querySelector(selector); if (node) node.textContent = value; };
    const recipientCount = () => source.value === 'uploaded_contacts'
        ? Number(classification?.selectedOptions[0]?.dataset.count || 0)
        : Number(source.selectedOptions[0]?.dataset.count || 0);
    const render = () => {
        const uploaded = source.value === 'uploaded_contacts';
        if (classificationWrap) classificationWrap.hidden = !uploaded;
        if (classification) classification.required = uploaded;
        const recipients = recipientCount();
        const details = smsDetails(textarea.value || '');
        const units = recipients * details.segments;
        const tokens = units * unitTokens;
        set('[data-sms-recipients]', recipients.toLocaleString());
        set('[data-sms-characters]', details.count.toLocaleString());
        set('[data-sms-encoding]', details.encoding);
        set('[data-sms-segments]', details.segments.toLocaleString());
        set('[data-sms-units]', units.toLocaleString());
        set('[data-sms-tokens]', tokens.toLocaleString());
        set('[data-sms-projected]', Math.max(0, balance - tokens).toLocaleString());
    };
    textarea.addEventListener('input', render);
    source.addEventListener('change', render);
    classification?.addEventListener('change', render);
    render();
});
</script>

@endsection
