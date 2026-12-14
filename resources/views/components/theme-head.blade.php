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
    window.dispatchEvent(new CustomEvent('mlk:themechange', { detail: { theme: theme } }));
};
// Colours for canvas charts, which CSS cannot reach.
window.mlkChartTheme = function () {
    var light = document.documentElement.getAttribute('data-theme') === 'light';
    return light
        ? { text: '#4a463e', grid: 'rgba(29,27,23,0.08)', axis: 'rgba(29,27,23,0.18)', muted: 'rgba(29,27,23,0.2)', surface: '#fdfcf8' }
        : { text: 'rgba(245,245,240,0.55)', grid: 'rgba(255,255,255,0.04)', axis: 'rgba(255,255,255,0.06)', muted: 'rgba(245,245,240,0.15)', surface: '#161616' };
};
window.mlkToggleTheme = function () {
    window.mlkSetTheme(document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light');
};
</script>
<style>
html[data-theme="light"] {
    color-scheme: light;
    --lt-ink: 29,27,23;
    --lt-paper: 253,252,248;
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
    --lt-bd-050505: #dcd3bf;
    --lt-bd-101010: #dcd3bf;
    --lt-bd-202024: #dcd3bf;
    --lt-bd-26262a: #dcd3bf;
    --lt-bd-27272a: #dcd3bf;
    --lt-bd-29292d: #dcd3bf;
    --lt-bd-303036: #cdc3ac;
    --lt-bd-343a38: #cdc3ac;
    --lt-bd-3f3f46: #cdc3ac;
    --lt-bd-52525b: #cdc3ac;
    --lt-bg-000000: #ece6d8;
    --lt-bg-050505: #ece6d8;
    --lt-bg-052e27: #ecf9f6;
    --lt-bg-064e3b: #ecf9f5;
    --lt-bg-065f46: #ecf9f5;
    --lt-bg-073b2e: #ecf9f5;
    --lt-bg-080808: #ece6d8;
    --lt-bg-090909: #ece6d8;
    --lt-bg-09090b: #ece6d8;
    --lt-bg-090b0b: #ece6d8;
    --lt-bg-0a0a0a: #ece6d8;
    --lt-bg-0b0b0b: #ece6d8;
    --lt-bg-0b0f0d: #fdfcf8;
    --lt-bg-0c0c0c: #ece6d8;
    --lt-bg-0d0d0d: #fdfcf8;
    --lt-bg-0d0d0f: #fdfcf8;
    --lt-bg-0f0f0f: #fdfcf8;
    --lt-bg-0f0f11: #fdfcf8;
    --lt-bg-101010: #fdfcf8;
    --lt-bg-101312: #fdfcf8;
    --lt-bg-111111: #fdfcf8;
    --lt-bg-111113: #fdfcf8;
    --lt-bg-121212: #fdfcf8;
    --lt-bg-141414: #fdfcf8;
    --lt-bg-141416: #fdfcf8;
    --lt-bg-141714: #fdfcf8;
    --lt-bg-141716: #fdfcf8;
    --lt-bg-151515: #fdfcf8;
    --lt-bg-151517: #fdfcf8;
    --lt-bg-151815: #fdfcf8;
    --lt-bg-161616: #fdfcf8;
    --lt-bg-171717: #fdfcf8;
    --lt-bg-17171a: #fdfcf8;
    --lt-bg-171b17: #fdfcf8;
    --lt-bg-181818: #fdfcf8;
    --lt-bg-18181b: #fdfcf8;
    --lt-bg-1a1a1a: #fdfcf8;
    --lt-bg-1b1b1d: #f5f1e8;
    --lt-bg-1c1c1c: #f5f1e8;
    --lt-bg-1d211f: #f5f1e8;
    --lt-bg-1f1f23: #f5f1e8;
    --lt-bg-202020: #f5f1e8;
    --lt-bg-202023: #f5f1e8;
    --lt-bg-202422: #f5f1e8;
    --lt-bg-222222: #f5f1e8;
    --lt-bg-232725: #f5f1e8;
    --lt-bg-242424: #f5f1e8;
    --lt-bg-242427: #f5f1e8;
    --lt-bg-27272a: #f5f1e8;
    --lt-bg-27272b: #f5f1e8;
    --lt-bg-29292d: #f5f1e8;
    --lt-bg-2a1113: #f8edee;
    --lt-bg-3f3f46: #e8e1d1;
    --lt-bg-450a0a: #f9ecec;
    --lt-bg-451a03: #f9f0ec;
    --lt-fg-34d399: #1d8660;
    --lt-fg-4ade80: #198a42;
    --lt-fg-5ee7a8: #158e56;
    --lt-fg-65706c: #5e5a51;
    --lt-fg-6ee7b7: #178c5e;
    --lt-fg-71717a: #5e5a51;
    --lt-fg-86efac: #139040;
    --lt-fg-888888: #5e5a51;
    --lt-fg-8c9691: #4a463e;
    --lt-fg-93c5fd: #034da0;
    --lt-fg-a1a1aa: #4a463e;
    --lt-fg-a7f3d0: #149056;
    --lt-fg-aaaaaa: #4a463e;
    --lt-fg-aeb5b2: #4a463e;
    --lt-fg-bbf7d0: #11923e;
    --lt-fg-bec5c1: #3a3731;
    --lt-fg-d1fae5: #109350;
    --lt-fg-d4d4d8: #3a3731;
    --lt-fg-d8fff0: #00a364;
    --lt-fg-e4e4e7: #1d1b17;
    --lt-fg-f5f5f0: #1d1b17;
    --lt-fg-f5f7f6: #1d1b17;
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
    --lt-fg-ffffff: #1d1b17;
    --lt-fgc-ff7878: 163,0,0;
    --lt-pg-0a0a0a: #ece6d8;
    --lt-pg-111111: #ece6d8;
    --lt-bd-1f1f23: #dcd3bf;
    --lt-bd-29292e: #dcd3bf;
    --lt-bd-2b2b30: #dcd3bf;
    --lt-bg-0b0b0d: #ece6d8;
    --lt-bg-101412: #fdfcf8;
    --lt-bg-1d1d21: #f5f1e8;
    --lt-bg-202024: #f5f1e8;
    --lt-bg-242428: #f5f1e8;
    --lt-fg-7dd3fc: #046da0;
    --lt-fg-8b8b8b: #5e5a51;
    --lt-fg-fde047: #a18802;
    --lt-fg-ff2a2a: #a30000;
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
    --lt-bd-1f1f23: initial;
    --lt-bd-29292e: initial;
    --lt-bd-2b2b30: initial;
    --lt-bg-0b0b0d: initial;
    --lt-bg-101412: initial;
    --lt-bg-1d1d21: initial;
    --lt-bg-202024: initial;
    --lt-bg-242428: initial;
    --lt-fg-7dd3fc: initial;
    --lt-fg-8b8b8b: initial;
    --lt-fg-fde047: initial;
    --lt-fg-ff2a2a: initial;
}

/* Tailwind colours, generated from the classes the views use. Neutrals
   follow the cream palette; pale accent text darkens to stay readable;
   dark tinted panels become pale tints. */
html[data-theme="light"] body.bg-zinc-950, html[data-theme="light"] body { background-color: #ece6d8; }
html[data-theme="light"] .bg-zinc-600,
html[data-theme="light"] .hover\:bg-zinc-600:hover { background-color: #dcd3c1; }
html[data-theme="light"] .bg-emerald-900\/50,
html[data-theme="light"] .bg-emerald-950,
html[data-theme="light"] .bg-emerald-950\/40,
html[data-theme="light"] .bg-emerald-950\/50,
html[data-theme="light"] .bg-emerald-950\/95,
html[data-theme="light"] .hover\:bg-emerald-950:hover { background-color: #e6f6ef; }
html[data-theme="light"] .bg-zinc-700,
html[data-theme="light"] .focus\:bg-gray-700:focus,
html[data-theme="light"] .hover\:bg-gray-700:hover,
html[data-theme="light"] .hover\:bg-zinc-700:hover { background-color: #e8e1d1; }
html[data-theme="light"] .hover\:bg-blue-950:hover { background-color: #e8effc; }
html[data-theme="light"] .bg-zinc-950 { background-color: #ece6d8; }
html[data-theme="light"] .bg-gray-800,
html[data-theme="light"] .bg-zinc-800,
html[data-theme="light"] .hover\:bg-zinc-800:hover { background-color: #f5f1e8; }
html[data-theme="light"] .bg-red-900\/50,
html[data-theme="light"] .bg-red-950,
html[data-theme="light"] .bg-red-950\/40,
html[data-theme="light"] .bg-red-950\/50,
html[data-theme="light"] .hover\:bg-red-950:hover,
html[data-theme="light"] .hover\:bg-red-950\/30:hover { background-color: #fbeceb; }
html[data-theme="light"] .bg-amber-900\/50,
html[data-theme="light"] .bg-amber-950,
html[data-theme="light"] .bg-amber-950\/40,
html[data-theme="light"] .bg-amber-950\/95,
html[data-theme="light"] .hover\:bg-amber-950:hover { background-color: #fbf2df; }
html[data-theme="light"] .bg-gray-900,
html[data-theme="light"] .bg-zinc-850,
html[data-theme="light"] .bg-zinc-855,
html[data-theme="light"] .bg-zinc-900 { background-color: #fdfcf8; }
html[data-theme="light"] .bg-zinc-700\/60,
html[data-theme="light"] .hover\:bg-zinc-700\/70:hover { background-color: rgba(232,225,209,0.75); }
html[data-theme="light"] .bg-zinc-950\/40,
html[data-theme="light"] .bg-zinc-950\/50,
html[data-theme="light"] .bg-zinc-950\/60,
html[data-theme="light"] .bg-zinc-950\/70 { background-color: rgba(236,230,216,0.75); }
html[data-theme="light"] .bg-zinc-800\/70,
html[data-theme="light"] .hover\:bg-zinc-800\/30:hover,
html[data-theme="light"] .hover\:bg-zinc-800\/50:hover,
html[data-theme="light"] .hover\:bg-zinc-800\/60:hover,
html[data-theme="light"] .hover\:bg-zinc-800\/70:hover { background-color: rgba(245,241,232,0.75); }
html[data-theme="light"] .bg-zinc-900\/40,
html[data-theme="light"] .bg-zinc-900\/60 { background-color: rgba(253,252,248,0.75); }
html[data-theme="light"] .border-emerald-800\/50 { border-color: #86d1b0; }
html[data-theme="light"] .border-zinc-600,
html[data-theme="light"] .hover\:border-zinc-600:hover { border-color: #bcb196; }
html[data-theme="light"] .border-gray-700,
html[data-theme="light"] .border-zinc-700,
html[data-theme="light"] .disabled\:border-zinc-700:disabled { border-color: #cdc3ac; }
html[data-theme="light"] .border-zinc-800,
html[data-theme="light"] .divide-zinc-800 > :not([hidden]) ~ :not([hidden]) { border-color: #dcd3bf; }
html[data-theme="light"] .border-amber-800 { border-color: #e3c27a; }
html[data-theme="light"] .border-red-800 { border-color: #eba3a3; }
html[data-theme="light"] .text-sky-300,
html[data-theme="light"] .text-sky-400 { color: #0369a1; }
html[data-theme="light"] .hover\:text-emerald-300:hover,
html[data-theme="light"] .hover\:text-emerald-400:hover,
html[data-theme="light"] .text-emerald-100,
html[data-theme="light"] .text-emerald-100\/80,
html[data-theme="light"] .text-emerald-200,
html[data-theme="light"] .text-emerald-300,
html[data-theme="light"] .text-emerald-300\/80,
html[data-theme="light"] .text-emerald-400 { color: #047857; }
html[data-theme="light"] .text-zinc-100 { color: #1d1b17; }
html[data-theme="light"] .text-blue-300,
html[data-theme="light"] .text-blue-400 { color: #1d4ed8; }
html[data-theme="light"] .hover\:text-zinc-200:hover,
html[data-theme="light"] .text-zinc-200 { color: #2b2924; }
html[data-theme="light"] .hover\:text-zinc-300:hover,
html[data-theme="light"] .text-zinc-300 { color: #3a3731; }
html[data-theme="light"] .text-gray-400,
html[data-theme="light"] .text-zinc-400 { color: #4a463e; }
html[data-theme="light"] .disabled\:text-zinc-500:disabled,
html[data-theme="light"] .focus\:text-gray-500:focus,
html[data-theme="light"] .hover\:text-gray-500:hover,
html[data-theme="light"] .placeholder-zinc-500,
html[data-theme="light"] .placeholder\:text-zinc-500::placeholder,
html[data-theme="light"] .text-gray-500,
html[data-theme="light"] .text-zinc-500 { color: #5e5a51; }
html[data-theme="light"] .placeholder\:text-zinc-600::placeholder,
html[data-theme="light"] .text-zinc-600 { color: #757064; }
html[data-theme="light"] .text-zinc-700 { color: #8a8476; }
html[data-theme="light"] .text-amber-100,
html[data-theme="light"] .text-amber-200,
html[data-theme="light"] .text-amber-300,
html[data-theme="light"] .text-amber-400 { color: #a16207; }
html[data-theme="light"] .hover\:text-red-200:hover,
html[data-theme="light"] .hover\:text-red-300:hover,
html[data-theme="light"] .hover\:text-red-400:hover,
html[data-theme="light"] .text-red-100,
html[data-theme="light"] .text-red-200,
html[data-theme="light"] .text-red-300,
html[data-theme="light"] .text-red-400 { color: #b91c1c; }
html[data-theme="light"] .text-orange-300,
html[data-theme="light"] .text-orange-400 { color: #c2410c; }
html[data-theme="light"] body.text-white, html[data-theme="light"] body.text-zinc-100,
html[data-theme="light"] .text-white,
html[data-theme="light"] .hover\:text-white:hover,
html[data-theme="light"] .group:hover .group-hover\:text-white { color: #1d1b17; }
html[data-theme="light"] :is([class~="bg-emerald-500"],[class~="bg-emerald-600"],[class~="bg-emerald-700"],[class~="bg-emerald-800"],[class~="bg-green-500"],[class~="bg-green-600"],[class~="bg-green-700"],[class~="bg-green-800"],[class~="bg-red-500"],[class~="bg-red-600"],[class~="bg-red-700"],[class~="bg-red-800"],[class~="bg-amber-500"],[class~="bg-amber-600"],[class~="bg-amber-700"],[class~="bg-amber-800"],[class~="bg-yellow-500"],[class~="bg-yellow-600"],[class~="bg-yellow-700"],[class~="bg-yellow-800"],[class~="bg-blue-500"],[class~="bg-blue-600"],[class~="bg-blue-700"],[class~="bg-blue-800"],[class~="bg-sky-500"],[class~="bg-sky-600"],[class~="bg-sky-700"],[class~="bg-sky-800"],[class~="bg-orange-500"],[class~="bg-orange-600"],[class~="bg-orange-700"],[class~="bg-orange-800"],[class~="bg-teal-500"],[class~="bg-teal-600"],[class~="bg-teal-700"],[class~="bg-teal-800"],[class~="bg-cyan-500"],[class~="bg-cyan-600"],[class~="bg-cyan-700"],[class~="bg-cyan-800"],[class~="bg-violet-500"],[class~="bg-violet-600"],[class~="bg-violet-700"],[class~="bg-violet-800"],[class~="bg-purple-500"],[class~="bg-purple-600"],[class~="bg-purple-700"],[class~="bg-purple-800"],[class~="bg-pink-500"],[class~="bg-pink-600"],[class~="bg-pink-700"],[class~="bg-pink-800"],[class~="bg-rose-500"],[class~="bg-rose-600"],[class~="bg-rose-700"],[class~="bg-rose-800"],[class~="bg-indigo-500"],[class~="bg-indigo-600"],[class~="bg-indigo-700"],[class~="bg-indigo-800"],[class~="bg-lime-500"],[class~="bg-lime-600"],[class~="bg-lime-700"],[class~="bg-lime-800"],[class~="bg-fuchsia-500"],[class~="bg-fuchsia-600"],[class~="bg-fuchsia-700"],[class~="bg-fuchsia-800"],[class*="bg-["],[class~="bg-black"]):is(.text-white,.hover\:text-white,[class*="text-emerald-1"],[class*="text-emerald-2"],[class*="text-emerald-3"],[class*="text-green-1"],[class*="text-green-2"],[class*="text-green-3"],[class*="text-red-1"],[class*="text-red-2"],[class*="text-red-3"],[class*="text-amber-1"],[class*="text-amber-2"],[class*="text-amber-3"],[class*="text-yellow-1"],[class*="text-yellow-2"],[class*="text-yellow-3"],[class*="text-blue-1"],[class*="text-blue-2"],[class*="text-blue-3"],[class*="text-sky-1"],[class*="text-sky-2"],[class*="text-sky-3"],[class*="text-orange-1"],[class*="text-orange-2"],[class*="text-orange-3"],[class*="text-teal-1"],[class*="text-teal-2"],[class*="text-teal-3"],[class*="text-cyan-1"],[class*="text-cyan-2"],[class*="text-cyan-3"],[class*="text-violet-1"],[class*="text-violet-2"],[class*="text-violet-3"],[class*="text-purple-1"],[class*="text-purple-2"],[class*="text-purple-3"],[class*="text-pink-1"],[class*="text-pink-2"],[class*="text-pink-3"],[class*="text-rose-1"],[class*="text-rose-2"],[class*="text-rose-3"],[class*="text-indigo-1"],[class*="text-indigo-2"],[class*="text-indigo-3"],[class*="text-lime-1"],[class*="text-lime-2"],[class*="text-lime-3"],[class*="text-fuchsia-1"],[class*="text-fuchsia-2"],[class*="text-fuchsia-3"],[class*="text-zinc-"]),
html[data-theme="light"] :is([class~="bg-emerald-500"],[class~="bg-emerald-600"],[class~="bg-emerald-700"],[class~="bg-emerald-800"],[class~="bg-green-500"],[class~="bg-green-600"],[class~="bg-green-700"],[class~="bg-green-800"],[class~="bg-red-500"],[class~="bg-red-600"],[class~="bg-red-700"],[class~="bg-red-800"],[class~="bg-amber-500"],[class~="bg-amber-600"],[class~="bg-amber-700"],[class~="bg-amber-800"],[class~="bg-yellow-500"],[class~="bg-yellow-600"],[class~="bg-yellow-700"],[class~="bg-yellow-800"],[class~="bg-blue-500"],[class~="bg-blue-600"],[class~="bg-blue-700"],[class~="bg-blue-800"],[class~="bg-sky-500"],[class~="bg-sky-600"],[class~="bg-sky-700"],[class~="bg-sky-800"],[class~="bg-orange-500"],[class~="bg-orange-600"],[class~="bg-orange-700"],[class~="bg-orange-800"],[class~="bg-teal-500"],[class~="bg-teal-600"],[class~="bg-teal-700"],[class~="bg-teal-800"],[class~="bg-cyan-500"],[class~="bg-cyan-600"],[class~="bg-cyan-700"],[class~="bg-cyan-800"],[class~="bg-violet-500"],[class~="bg-violet-600"],[class~="bg-violet-700"],[class~="bg-violet-800"],[class~="bg-purple-500"],[class~="bg-purple-600"],[class~="bg-purple-700"],[class~="bg-purple-800"],[class~="bg-pink-500"],[class~="bg-pink-600"],[class~="bg-pink-700"],[class~="bg-pink-800"],[class~="bg-rose-500"],[class~="bg-rose-600"],[class~="bg-rose-700"],[class~="bg-rose-800"],[class~="bg-indigo-500"],[class~="bg-indigo-600"],[class~="bg-indigo-700"],[class~="bg-indigo-800"],[class~="bg-lime-500"],[class~="bg-lime-600"],[class~="bg-lime-700"],[class~="bg-lime-800"],[class~="bg-fuchsia-500"],[class~="bg-fuchsia-600"],[class~="bg-fuchsia-700"],[class~="bg-fuchsia-800"],[class*="bg-["],[class~="bg-black"]) :is(.text-white,.hover\:text-white,[class*="text-emerald-1"],[class*="text-emerald-2"],[class*="text-emerald-3"],[class*="text-green-1"],[class*="text-green-2"],[class*="text-green-3"],[class*="text-red-1"],[class*="text-red-2"],[class*="text-red-3"],[class*="text-amber-1"],[class*="text-amber-2"],[class*="text-amber-3"],[class*="text-yellow-1"],[class*="text-yellow-2"],[class*="text-yellow-3"],[class*="text-blue-1"],[class*="text-blue-2"],[class*="text-blue-3"],[class*="text-sky-1"],[class*="text-sky-2"],[class*="text-sky-3"],[class*="text-orange-1"],[class*="text-orange-2"],[class*="text-orange-3"],[class*="text-teal-1"],[class*="text-teal-2"],[class*="text-teal-3"],[class*="text-cyan-1"],[class*="text-cyan-2"],[class*="text-cyan-3"],[class*="text-violet-1"],[class*="text-violet-2"],[class*="text-violet-3"],[class*="text-purple-1"],[class*="text-purple-2"],[class*="text-purple-3"],[class*="text-pink-1"],[class*="text-pink-2"],[class*="text-pink-3"],[class*="text-rose-1"],[class*="text-rose-2"],[class*="text-rose-3"],[class*="text-indigo-1"],[class*="text-indigo-2"],[class*="text-indigo-3"],[class*="text-lime-1"],[class*="text-lime-2"],[class*="text-lime-3"],[class*="text-fuchsia-1"],[class*="text-fuchsia-2"],[class*="text-fuchsia-3"],[class*="text-zinc-"]),
html[data-theme="light"] .theme-dark .text-white { color: #ffffff; }
html[data-theme="light"] :is([class~="hover:bg-emerald-500"],[class~="hover:bg-emerald-600"],[class~="hover:bg-emerald-700"],[class~="hover:bg-emerald-800"],[class~="hover:bg-green-500"],[class~="hover:bg-green-600"],[class~="hover:bg-green-700"],[class~="hover:bg-green-800"],[class~="hover:bg-red-500"],[class~="hover:bg-red-600"],[class~="hover:bg-red-700"],[class~="hover:bg-red-800"],[class~="hover:bg-amber-500"],[class~="hover:bg-amber-600"],[class~="hover:bg-amber-700"],[class~="hover:bg-amber-800"],[class~="hover:bg-yellow-500"],[class~="hover:bg-yellow-600"],[class~="hover:bg-yellow-700"],[class~="hover:bg-yellow-800"],[class~="hover:bg-blue-500"],[class~="hover:bg-blue-600"],[class~="hover:bg-blue-700"],[class~="hover:bg-blue-800"],[class~="hover:bg-sky-500"],[class~="hover:bg-sky-600"],[class~="hover:bg-sky-700"],[class~="hover:bg-sky-800"],[class~="hover:bg-orange-500"],[class~="hover:bg-orange-600"],[class~="hover:bg-orange-700"],[class~="hover:bg-orange-800"],[class~="hover:bg-teal-500"],[class~="hover:bg-teal-600"],[class~="hover:bg-teal-700"],[class~="hover:bg-teal-800"],[class~="hover:bg-cyan-500"],[class~="hover:bg-cyan-600"],[class~="hover:bg-cyan-700"],[class~="hover:bg-cyan-800"],[class~="hover:bg-violet-500"],[class~="hover:bg-violet-600"],[class~="hover:bg-violet-700"],[class~="hover:bg-violet-800"],[class~="hover:bg-purple-500"],[class~="hover:bg-purple-600"],[class~="hover:bg-purple-700"],[class~="hover:bg-purple-800"],[class~="hover:bg-pink-500"],[class~="hover:bg-pink-600"],[class~="hover:bg-pink-700"],[class~="hover:bg-pink-800"],[class~="hover:bg-rose-500"],[class~="hover:bg-rose-600"],[class~="hover:bg-rose-700"],[class~="hover:bg-rose-800"],[class~="hover:bg-indigo-500"],[class~="hover:bg-indigo-600"],[class~="hover:bg-indigo-700"],[class~="hover:bg-indigo-800"],[class~="hover:bg-lime-500"],[class~="hover:bg-lime-600"],[class~="hover:bg-lime-700"],[class~="hover:bg-lime-800"],[class~="hover:bg-fuchsia-500"],[class~="hover:bg-fuchsia-600"],[class~="hover:bg-fuchsia-700"],[class~="hover:bg-fuchsia-800"]):hover:is(.hover\:text-white,.text-white) { color: #ffffff; }

/* Form controls and the toggle */
html[data-theme="light"] input::placeholder,
html[data-theme="light"] textarea::placeholder { color: #8a8a93; }
html[data-theme="light"] select option { background: #fdfcf8; color: #18181b; }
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
