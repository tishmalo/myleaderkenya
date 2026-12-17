{{--
    The aspirant's campaign website on their profile: a browser-style card that opens it
    in the floating viewer or a new tab. Shown only when there is a website; the aspirant
    adds or changes it, or asks us to build one, from their dashboard.
--}}
@if($websiteSite)
@php
    $websiteBackdrop = $candidate->cover_photo ? Storage::url($candidate->cover_photo) : ($candidate->profile_picture ? Storage::url($candidate->profile_picture) : null);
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
</style>

<section class="profile-card" id="campaign-website" data-campaign-website>
    <div class="profile-card-head"><span class="bar"></span><div class="profile-card-title">Campaign Website</div></div>
    <div class="profile-card-body">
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
    </div>
</section>
@endif
