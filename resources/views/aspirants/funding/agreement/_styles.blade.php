{{-- Paper look for the agreement: white page and dark ink in every theme, as it prints. --}}
@once
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@600&family=Source+Serif+4:opsz,wght@8..60,400;8..60,600;8..60,700&display=swap">
<style>
.agr-paper { background:#fff; color:#1f2328; border-radius:6px; padding:40px 48px; font:15px/1.65 'Source Serif 4', Georgia, serif; box-shadow:0 18px 50px rgba(0,0,0,.25); }
.agr-paper * { color:inherit; }
.agr-head { display:grid; grid-template-columns:1fr auto 1fr; align-items:center; gap:18px; padding-bottom:18px; border-bottom:3px double #006600; }
.agr-head img { display:block; object-fit:contain; }
.agr-logo-mlk { justify-self:start; display:flex; align-items:center; gap:10px; }
.agr-logo-mlk img { width:58px; height:58px; }
.agr-logo-mlk span { font:700 15px/1.15 'Source Serif 4', Georgia, serif; letter-spacing:.04em; text-transform:uppercase; }
.agr-logo-coa img { width:92px; height:auto; }
.agr-logo-ok { justify-self:end; text-align:right; }
.agr-logo-ok img { width:132px; height:auto; margin-left:auto; }
.agr-logo-ok small { display:block; margin-top:4px; font:11px/1.3 system-ui, sans-serif; color:#57606a; }
.agr-paper .agr-title { margin:22px 0 4px; text-align:center; font:700 22px/1.25 'Source Serif 4', Georgia, serif; letter-spacing:.02em; text-transform:uppercase; }
.agr-sub { text-align:center; margin:0 0 20px; font:13px/1.4 system-ui, sans-serif; color:#57606a; }
.agr-parties { width:100%; border-collapse:collapse; margin:0 0 18px; font:14px/1.45 system-ui, sans-serif; }
.agr-parties th { width:34%; text-align:left; font-weight:600; color:#57606a; padding:6px 10px 6px 0; vertical-align:top; }
.agr-parties td { padding:6px 0; border-bottom:1px solid #e5e7eb; }
.agr-paper .agr-section h3 { margin:18px 0 6px; font:700 16px/1.3 'Source Serif 4', Georgia, serif; color:#004d00; }
.agr-section p, .agr-section ol { margin:0; }
.agr-paper .agr-section ol { padding-left:24px; list-style:decimal outside; }
.agr-paper .agr-section li { margin:4px 0; display:list-item; }
.agr-sign { display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-top:28px; padding-top:18px; border-top:1px solid #d0d7de; font:13px/1.4 system-ui, sans-serif; }
.agr-sign-line { min-height:54px; border-bottom:1px solid #1f2328; display:flex; align-items:flex-end; padding-bottom:4px; font:600 30px/1 'Dancing Script', cursive; color:#0b3d91; }
.agr-sign-line.empty { color:#8c959f; font:italic 14px/1.4 system-ui, sans-serif; }
.agr-sign label, .agr-sign .agr-sign-label { display:block; margin-top:6px; color:#57606a; }
.agr-meta { margin-top:20px; padding:12px 14px; border-radius:6px; background:#f6f8fa; font:12px/1.55 ui-monospace, SFMono-Regular, Menlo, monospace; color:#424a53; word-break:break-all; }
.agr-stamp { display:inline-flex; align-items:center; gap:6px; margin-top:10px; padding:4px 10px; border:2px solid #1a7f37; border-radius:999px; color:#1a7f37; font:700 12px/1 system-ui, sans-serif; letter-spacing:.06em; text-transform:uppercase; }
@media (max-width: 640px) {
    .agr-paper { padding:24px 18px; font-size:14px; }
    .agr-head { grid-template-columns:1fr 1fr; }
    .agr-logo-coa { grid-column:1 / -1; grid-row:1; justify-self:center; }
    .agr-logo-mlk span { display:none; }
    .agr-sign { grid-template-columns:1fr; }
}
@media print {
    .agr-paper { box-shadow:none; padding:0; border-radius:0; }
}
</style>
@endonce
