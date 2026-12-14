@extends('layouts.landing')

@section('content')
@php $money = fn ($v) => 'KES '.number_format((float) $v, 2); @endphp

@include('aspirants.funding._styles')

<div class="flag-stripe"></div>
@include('components.frontend-nav')

<div class="fs-hero">
    <div class="fs-hero-inner">
        <div>
            <div class="fs-eyebrow"><i class="fas fa-hand-holding-heart"></i> My account</div>
            <h1>My contributions</h1>
            <p>{{ $money($totalGiven) }} given to aspirants. Open a contribution to see how it was used.</p>
        </div>
    </div>
</div>

<div class="fs-shell single">
    <div class="fs-card">
        @if($contributions->isEmpty())
            <p class="fs-muted">You have not contributed to an aspirant yet. Look for the <strong>Support</strong> button on an aspirant's profile.</p>
            <p><a href="{{ route('aspirants.public') }}" style="color:var(--lt-fg-34d399, #34d399)">Browse aspirants</a></p>
        @else
            <table class="fs-table">
                <thead><tr><th>Aspirant</th><th>Date</th><th class="num">Amount</th><th class="num">Used</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach($contributions as $contribution)
                        <tr>
                            <td>
                                @if($contribution->candidate)
                                    <a href="{{ route('aspirants.support', $contribution->candidate) }}" style="color:inherit">{{ $contribution->candidate->name }}</a>
                                @endif
                            </td>
                            <td>{{ $contribution->created_at->format('d M Y') }}</td>
                            <td class="num">{{ $money($contribution->amount) }}</td>
                            <td class="num">{{ $contribution->isPaid() ? $money($contribution->spent_amount ?? 0) : '—' }}</td>
                            <td><span class="fs-pill {{ $contribution->status }}">{{ $contribution->status }}</span></td>
                            <td class="num"><a href="{{ route('contributions.track', $contribution->tracking_token) }}" style="color:var(--lt-fg-34d399, #34d399)">Track</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
