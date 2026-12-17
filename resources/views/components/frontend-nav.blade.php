@inject('dashboardDestination', 'App\Services\Web\DashboardDestinationService')
@php
    $menuItems = config('menu.frontend', []);

    foreach ($menuItems as &$menuItem) {
        $dynamicType = $menuItem['dynamic'] ?? null;

        if (! in_array($dynamicType, ['campaign_tools', 'positions'], true)) {
            continue;
        }

        $menuItem['children'] = [];

        try {
            if ($dynamicType === 'campaign_tools' && class_exists(\App\Models\CampaignTool::class) && Route::has('campaign-tools.show')) {
                $menuItem['children'] = \App\Models\CampaignTool::published()
                    ->ordered()
                    ->get()
                    ->map(fn ($tool) => [
                        'label' => $tool->nav_title,
                        'route' => 'campaign-tools.show',
                        'query' => ['slug' => $tool->slug],
                        'active' => ['campaign-tools.show'],
                    ])
                    ->all();
            }
            if ($dynamicType === 'positions' && class_exists(\App\Models\Position::class) && Route::has('aspirants.public')) {
                $leadingChildren = $menuItem['prepend_children'] ?? [];
                $regionalBlocNames = config('regional-blocs.names', []);
                $regionalBlocs = class_exists(\App\Models\Bloc::class)
                    ? \App\Models\Bloc::query()
                        ->when($regionalBlocNames, fn ($query) => $query->whereIn('name', $regionalBlocNames))
                        ->get(['id', 'name'])
                        ->sortBy(fn ($bloc) => array_search($bloc->name, $regionalBlocNames, true))
                        ->values()
                    : collect();

                $isCountyScopedPosition = function (string $name): bool {
                    $key = strtolower(str_replace(['_', '-'], ' ', trim($name)));

                    if (str_contains($key, 'president')) {
                        return false;
                    }

                    return str_contains($key, 'governor')
                        || str_contains($key, 'senator')
                        || str_contains($key, 'woman')
                        || str_contains($key, 'women')
                        || $key === 'mp'
                        || str_contains($key, 'parliament')
                        || str_contains($key, 'mca')
                        || str_contains($key, 'county assembly');
                };

                $positionChildren = \App\Models\Position::ordered()
                    ->get()
                    ->map(function ($position) use ($regionalBlocs, $isCountyScopedPosition) {
                        // Readable links such as /aspirants/governor rather than
                        // ?position=2, see App\Support\AspirantUrl.
                        $child = [
                            'label' => $position->name,
                            'url' => \App\Support\AspirantUrl::for(['position' => $position->id]),
                            'active' => ['aspirants.public', 'aspirants.public.*', 'aspirants.show'],
                        ];

                        if ($isCountyScopedPosition($position->name) && $regionalBlocs->isNotEmpty()) {
                            $child['children'] = $regionalBlocs
                                ->map(fn ($bloc) => [
                                    'label' => $bloc->name,
                                    'url' => \App\Support\AspirantUrl::for(['position' => $position->id, 'bloc' => $bloc->id]),
                                    'active' => ['aspirants.public', 'aspirants.public.*', 'aspirants.show'],
                                ])
                                ->all();
                        }

                        return $child;
                    })
                    ->all();

                $menuItem['children'] = array_merge($leadingChildren, $positionChildren);
            }


        } catch (\Throwable $e) {
            $menuItem['children'] = [];
        }
    }
    unset($menuItem);

    $submitAspirantUrl = Route::has('aspirants.register') ? route('aspirants.register') : '#';
    $dashboardUrl = auth()->check()
        ? $dashboardDestination->urlFor(auth()->user())
        : null;
    $buildMenuUrl = function (array $item): string {
        $query = $item['query'] ?? [];

        if (! empty($item['route']) && Route::has($item['route'])) {
            $url = route($item['route'], $query);
        } elseif (! empty($item['url'])) {
            $url = url($item['url']);
            if (! empty($query)) {
                $url .= '?' . http_build_query($query);
            }
        } else {
            $url = '#';
        }

        if (! empty($item['fragment'])) {
            $url .= '#' . ltrim($item['fragment'], '#');
        }

        return $url;
    };

    $isMenuActive = function (array $item): bool {
        foreach (($item['active'] ?? []) as $pattern) {
            if (request()->routeIs($pattern)) {
                return true;
            }
        }

        if (! empty($item['route']) && request()->routeIs($item['route'])) {
            return true;
        }

        foreach (($item['children'] ?? []) as $child) {
            foreach (($child['active'] ?? []) as $pattern) {
                if (request()->routeIs($pattern)) {
                    return true;
                }
            }

            if (! empty($child['route']) && request()->routeIs($child['route'])) {
                return true;
            }

            foreach (($child['children'] ?? []) as $grandchild) {
                foreach (($grandchild['active'] ?? []) as $pattern) {
                    if (request()->routeIs($pattern)) {
                        return true;
                    }
                }

                if (! empty($grandchild['route']) && request()->routeIs($grandchild['route'])) {
                    return true;
                }
            }
        }

        return false;
    };
