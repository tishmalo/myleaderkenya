<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Funds Undertaking – {{ $agreement->candidate?->name ?? 'Aspirant' }}</title>
    <style>
        body { margin:0; background:#e7e5df; font-family:system-ui, sans-serif; }
        .agr-toolbar { max-width:860px; margin:0 auto; padding:18px 16px; display:flex; flex-wrap:wrap; gap:10px; justify-content:space-between; align-items:center; }
        .agr-toolbar a, .agr-toolbar button { display:inline-flex; align-items:center; gap:6px; padding:10px 16px; border-radius:10px; border:1px solid #c9c4b8; background:#fff; color:#1f2328; font:600 14px system-ui, sans-serif; text-decoration:none; cursor:pointer; }
        .agr-toolbar button { background:#006600; border-color:#006600; color:#fff; }
        .agr-wrap { max-width:860px; margin:0 auto 48px; padding:0 16px; }
        @media print { body { background:#fff; } .agr-toolbar { display:none; } .agr-wrap { margin:0; padding:0; max-width:none; } }
    </style>
</head>
<body>
    <div class="agr-toolbar">
        <a href="{{ $backUrl }}">&larr; Back</a>
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
    </div>
    <main class="agr-wrap">
        @include('aspirants.funding.agreement._document', [
            'body' => $agreement->body,
            'candidateName' => $agreement->candidate?->name ?? 'Aspirant',
            'positionLabel' => $agreement->candidate?->position?->name,
            'version' => $agreement->version,
            'agreement' => $agreement,
        ])
    </main>
</body>
</html>
