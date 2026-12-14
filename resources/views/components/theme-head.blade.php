{{-- Site theme: dark by default; light when <html data-theme="light">.
     Page styles wrap their dark colours as var(--lt-*, <dark value>), so the
     tokens below only take effect in light mode. --}}
<script>
(function () {
    var theme = null;
    try { theme = localStorage.getItem('mlk-theme'); } catch (e) {}
    if (theme !== 'light' && theme !== 'dark') {
        theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
    }
    document.documentElement.setAttribute('data-theme', theme);
})();
window.mlkSetTheme = function (theme) {
    document.documentElement.setAttribute('data-theme', theme);
    try { localStorage.setItem('mlk-theme', theme); } catch (e) {}
    document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
        button.setAttribute('aria-pressed', theme === 'light' ? 'true' : 'false');
    });
};
window.mlkToggleTheme = function () {
    window.mlkSetTheme(document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light');
};
</script>
<style>
html[data-theme="light"] {
    color-scheme: light;
    --lt-ink: 27,30,28;
    --lt-paper: 248,249,245;
    /* Translucent lines, tints and faint text were tuned for a dark page;
       on a light page they need more weight to stay visible. */
    --lt-line: 2.2;
    --lt-tint: 1.7;
    --lt-text-lift: .2;
    --lt-text-k: .8;
    --lt-shadow: .35;
    --gold: #9a7814;
    --gold-dim: #7d6210;
    --pd-line: rgba(24,24,27,.1);
    --lt-bd-050505: #d3d7ce;
    --lt-bd-101010: #d3d7ce;
    --lt-bd-202024: #d3d7ce;
    --lt-bd-26262a: #d3d7ce;
    --lt-bd-27272a: #d3d7ce;
    --lt-bd-29292d: #d3d7ce;
    --lt-bd-303036: #c8ccc3;
    --lt-bd-343a38: #c8ccc3;
    --lt-bd-3f3f46: #c8ccc3;
    --lt-bd-52525b: #c8ccc3;
    --lt-bg-000000: #e8eae4;
    --lt-bg-050505: #e8eae4;
    --lt-bg-052e27: #ecf9f6;
    --lt-bg-064e3b: #ecf9f5;
    --lt-bg-065f46: #ecf9f5;
    --lt-bg-073b2e: #ecf9f5;
    --lt-bg-080808: #e8eae4;
    --lt-bg-090909: #e8eae4;
    --lt-bg-09090b: #e8eae4;
    --lt-bg-090b0b: #e8eae4;
    --lt-bg-0a0a0a: #e8eae4;
    --lt-bg-0b0b0b: #e8eae4;
    --lt-bg-0b0f0d: #f8f9f5;
    --lt-bg-0c0c0c: #e8eae4;
    --lt-bg-0d0d0d: #f8f9f5;
    --lt-bg-0d0d0f: #f8f9f5;
    --lt-bg-0f0f0f: #f8f9f5;
    --lt-bg-0f0f11: #f8f9f5;
    --lt-bg-101010: #f8f9f5;
    --lt-bg-101312: #f8f9f5;
    --lt-bg-111111: #f8f9f5;
    --lt-bg-111113: #f8f9f5;
    --lt-bg-121212: #f8f9f5;
    --lt-bg-141414: #f8f9f5;
    --lt-bg-141416: #f8f9f5;
    --lt-bg-141714: #f8f9f5;
    --lt-bg-141716: #f8f9f5;
    --lt-bg-151515: #f8f9f5;
    --lt-bg-151517: #f8f9f5;
    --lt-bg-151815: #f8f9f5;
    --lt-bg-161616: #f8f9f5;
    --lt-bg-171717: #f8f9f5;
    --lt-bg-17171a: #f8f9f5;
    --lt-bg-171b17: #f8f9f5;
    --lt-bg-181818: #f8f9f5;
    --lt-bg-18181b: #f8f9f5;
    --lt-bg-1a1a1a: #f8f9f5;
    --lt-bg-1b1b1d: #eff1eb;
    --lt-bg-1c1c1c: #eff1eb;
    --lt-bg-1d211f: #eff1eb;
    --lt-bg-1f1f23: #eff1eb;
    --lt-bg-202020: #eff1eb;
    --lt-bg-202023: #eff1eb;
    --lt-bg-202422: #eff1eb;
    --lt-bg-222222: #eff1eb;
    --lt-bg-232725: #eff1eb;
    --lt-bg-242424: #eff1eb;
    --lt-bg-242427: #eff1eb;
    --lt-bg-27272a: #eff1eb;
    --lt-bg-27272b: #eff1eb;
    --lt-bg-29292d: #eff1eb;
    --lt-bg-2a1113: #f8edee;
    --lt-bg-3f3f46: #dde0d8;
    --lt-bg-450a0a: #f9ecec;
    --lt-bg-451a03: #f9f0ec;
    --lt-fg-34d399: #1d8660;
    --lt-fg-4ade80: #198a42;
    --lt-fg-5ee7a8: #158e56;
    --lt-fg-65706c: #575c58;
    --lt-fg-6ee7b7: #178c5e;
    --lt-fg-71717a: #575c58;
    --lt-fg-86efac: #139040;
    --lt-fg-888888: #575c58;
    --lt-fg-8c9691: #454a46;
    --lt-fg-93c5fd: #034da0;
    --lt-fg-a1a1aa: #454a46;
    --lt-fg-a7f3d0: #149056;
    --lt-fg-aaaaaa: #454a46;
    --lt-fg-aeb5b2: #454a46;
    --lt-fg-bbf7d0: #11923e;
    --lt-fg-bec5c1: #343834;
    --lt-fg-d1fae5: #109350;
    --lt-fg-d4d4d8: #343834;
    --lt-fg-d8fff0: #00a364;
    --lt-fg-e4e4e7: #1b1e1c;
    --lt-fg-f5f5f0: #1b1e1c;
    --lt-fg-f5f7f6: #1b1e1c;
    --lt-fg-f87171: #9c0808;
    --lt-fg-fbbf24: #a07403;
    --lt-fg-fca5a5: #9e0505;
    --lt-fg-fcd34d: #a07c03;
    --lt-fg-fde68a: #a08103;
    --lt-fg-fecaca: #a00303;
    --lt-fg-ff3434: #a30000;
    --lt-fg-ff5555: #a30000;
    --lt-fg-ff6666: #a30000;
    --lt-fg-ff6b6b: #a30000;
    --lt-fg-ff6eb4: #a3004f;
    --lt-fg-ff8888: #a30000;
    --lt-fg-ffb4b4: #a30000;
    --lt-fg-ffd9d9: #a30000;
    --lt-fg-ffffff: #1b1e1c;
    --lt-fgc-ff7878: 163,0,0;
    --lt-pg-0a0a0a: #e8eae4;
    --lt-pg-111111: #e8eae4;
}
html[data-theme="dark"] { color-scheme: dark; }

/* A subtree that stays dark in light mode (photo heroes): unset every token so
   the var() fallbacks — the dark values — apply again. */
html[data-theme="light"] .theme-dark {
    color-scheme: dark;
    color: #ffffff;
    --kenya-white: #F5F5F0;
    --kenya-black: #111111;
    --gold: #D4AF37;
    --lt-line: initial;
    --lt-tint: initial;
    --lt-text-lift: initial;
    --lt-text-k: initial;
    --lt-shadow: initial;
    --gold-dim: #a88a20;
    --lt-bd-050505: initial;
    --lt-bd-101010: initial;
    --lt-bd-202024: initial;
    --lt-bd-26262a: initial;
    --lt-bd-27272a: initial;
    --lt-bd-29292d: initial;
    --lt-bd-303036: initial;
    --lt-bd-343a38: initial;
    --lt-bd-3f3f46: initial;
    --lt-bd-52525b: initial;
    --lt-bg-000000: initial;
    --lt-bg-050505: initial;
    --lt-bg-052e27: initial;
    --lt-bg-064e3b: initial;
    --lt-bg-065f46: initial;
    --lt-bg-073b2e: initial;
    --lt-bg-080808: initial;
    --lt-bg-090909: initial;
    --lt-bg-09090b: initial;
    --lt-bg-090b0b: initial;
    --lt-bg-0a0a0a: initial;
    --lt-bg-0b0b0b: initial;
    --lt-bg-0b0f0d: initial;
    --lt-bg-0c0c0c: initial;
    --lt-bg-0d0d0d: initial;
    --lt-bg-0d0d0f: initial;
    --lt-bg-0f0f0f: initial;
    --lt-bg-0f0f11: initial;
    --lt-bg-101010: initial;
    --lt-bg-101312: initial;
    --lt-bg-111111: initial;
    --lt-bg-111113: initial;
    --lt-bg-121212: initial;
    --lt-bg-141414: initial;
    --lt-bg-141416: initial;
    --lt-bg-141714: initial;
    --lt-bg-141716: initial;
    --lt-bg-151515: initial;
    --lt-bg-151517: initial;
    --lt-bg-151815: initial;
    --lt-bg-161616: initial;
    --lt-bg-171717: initial;
    --lt-bg-17171a: initial;
    --lt-bg-171b17: initial;
    --lt-bg-181818: initial;
    --lt-bg-18181b: initial;
    --lt-bg-1a1a1a: initial;
    --lt-bg-1b1b1d: initial;
    --lt-bg-1c1c1c: initial;
    --lt-bg-1d211f: initial;
    --lt-bg-1f1f23: initial;
    --lt-bg-202020: initial;
    --lt-bg-202023: initial;
    --lt-bg-202422: initial;
    --lt-bg-222222: initial;
    --lt-bg-232725: initial;
    --lt-bg-242424: initial;
    --lt-bg-242427: initial;
    --lt-bg-27272a: initial;
    --lt-bg-27272b: initial;
    --lt-bg-29292d: initial;
    --lt-bg-2a1113: initial;
    --lt-bg-3f3f46: initial;
    --lt-bg-450a0a: initial;
    --lt-bg-451a03: initial;
    --lt-fg-34d399: initial;
    --lt-fg-4ade80: initial;
    --lt-fg-5ee7a8: initial;
    --lt-fg-65706c: initial;
    --lt-fg-6ee7b7: initial;
    --lt-fg-71717a: initial;
    --lt-fg-86efac: initial;
    --lt-fg-888888: initial;
    --lt-fg-8c9691: initial;
    --lt-fg-93c5fd: initial;
    --lt-fg-a1a1aa: initial;
    --lt-fg-a7f3d0: initial;
    --lt-fg-aaaaaa: initial;
    --lt-fg-aeb5b2: initial;
    --lt-fg-bbf7d0: initial;
    --lt-fg-bec5c1: initial;
    --lt-fg-d1fae5: initial;
    --lt-fg-d4d4d8: initial;
    --lt-fg-d8fff0: initial;
    --lt-fg-e4e4e7: initial;
    --lt-fg-f5f5f0: initial;
    --lt-fg-f5f7f6: initial;
    --lt-fg-f87171: initial;
    --lt-fg-fbbf24: initial;
    --lt-fg-fca5a5: initial;
    --lt-fg-fcd34d: initial;
    --lt-fg-fde68a: initial;
    --lt-fg-fecaca: initial;
    --lt-fg-ff3434: initial;
    --lt-fg-ff5555: initial;
    --lt-fg-ff6666: initial;
    --lt-fg-ff6b6b: initial;
    --lt-fg-ff6eb4: initial;
    --lt-fg-ff8888: initial;
    --lt-fg-ffb4b4: initial;
    --lt-fg-ffd9d9: initial;
    --lt-fg-ffffff: initial;
    --lt-fgc-ff7878: initial;
    --lt-ink: initial;
    --lt-paper: initial;
    --lt-pg-0a0a0a: initial;
    --lt-pg-111111: initial;
}
html[data-theme="light"] .theme-dark .text-white { color: #ffffff; }

/* Tailwind neutrals used on public pages */
html[data-theme="light"] body.bg-zinc-950,
html[data-theme="light"] .bg-zinc-950 { background-color: #e8eae4; }
html[data-theme="light"] .bg-zinc-900 { background-color: #f8f9f5; }
html[data-theme="light"] .bg-zinc-900\/40 { background-color: rgba(248,249,245,.7); }
html[data-theme="light"] .bg-zinc-800,
html[data-theme="light"] .bg-zinc-800\/70,
html[data-theme="light"] .hover\:bg-zinc-800:hover { background-color: #eff1eb; }
html[data-theme="light"] .bg-zinc-700,
html[data-theme="light"] .hover\:bg-zinc-700:hover,
html[data-theme="light"] .hover\:bg-zinc-700\/70:hover { background-color: #dde0d8; }
html[data-theme="light"] .border-zinc-800 { border-color: #d3d7ce; }
html[data-theme="light"] .border-zinc-700 { border-color: #c8ccc3; }
html[data-theme="light"] body.text-white,
html[data-theme="light"] .text-white:where(:not([class*="bg-emerald"]):not([class*="bg-green"]):not([class*="bg-red"]):not([class*="bg-amber"]):not([class*="bg-blue"]):not([class*="bg-["])),
html[data-theme="light"] .hover\:text-white:hover:where(:not([class*="bg-emerald"]):not([class*="bg-green"]):not([class*="bg-red"]):not([class*="bg-amber"]):not([class*="bg-blue"]):not([class*="bg-["])) { color: #18181b; }
html[data-theme="light"] .text-zinc-200 { color: #27272a; }
html[data-theme="light"] .text-zinc-300 { color: #3f3f46; }
html[data-theme="light"] .text-zinc-400 { color: #454a46; }
html[data-theme="light"] .text-zinc-500 { color: #575c58; }
html[data-theme="light"] .text-zinc-600 { color: #71717a; }

/* Form controls and the toggle */
html[data-theme="light"] input::placeholder,
html[data-theme="light"] textarea::placeholder { color: #8a8a93; }
html[data-theme="light"] select option { background: #f8f9f5; color: #18181b; }
.theme-toggle {
    display: inline-flex; align-items: center; justify-content: center; gap: 8px;
    width: 38px; height: 38px; flex: 0 0 auto;
    border-radius: 999px; border: 1px solid rgba(var(--lt-ink, 255,255,255),.14);
    background: rgba(var(--lt-ink, 255,255,255),.05); color: inherit; cursor: pointer;
    transition: background .2s, border-color .2s;
}
.theme-toggle:hover { background: rgba(var(--lt-ink, 255,255,255),.12); }
.theme-toggle .theme-toggle-light { display: none; }
html[data-theme="light"] .theme-toggle .theme-toggle-light { display: inline; }
html[data-theme="light"] .theme-toggle .theme-toggle-dark { display: none; }
.theme-toggle.theme-toggle-wide { width: 100%; height: auto; border-radius: 10px; justify-content: flex-start; padding: 12px 14px; }
</style>