@endphp
<style>
.frontend-nav {
    background: rgba(var(--lt-paper, 10,10,10),0.97);
    border-bottom: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.07 * var(--lt-line, 1)));
    backdrop-filter: blur(16px);
    position: sticky;
    top: 0;
    z-index: 100;
}
.frontend-nav-inner {
    max-width: var(--site-max);
    margin: 0 auto;
    padding: 16px var(--site-pad);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
}
.frontend-nav-brand {
    display: flex;
    align-items: center;
    gap: 14px;
    text-decoration: none;
    flex-shrink: 0;
}
.frontend-nav-brand-logo {
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.frontend-nav-brand-logo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    filter: drop-shadow(0 2px 6px rgba(0,0,0,0.35));
}
.frontend-nav-brand-name {
    font-family: 'Oswald', sans-serif;
    font-size: 22px;
    font-weight: 700;
    color: var(--lt-fg-ffffff, white);
    letter-spacing: 1px;
    white-space: nowrap;
}
.frontend-nav-brand-sub {
    font-size: 11px;
    color: var(--green-bright, #00A86B);
    letter-spacing: 2px;
    margin-top: -2px;
    font-weight: 500;
    white-space: nowrap;
}
.frontend-nav-menu {
    display: flex;
    align-items: center;
    gap: 4px;
    list-style: none;
    margin: 0;
    padding: 0;
}
.frontend-nav-item { position: relative; }
.frontend-nav-link,
.frontend-nav-trigger {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 12px 10px;
    border: 0;
    background: transparent;
    color: rgba(var(--lt-ink, 255,255,255),calc(var(--lt-text-lift, 0) + 0.62 * var(--lt-text-k, 1)));
    cursor: pointer;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    text-decoration: none;
    text-transform: uppercase;
    transition: color 0.2s, background 0.2s;
    white-space: nowrap;
}
.frontend-nav-link:hover,
.frontend-nav-trigger:hover,
.frontend-nav-item.active > .frontend-nav-link,
.frontend-nav-item.active > .frontend-nav-trigger {
    color: var(--lt-fg-ffffff, white);
}
.frontend-nav-chevron { font-size: 10px; opacity: 0.7; }
.frontend-nav-dropdown {
    position: absolute;
    top: calc(100% + 8px);
    left: 0;
    min-width: 230px;
    padding: 8px;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.1 * var(--lt-line, 1)));
    border-radius: 8px;
    background: rgba(var(--lt-paper, 15,15,15),0.98);
    box-shadow: 0 22px 50px rgba(0,0,0,calc(0.42 * var(--lt-shadow, 1)));
    opacity: 0;
    visibility: hidden;
    transform: translateY(6px);
    transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s;
}
.frontend-nav-subdropdown::-webkit-scrollbar {
    width: 6px;
}
.frontend-nav-subdropdown::-webkit-scrollbar-thumb {
    border-radius: 999px;
    background: rgba(var(--lt-ink, 255,255,255),calc(0.18 * var(--lt-tint, 1)));
}
.frontend-nav-item:hover > .frontend-nav-dropdown,
.frontend-nav-item:focus-within > .frontend-nav-dropdown {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}
.frontend-nav-dropdown a,
.frontend-nav-dropdown-trigger {
    display: block;
    padding: 10px 12px;
    border-radius: 6px;
    color: rgba(var(--lt-ink, 255,255,255),calc(var(--lt-text-lift, 0) + 0.66 * var(--lt-text-k, 1)));
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.2px;
    text-decoration: none;
    text-transform: none;
    transition: color 0.2s, background 0.2s;
}
.frontend-nav-dropdown-trigger {
    width: 100%;
    border: 0;
    text-align: left;
    background: transparent;
    cursor: default;
}
.frontend-nav-dropdown-row { position: relative; }
.frontend-nav-dropdown-row.has-children > a,
.frontend-nav-dropdown-row.has-children > .frontend-nav-dropdown-trigger {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}
.frontend-nav-subdropdown {
    position: absolute;
    top: -8px;
    left: calc(100% + 8px);
    min-width: 240px;
    max-height: calc(100vh - 170px);
    overflow-y: auto;
    overscroll-behavior: contain;
    padding: 8px;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.1 * var(--lt-line, 1)));
    border-radius: 8px;
    background: rgba(var(--lt-paper, 15,15,15),0.98);
    box-shadow: 0 22px 50px rgba(0,0,0,calc(0.42 * var(--lt-shadow, 1)));
    opacity: 0;
    visibility: hidden;
    transform: translateX(-4px);
    transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s;
}
.frontend-nav-dropdown-row:hover > .frontend-nav-subdropdown,
.frontend-nav-dropdown-row:focus-within > .frontend-nav-subdropdown {
    opacity: 1;
    visibility: visible;
    transform: translateX(0);
}
.frontend-nav-dropdown a:hover,
.frontend-nav-dropdown-trigger:hover {
    background: rgba(var(--lt-ink, 255,255,255),calc(0.06 * var(--lt-tint, 1)));
    color: var(--green-bright, #00A86B);
}
.frontend-nav-dropdown-item { position: relative; }
.frontend-nav-dropdown-parent {
    display: flex !important;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
}
.frontend-nav-subdropdown {
    position: absolute;
    top: -8px;
    left: calc(100% + 8px);
    min-width: 250px;
    max-height: 70vh;
    overflow-y: auto;
    padding: 8px;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.1 * var(--lt-line, 1)));
    border-radius: 8px;
    background: rgba(var(--lt-paper, 15,15,15),0.98);
    box-shadow: 0 22px 50px rgba(0,0,0,calc(0.42 * var(--lt-shadow, 1)));
    opacity: 0;
    visibility: hidden;
    transform: translateX(-4px);
    transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s;
}
.frontend-nav-dropdown-item:hover > .frontend-nav-subdropdown,
.frontend-nav-dropdown-item:focus-within > .frontend-nav-subdropdown {
    opacity: 1;
    visibility: visible;
    transform: translateX(0);
}
.frontend-nav-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
}
.frontend-nav-actions .btn-ghost,
.frontend-nav-actions .btn-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 38px;
    padding: 9px 18px;
    border: 0;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    text-decoration: none;
    text-transform: uppercase;
}
.frontend-nav-actions .btn-ghost {
    background: transparent;
    color: rgba(var(--lt-ink, 255,255,255),calc(var(--lt-text-lift, 0) + 0.62 * var(--lt-text-k, 1)));
}
.frontend-nav-actions .btn-ghost:hover { color: var(--lt-fg-ffffff, white); }
.frontend-nav-actions .btn-primary {
    background: var(--kenya-red, #BB0000);
    color: white;
}
.frontend-nav-actions .btn-primary:hover { background: #cc0000; }
.frontend-nav-mobile-toggle { display: none; }
.frontend-nav-mobile-panel { display: none; }
.aspirant-register-modal {
    position: fixed;
    inset: 0;
    z-index: 20000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 24px;
    background: rgba(var(--lt-paper, 0,0,0),0.76);
    backdrop-filter: blur(10px);
}
.aspirant-register-modal.is-open { display: flex; }
.aspirant-register-dialog {
    width: min(960px, 100%);
    height: min(820px, calc(100vh - 48px));
    overflow: hidden;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.14 * var(--lt-line, 1)));
    border-radius: 18px;
    background: var(--lt-bg-0a0a0a, #0a0a0a);
    box-shadow: 0 28px 80px rgba(0,0,0,calc(0.65 * var(--lt-shadow, 1)));
}
.aspirant-register-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    min-height: 54px;
    padding: 12px 16px 12px 20px;
    border-bottom: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1)));
    background: var(--lt-bg-111111, #111);
}
.aspirant-register-title {
    font-family: 'Oswald', sans-serif;
    font-size: 17px;
    font-weight: 700;
    color: var(--kenya-white, #f5f5f0);
    text-transform: uppercase;
}
.aspirant-register-close {
    width: 34px;
    height: 34px;
    border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.12 * var(--lt-line, 1)));
    border-radius: 8px;
    background: rgba(var(--lt-ink, 255,255,255),calc(0.05 * var(--lt-tint, 1)));
    color: var(--kenya-white, #f5f5f0);
    cursor: pointer;
}
.aspirant-register-close:hover {
    border-color: rgba(0,168,107,0.45);
    color: var(--green-bright, #00A86B);
}
.aspirant-register-body {
    position: relative;
    height: calc(100% - 54px);
    background: var(--lt-bg-0a0a0a, #0a0a0a);
}
.aspirant-register-frame {
    width: 100%;
    height: 100%;
    border: 0;
    background: var(--lt-bg-0a0a0a, #0a0a0a);
    opacity: 0;
    transition: opacity .2s ease;
}
.aspirant-register-body.is-loaded .aspirant-register-frame { opacity: 1; }
.aspirant-register-loader {
    position: absolute;
    inset: 0;
    z-index: 2;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 18px;
    padding: 24px;
    background: var(--lt-bg-0a0a0a, #0a0a0a);
    color: var(--lt-fg-f5f5f0, #f5f5f0);
    text-align: center;
}
.aspirant-register-body.is-loaded .aspirant-register-loader { display: none; }
.aspirant-register-loader-flag {
    width: 92px;
    height: 58px;
    border-top: 18px solid var(--lt-bd-050505, #050505);
    border-bottom: 18px solid #087830;
    border-radius: 5px;
    background: #bb0000;
    box-shadow: 0 -3px 0 #fff, 0 3px 0 #fff, 0 12px 30px rgba(0,0,0,calc(.45 * var(--lt-shadow, 1)));
    animation: aspirant-register-pulse 1.1s ease-in-out infinite;
}
.aspirant-register-loader-title {
    margin: 0;
    font-size: 18px;
    font-weight: 800;
    letter-spacing: .03em;
}
.aspirant-register-loader-copy {
    margin: -8px 0 0;
    color: var(--lt-fg-aaaaaa, #aaa);
    font-size: 14px;
}
.aspirant-register-loader-link {
    display: none;
    color: #10b981;
    font-weight: 700;
    text-decoration: underline;
}
.aspirant-register-loader.is-delayed .aspirant-register-loader-link { display: inline; }
@keyframes aspirant-register-pulse {
    0%, 100% { transform: scale(.96); opacity: .72; }
    50% { transform: scale(1.04); opacity: 1; }
}
@media (prefers-reduced-motion: reduce) {
    .aspirant-register-loader-flag { animation: none; }
}

/* The full desktop nav needs ~1320px. It only collapses to the mobile
   toggle below 1220px, so between 1221px and ~1320px the flex row overflowed
   the viewport and added a horizontal scrollbar. Tighten the horizontal
   rhythm in that band instead of collapsing the nav too early. */
@media (max-width: 1600px) {
    .frontend-nav-inner { padding: 16px 20px; gap: 16px; }
    .frontend-nav-actions { gap: 8px; }
    .frontend-nav-actions .btn-ghost,
    .frontend-nav-actions .btn-primary { padding: 9px 14px; }
}

/* With Counties and Contributions in the top row, laptop and small desktop
   widths need the links a little closer together so Submit Aspirant stays on
   screen; below 1220px the row no longer fits at all, so the mobile toggle
   takes over there. */
@media (max-width: 1600px) {
    .frontend-nav-menu { gap: 0; }
    .frontend-nav-link,
    .frontend-nav-trigger { padding: 12px 7px; gap: 5px; letter-spacing: .5px; font-size: 11.5px; }
    .frontend-nav-inner { gap: 12px; }
}

/* Ten top-level links only just fit on 1221-1320px screens: closer still. */
@media (max-width: 1320px) {
    .frontend-nav-inner { padding: 14px 14px; gap: 8px; }
    .frontend-nav-brand-name { font-size: 18px; letter-spacing: .5px; }
    .frontend-nav-link,
    .frontend-nav-trigger { padding: 10px 5px; gap: 3px; letter-spacing: .2px; font-size: 11px; }
    .frontend-nav-actions { gap: 6px; }
    .frontend-nav-actions .btn-ghost,
    .frontend-nav-actions .btn-primary { padding: 8px 10px; }
}

@media (max-width: 1220px) {
    .frontend-nav-inner { padding: 14px 20px; }
    .frontend-nav-menu,
    .frontend-nav-actions { display: none; }
    .frontend-nav-mobile-toggle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.12 * var(--lt-line, 1)));
        border-radius: 8px;
        background: rgba(var(--lt-ink, 255,255,255),calc(0.04 * var(--lt-tint, 1)));
        color: var(--lt-fg-ffffff, white);
        cursor: pointer;
    }
    .frontend-nav-mobile-panel.open {
        display: block;
        max-width: var(--site-max);
        margin: 0 auto;
        padding: 0 20px 18px;
    }
    .frontend-nav-mobile-link,
    .frontend-nav-mobile-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        padding: 13px 0;
        border-top: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.08 * var(--lt-line, 1)));
        color: rgba(var(--lt-ink, 255,255,255),calc(var(--lt-text-lift, 0) + 0.78 * var(--lt-text-k, 1)));
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 1px;
        text-decoration: none;
        text-transform: uppercase;
    }
    .frontend-nav-mobile-group summary,
    .frontend-nav-mobile-subgroup summary {
        cursor: pointer;
        list-style: none;
    }
    .frontend-nav-mobile-group summary::-webkit-details-marker,
    .frontend-nav-mobile-subgroup summary::-webkit-details-marker {
        display: none;
    }
    .frontend-nav-mobile-children { padding: 0 0 8px 14px; }
    .frontend-nav-mobile-children a,
    .frontend-nav-mobile-subsummary {
        display: block;
        padding: 9px 0;
        color: rgba(var(--lt-ink, 255,255,255),calc(var(--lt-text-lift, 0) + 0.58 * var(--lt-text-k, 1)));
        font-size: 13px;
        text-decoration: none;
    }
    .frontend-nav-mobile-subsummary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        border: 0;
        background: transparent;
    }
    .frontend-nav-mobile-grandchildren {
        padding: 0 0 4px 14px;
    }
    .frontend-nav-mobile-grandchildren a {
        font-size: 12px;
        color: rgba(var(--lt-ink, 255,255,255),calc(var(--lt-text-lift, 0) + 0.48 * var(--lt-text-k, 1)));
    }
}
</style>

