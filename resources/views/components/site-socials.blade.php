{{-- The site's own social accounts (Public Content > System Socials). Renders nothing until one is switched on. --}}
@inject('systemSocials', 'App\Services\Admin\SystemSocialService')
@php($siteSocials = $systemSocials->shown())
@if($siteSocials->isNotEmpty())
    <nav class="site-socials" id="site-socials" aria-label="Follow My Leader Kenya">
        <p class="site-socials-title">Follow us</p>
        <ul class="site-socials-list">
            @foreach($siteSocials as $social)
                <li>
                    <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" class="site-social" data-site-social="{{ $social['platform'] }}">
                        <i class="{{ $social['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $social['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
    @once
        <style>
            .site-socials { margin-top: 34px; }
            .site-socials-title { margin: 0 0 14px; font-size: 11px; font-weight: 800; letter-spacing: .22em; text-transform: uppercase; color: var(--lt-fg-a1a1aa, #a1a1aa); }
            .site-socials-list { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; margin: 0 auto; padding: 0; list-style: none; max-width: 1140px; }
            .site-social { display: inline-flex; align-items: center; gap: 9px; min-height: 44px; padding: 10px 18px; border: 1.5px solid rgba(187,0,0,.75); border-radius: 10px; color: var(--lt-fg-f5f5f0, #f5f5f0); background: rgba(var(--lt-ink, 255,255,255),calc(0.03 * var(--lt-tint, 1))); font-size: 13px; font-weight: 700; letter-spacing: .03em; text-decoration: none; transition: background .2s, border-color .2s, color .2s, transform .2s; }
            .site-social i { font-size: 16px; color: #e11d1d; transition: color .2s; }
            .site-social:hover, .site-social:focus-visible { background: #bb0000; border-color: #bb0000; color: #fff; transform: translateY(-2px); }
            .site-social:hover i, .site-social:focus-visible i { color: #fff; }
            @media (max-width: 640px) {
                .site-socials-list { gap: 10px; }
                .site-social { padding: 9px 14px; font-size: 12px; }
            }
        </style>
    @endonce
@endif
