{{-- Adopting an aspirant (sponsoring their campaign tools) lives on the
     support page, not in the Claim Profile form. --}}
<div class="fs-card fs-adopt" data-adopt-aspirant>
    <h2><i class="fas fa-hand-holding-heart"></i> Adopt {{ $candidate->name }}</h2>
    <p class="fs-muted">Sponsor campaign tools for {{ $candidate->name }}, such as bulk SMS, instead of sending money.</p>
    <a href="{{ route('aspirants.register', ['candidate_id' => $candidate->id, 'submission_mode' => 'adoption']) }}"
       class="fs-adopt-button" data-aspirant-register-popup data-aspirant-register-title="Adopt An Aspirant">
        <i class="fas fa-hand-holding-heart"></i> Adopt this aspirant
    </a>
</div>