<nav class="frontend-nav" data-frontend-nav>
    <div class="frontend-nav-inner">
        <a href="{{ route('landing') }}" class="frontend-nav-brand" aria-label="My Leader Kenya home">
            <div class="frontend-nav-brand-logo"><img src="{{ asset('images/myleader.png') }}" alt="My Leader Kenya"></div>
            <div class="frontend-nav-brand-name">MY LEADER KENYA</div>
        </a>

        <ul class="frontend-nav-menu" aria-label="Primary navigation">
            @foreach($menuItems as $item)
                @php
                    $children = $item['children'] ?? [];
                @endphp
                <li class="frontend-nav-item {{ $isMenuActive($item) ? 'active' : '' }}">
                    @if($children)
                        <a href="{{ $buildMenuUrl($item) }}" class="frontend-nav-trigger">
                            {{ $item['label'] }} <i class="fas fa-chevron-down frontend-nav-chevron" aria-hidden="true"></i>
                        </a>
                        <div class="frontend-nav-dropdown">
                            @foreach($children as $child)
                                @php
                                    $grandchildren = $child['children'] ?? [];
                                @endphp
                                @if($grandchildren)
                                    <div class="frontend-nav-dropdown-item">
                                        <a href="{{ $buildMenuUrl($child) }}" class="frontend-nav-dropdown-parent">
                                            <span>{{ $child['label'] }}</span>
                                            <i class="fas fa-chevron-right frontend-nav-chevron" aria-hidden="true"></i>
                                        </a>
                                        <div class="frontend-nav-subdropdown">
                                            @foreach($grandchildren as $grandchild)
                                                <a href="{{ $buildMenuUrl($grandchild) }}">{{ $grandchild['label'] }}</a>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    <a href="{{ $buildMenuUrl($child) }}">{{ $child['label'] }}</a>
                                @endif
                            @endforeach
                        </div>
                    @else
                        <a href="{{ $buildMenuUrl($item) }}" class="frontend-nav-link">{{ $item['label'] }}</a>
                    @endif
                </li>
            @endforeach
        </ul>

        <div class="frontend-nav-actions">
            <button class="theme-toggle" type="button" onclick="window.mlkToggleTheme()" aria-label="Switch between light and dark theme" title="Switch theme" data-theme-toggle>
                <i class="fas fa-sun theme-toggle-dark" aria-hidden="true"></i>
                <i class="fas fa-moon theme-toggle-light" aria-hidden="true"></i>
            </button>
            @guest
                <button class="btn-ghost" onclick="window.openFrontendAuth('login')">Login</button>
                <a href="{{ $submitAspirantUrl }}" class="btn-primary" data-aspirant-register-popup>Submit Aspirant</a>
            @else
                <a href="{{ $dashboardUrl }}" class="btn-primary" target="_blank" rel="noopener noreferrer">Dashboard</a>
            @endguest
        </div>

        <button class="frontend-nav-mobile-toggle" type="button" aria-label="Open menu" aria-expanded="false" data-frontend-nav-toggle>
            <i class="fas fa-bars" aria-hidden="true"></i>
        </button>
    </div>

    <div class="frontend-nav-mobile-panel" data-frontend-nav-panel>
        @foreach($menuItems as $item)
            @php
                $children = $item['children'] ?? [];
            @endphp
            @if($children)
                <details class="frontend-nav-mobile-group">
                    <summary class="frontend-nav-mobile-summary">
                        <span>{{ $item['label'] }}</span>
                        <i class="fas fa-chevron-down" aria-hidden="true"></i>
                    </summary>
                    <div class="frontend-nav-mobile-children">
                        @unless(collect($children)->contains(fn ($child) => strcasecmp($child['label'] ?? '', 'All ' . $item['label']) === 0))
                            <a href="{{ $buildMenuUrl($item) }}">All {{ $item['label'] }}</a>
                        @endunless
                        @foreach($children as $child)
                            @php
                                $grandChildren = $child['children'] ?? [];
                            @endphp
                            @if($grandChildren)
                                <details class="frontend-nav-mobile-subgroup">
                                    <summary class="frontend-nav-mobile-subsummary">
                                        <span>{{ $child['label'] }}</span>
                                        <i class="fas fa-chevron-down" aria-hidden="true"></i>
                                    </summary>
                                    <div class="frontend-nav-mobile-grandchildren">
                                        <a href="{{ $buildMenuUrl($child) }}">All {{ $child['label'] }}</a>
                                        @foreach($grandChildren as $grandChild)
                                            <a href="{{ $buildMenuUrl($grandChild) }}">{{ $grandChild['label'] }}</a>
                                        @endforeach
                                    </div>
                                </details>
                            @else
                                <a href="{{ $buildMenuUrl($child) }}">{{ $child['label'] }}</a>
                            @endif
                        @endforeach
                    </div>
                </details>
            @else
                <a href="{{ $buildMenuUrl($item) }}" class="frontend-nav-mobile-link">{{ $item['label'] }}</a>
            @endif
        @endforeach

        <button class="frontend-nav-mobile-link theme-toggle theme-toggle-wide" type="button" onclick="window.mlkToggleTheme()" data-theme-toggle>
            <i class="fas fa-sun theme-toggle-dark" aria-hidden="true"></i><span class="theme-toggle-dark">Light theme</span>
            <i class="fas fa-moon theme-toggle-light" aria-hidden="true"></i><span class="theme-toggle-light">Dark theme</span>
        </button>

        @guest
            <button class="frontend-nav-mobile-link" type="button" onclick="window.openFrontendAuth('login')">Login</button>
            <a href="{{ $submitAspirantUrl }}" class="frontend-nav-mobile-link" data-aspirant-register-popup>Submit Aspirant</a>
        @else
            <a href="{{ $dashboardUrl }}" class="frontend-nav-mobile-link" target="_blank" rel="noopener noreferrer">Dashboard</a>
        @endguest
    </div>
