{{--
    The aspirant's campaign website on their profile. With a website: a browser-style
    card that opens it in the floating viewer or a new tab. Without one: the people who
    manage the aspirant can add the link here; visitors are offered the web design service.
--}}
@php
    $websiteBackdrop = $candidate->cover_photo ? Storage::url($candidate->cover_photo) : ($candidate->profile_picture ? Storage::url($candidate->profile_picture) : null);
    $websiteErrors = $errors->getBag('default');
@endphp
<style>
.pw-card { position:relative; display:block; width:100%; overflow:hidden; border:1px solid rgba(var(--lt-ink, 255,255,255),calc(.1 * var(--lt-line, 1))); border-radius:16px; background:#101012; padding:0; text-align:left; cursor:pointer; transition:transform .25s ease, border-color .25s ease, box-shadow .25s ease; }
.pw-card:hover, .pw-card:focus-visible { transform:translateY(-3px); border-color:rgba(212,175,55,.55); box-shadow:0 24px 60px rgba(0,0,0,calc(.4 * var(--lt-shadow, 1))); outline:none; }
.pw-chrome { display:flex; align-items:center; gap:6px; height:34px; padding:0 14px; background:#1a1a1d; border-bottom:1px solid rgba(255,255,255,.08); }
.pw-chrome i { width:9px; height:9px; border-radius:50%; background:#ff5f57; }
.pw-chrome i:nth-child(2) { background:#febc2e; }
.pw-chrome i:nth-child(3) { background:#28c840; }
.pw-chrome span { flex:1; margin-left:10px; overflow:hidden; border-radius:7px; background:#26262a; padding:4px 12px; color:#a1a1aa; font-size:12px; white-space:nowrap; text-overflow:ellipsis; }
.pw-chrome span b { color:#34d399; font-weight:400; margin-right:6px; }
/* Text over the picture stays light on a fixed dark shade in both themes. */
.pw-stage { position:relative; display:flex; align-items:flex-end; min-height:230px; padding:26px; background:linear-gradient(135deg,#3b0a0a,#0d2e18) center/cover no-repeat; }
.pw-stage::before { content:''; position:absolute; inset:0; background:linear-gradient(to top, rgba(0,0,0,.9), rgba(0,0,0,.35) 70%, rgba(0,0,0,.2)); }
.pw-stage > * { position:relative; }
.pw-eyebrow { color:#d4af37 !important; font-size:10px; font-weight:800; letter-spacing:.24em; text-transform:uppercase; }
.pw-host { margin:6px 0 14px; color:#fff !important; font:700 clamp(24px,3vw,34px)/1.05 'Oswald',sans-serif; word-break:break-word; }
.pw-actions { display:flex; flex-wrap:wrap; gap:10px; }
.pw-btn { display:inline-flex; align-items:center; gap:8px; min-height:42px; border:1px solid transparent; border-radius:999px; padding:0 18px; font-size:11px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; text-decoration:none; cursor:pointer; }
.pw-btn.gold { background:#d4af37; color:#111 !important; }
.pw-btn.glass { position:relative; z-index:2; border-color:rgba(255,255,255,.35); background:rgba(255,255,255,.08); color:#fff !important; }
.pw-btn.line { border-color:rgba(var(--lt-ink, 255,255,255),calc(.18 * var(--lt-line, 1))); background:transparent; color:var(--lt-fg-ffffff, #fff); }
.pw-btn.green { background:#006600; color:#fff !important; }
.pw-empty { display:grid; gap:12px; border:1px dashed rgba(var(--lt-ink, 255,255,255),calc(.18 * var(--lt-line, 1))); border-radius:16px; padding:22px; }
.pw-empty p { margin:0; color:rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .66 * var(--lt-text-k, 1))); line-height:1.6; }
.pw-form { display:flex; flex-wrap:wrap; gap:10px; }
.pw-form input { flex:1 1 260px; min-height:44px; border:1px solid rgba(var(--lt-ink, 255,255,255),calc(.14 * var(--lt-line, 1))); border-radius:10px; background:var(--lt-bg-0b0b0b, #0b0b0b); color:var(--lt-fg-ffffff, #fff); padding:0 14px; font:inherit; }
.pw-error { color:var(--lt-fg-fca5a5, #fca5a5); font-size:13px; }
.pw-manage { margin-top:14px; }
.pw-manage summary { display:inline-flex; align-items:center; gap:7px; color:var(--lt-fg-34d399, #34d399); font-size:13px; font-weight:700; cursor:pointer; list-style:none; }
.pw-manage[open] summary { margin-bottom:10px; }
</style>

<section class="profile-card" id="campaign-website" data-campaign-website>
    <div class="profile-card-head"><span class="bar"></span><div class="profile-card-title">Campaign Website</div></div>
    <div class="profile-card-body">
        @if($websiteSite)
            <div class="pw-card" role="button" tabindex="0" data-sc-open="{{ $websiteSite['id'] }}" aria-label="Open {{ $candidate->name }}'s campaign website">
                <div class="pw-chrome"><i></i><i></i><i></i><span><b class="fas fa-lock"></b>{{ $websiteSite['host'] }}</span></div>
                <div class="pw-stage" @if($websiteBackdrop) style="background-image:url('{{ $websiteBackdrop }}')" @endif>
                    <div>
                        <div class="pw-eyebrow">Official campaign website</div>
                        <div class="pw-host">{{ $websiteSite['host'] }}</div>
                        <div class="pw-actions">
                            <span class="pw-btn gold"><i class="fas fa-expand"></i> View website</span>
                            <a class="pw-btn glass" href="{{ $websiteSite['url'] }}" target="_blank" rel="noopener" data-website-new-tab data-sc-ignore><i class="fas fa-arrow-up-right-from-square"></i> New tab</a>
                        </div>
                    </div>
                </div>
            </div>
            @if($canManageWebsite)
                <details class="pw-manage" @if($websiteErrors->has('website_url')) open @endif>
                    <summary><i class="fas fa-pen"></i> Change or remove the website</summary>
                    <form method="POST" action="{{ route('aspirants.website.update', $candidate) }}" class="pw-form">
                        @csrf @method('PATCH')
                        <input type="url" name="website_url" value="{{ old('website_url', $candidate->website_url) }}" placeholder="https://janedoe.co.ke" aria-label="Campaign website link">
                        <button class="pw-btn green" type="submit"><i class="fas fa-save"></i> Save</button>
                        <button class="pw-btn line" type="submit" name="website_url" value=""><i class="fas fa-trash"></i> Remove</button>
                    </form>
                    @error('website_url')<p class="pw-error">{{ $message }}</p>@enderror
                </details>
            @endif
        @elseif($canManageWebsite)
            <div class="pw-empty" data-website-add>
                <p><strong>Does {{ $candidate->name }} have a campaign website?</strong> Add the link and voters can open it right here on the profile.</p>
                <form method="POST" action="{{ route('aspirants.website.update', $candidate) }}" class="pw-form">
                    @csrf @method('PATCH')
                    <input type="url" name="website_url" value="{{ old('website_url') }}" required placeholder="https://janedoe.co.ke" aria-label="Campaign website link">
                    <button class="pw-btn green" type="submit"><i class="fas fa-plus"></i> Add website</button>
                </form>
                @error('website_url')<p class="pw-error">{{ $message }}</p>@enderror
                @if($webDesignService)
                    <p>No website yet? <a href="{{ route('campaign-tools.show', $webDesignService->slug) }}" style="color:var(--lt-fg-34d399, #34d399)">We can build one for you</a>.</p>
                @endif
            </div>
        @else
            <div class="pw-empty" data-website-cta>
                <p>{{ $candidate->name }} has not added a campaign website yet. If you run this campaign, claim the profile to add it, or let us build one.</p>
                <div class="pw-actions">
                    @if($webDesignService)
                        <a class="pw-btn gold" href="{{ route('campaign-tools.show', $webDesignService->slug) }}"><i class="fas fa-display"></i> Get a campaign website</a>
                    @endif
                    <a class="pw-btn line" href="{{ route('aspirants.register', ['candidate_id' => $candidate->id]) }}" data-aspirant-register-popup data-aspirant-register-title="Claim Profile"><i class="fas fa-user-check"></i> Claim profile</a>
                </div>
            </div>
        @endif
    </div>
</section>
