{{--
    The agreement as a document: logos, title, parties, terms, signature.
    Expects: $body (terms HTML), $candidateName, $positionLabel, $version.
    Optional: $agreement (a signed AspirantFundingAgreement), $signatureSlot (HTML for the unsigned signature line).
--}}
@include('aspirants.funding.agreement._styles')
@php($signed = $agreement ?? null)
<article class="agr-paper" data-agreement-document>
    <header class="agr-head">
        <div class="agr-logo-mlk">
            <img src="{{ asset('images/myleader.png') }}" alt="My Leader Kenya logo">
            <span>My Leader<br>Kenya</span>
        </div>
        @if(config('funding.agreement.show_coat_of_arms'))
            <div class="agr-logo-coa"><img src="{{ asset('images/agreement/kenya-coat-of-arms.png') }}" alt="Coat of Arms of Kenya" data-coat-of-arms></div>
        @else
            <div></div>
        @endif
        <div class="agr-logo-ok">
            <img src="{{ asset('images/agreement/onekitty-logo.svg') }}" alt="OneKitty logo">
            <small>Contributions processed by OneKitty</small>
        </div>
    </header>

    <h2 class="agr-title">Aspirant Code of Conduct and<br>Campaign Funds Undertaking</h2>
    <p class="agr-sub">My Leader Kenya &middot; Version {{ $version }}</p>

    <table class="agr-parties">
        <tr><th>Aspirant</th><td>{{ $candidateName }}</td></tr>
        @if($positionLabel)<tr><th>Position sought</th><td>{{ $positionLabel }}</td></tr>@endif
        <tr><th>Platform</th><td>My Leader Kenya (myleader.co.ke)</td></tr>
        <tr><th>Payment service</th><td>OneKitty</td></tr>
        <tr><th>Date</th><td>{{ ($signed?->signed_at ?? now())->timezone('Africa/Nairobi')->format('j F Y') }}</td></tr>
    </table>

    {!! $body !!}

    <div class="agr-sign">
        <div>
            @if($signed)
                <div class="agr-sign-line">{{ $signed->signed_name }}</div>
            @else
                {!! $signatureSlot ?? '<div class="agr-sign-line empty">Your typed name appears here</div>' !!}
            @endif
            <span class="agr-sign-label">Signature of the Aspirant (typed electronic signature)</span>
        </div>
        <div>
            <div class="agr-sign-line" style="font:600 16px/1.3 system-ui, sans-serif;color:#1f2328">
                {{ $signed ? $signed->signed_at->timezone('Africa/Nairobi')->format('j M Y, H:i').' EAT' : now()->timezone('Africa/Nairobi')->format('j M Y') }}
            </div>
            <span class="agr-sign-label">Date signed</span>
        </div>
    </div>

    @if($signed)
        <div class="agr-stamp"><span aria-hidden="true">✔</span> Signed electronically</div>
        <div class="agr-meta" data-agreement-meta>
            Signed by account: {{ $signed->user?->name ?? 'Deleted account' }}{{ $signed->user ? ' (#'.$signed->user_id.')' : '' }}<br>
            Signed at: {{ $signed->signed_at->toIso8601String() }} &middot; From IP: {{ $signed->ip_address ?? 'unknown' }}<br>
            Document fingerprint (SHA-256): {{ $signed->content_hash }}{{ $signed->isIntact() ? '' : ' (DOES NOT MATCH THE STORED TEXT)' }}
        </div>
    @endif
</article>