</nav>

<div class="aspirant-register-modal" data-aspirant-register-modal aria-hidden="true">
    <div class="aspirant-register-dialog" role="dialog" aria-modal="true" aria-labelledby="aspirantRegisterTitle">
        <div class="aspirant-register-head">
            <div class="aspirant-register-title" id="aspirantRegisterTitle" data-aspirant-register-title>Submit Aspirant</div>
            <button type="button" class="aspirant-register-close" data-aspirant-register-close aria-label="Close aspirant registration">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="aspirant-register-body" data-aspirant-register-body>
            <div class="aspirant-register-loader" data-aspirant-register-loader role="status" aria-live="polite">
                <span class="aspirant-register-loader-flag" aria-hidden="true"></span>
                <p class="aspirant-register-loader-title">Loading aspirant form...</p>
                <p class="aspirant-register-loader-copy">Please wait while we prepare the form.</p>
                <a class="aspirant-register-loader-link" data-aspirant-register-direct href="#">Taking too long? Open the form directly</a>
            </div>
            <iframe class="aspirant-register-frame" data-aspirant-register-frame title="Aspirant registration"></iframe>
        </div>
    </div>
</div>

<script>
window.openFrontendAuth = window.openFrontendAuth || function (tab) {
    if (typeof window.openModal === 'function') {
        window.openModal(tab);
        return;
    }

    window.location.href = '{{ route('landing') }}?auth=' + encodeURIComponent(tab);
};
document.addEventListener('DOMContentLoaded', function () {
    var registerModal = document.querySelector('[data-aspirant-register-modal]');
    var registerFrame = document.querySelector('[data-aspirant-register-frame]');
    var registerBody = document.querySelector('[data-aspirant-register-body]');
    var registerLoader = document.querySelector('[data-aspirant-register-loader]');
    var registerDirectLink = document.querySelector('[data-aspirant-register-direct]');
    var registerLoadTimer = null;
    var registerCloseButton = document.querySelector('[data-aspirant-register-close]');
    var registerTitle = document.querySelector('[data-aspirant-register-title]');
    var activeRegisterLink = null;

    function openAspirantRegisterModal(event) {
        var registerLink = event.currentTarget;

        if (!registerModal || !registerFrame || !registerCloseButton || !registerLink.href) return;

        event.preventDefault();
        activeRegisterLink = registerLink;

        var modalUrl = new URL(registerLink.href, window.location.origin);
        var modalTitle = registerLink.dataset.aspirantRegisterTitle || 'Submit Aspirant';
        modalUrl.searchParams.set('modal', '1');
        if (registerLoadTimer) window.clearTimeout(registerLoadTimer);
        if (registerBody) registerBody.classList.remove('is-loaded');
        if (registerLoader) registerLoader.classList.remove('is-delayed');
        if (registerDirectLink) registerDirectLink.href = modalUrl.toString();
        registerFrame.title = modalTitle;
        registerFrame.src = modalUrl.toString();
        registerLoadTimer = window.setTimeout(function () {
            if (registerLoader) registerLoader.classList.add('is-delayed');
        }, 8000);
        if (registerTitle) registerTitle.textContent = modalTitle;

        registerModal.classList.add('is-open');
        registerModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        registerCloseButton.focus();
    }

    function closeAspirantRegisterModal() {
        if (!registerModal) return;

        registerModal.classList.remove('is-open');
        registerModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        if (registerLoadTimer) window.clearTimeout(registerLoadTimer);
        if (activeRegisterLink) activeRegisterLink.focus();
    }

    if (registerFrame) {
        registerFrame.addEventListener('load', function () {
            if (registerLoadTimer) window.clearTimeout(registerLoadTimer);
            if (registerBody) registerBody.classList.add('is-loaded');
        });
    }

        document.querySelectorAll('[data-aspirant-register-popup]').forEach(function (registerLink) {
        registerLink.addEventListener('click', openAspirantRegisterModal);
    });

    if (registerModal && registerCloseButton) {
        registerCloseButton.addEventListener('click', closeAspirantRegisterModal);
        registerModal.addEventListener('click', function (event) {
            if (event.target === registerModal) closeAspirantRegisterModal();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && registerModal.classList.contains('is-open')) {
                closeAspirantRegisterModal();
            }
        });
    }

    document.querySelectorAll('[data-frontend-nav]').forEach(function (nav) {
        var toggle = nav.querySelector('[data-frontend-nav-toggle]');
        var panel = nav.querySelector('[data-frontend-nav-panel]');

        if (toggle && panel) {
            toggle.addEventListener('click', function () {
                var isOpen = panel.classList.toggle('open');
                toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });
        }

        nav.querySelectorAll('.frontend-nav-dropdown-row.has-children').forEach(function (row) {
            var subdropdown = row.querySelector('.frontend-nav-subdropdown');
            if (!subdropdown) return;

            function fitSubdropdown() {
                var viewportPadding = 16;
                subdropdown.style.top = '-8px';
                subdropdown.style.maxHeight = 'calc(100vh - 32px)';

                window.requestAnimationFrame(function () {
                    var rect = subdropdown.getBoundingClientRect();
                    var topOffset = -8;
                    var bottomOverflow = rect.bottom - (window.innerHeight - viewportPadding);

                    if (bottomOverflow > 0) {
                        topOffset -= bottomOverflow;
                    }

                    if (rect.top + topOffset + 8 < viewportPadding) {
                        topOffset += viewportPadding - (rect.top + topOffset + 8);
                    }

                    subdropdown.style.top = topOffset + 'px';
                    subdropdown.style.maxHeight = Math.max(180, window.innerHeight - viewportPadding - subdropdown.getBoundingClientRect().top) + 'px';
                });
            }

            row.addEventListener('mouseenter', fitSubdropdown);
            row.addEventListener('focusin', fitSubdropdown);
        });
    });
});
</script>

