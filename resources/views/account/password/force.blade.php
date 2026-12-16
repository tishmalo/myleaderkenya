@extends('layouts.landing')
@section('title', 'Change Your Password - My Leader Kenya')

@push('styles')
<style>
.pw-shell{min-height:calc(100vh - 80px);display:grid;place-items:center;background:var(--lt-bg-09090b, #09090b);color:var(--lt-fg-ffffff, #fff);padding:32px 16px}
.pw-card{width:100%;max-width:480px;border:1px solid var(--lt-bd-27272a, #27272a);border-radius:18px;background:var(--lt-bg-111113, #111113);padding:clamp(22px,4vw,36px)}
.pw-icon{display:grid;width:52px;height:52px;place-items:center;border-radius:14px;background:var(--lt-bg-073b2e, #073b2e);color:var(--lt-fg-34d399, #34d399);font-size:20px}
.pw-kicker{margin-top:18px;color:var(--lt-fg-34d399, #34d399);font-size:11px;font-weight:900;letter-spacing:.2em;text-transform:uppercase}
.pw-title{margin:6px 0 8px;font-size:clamp(24px,3vw,30px);font-weight:800}
.pw-copy{color:var(--lt-fg-a1a1aa, #a1a1aa);font-size:14px;line-height:1.55}
.pw-alert{margin-top:18px;border:1px solid #92400e;border-radius:12px;background:var(--lt-bg-451a03, #451a03);padding:12px 14px;color:var(--lt-fg-fde68a, #fde68a);font-size:14px}
.pw-field{margin-top:18px}
.pw-field label{display:block;margin-bottom:8px;color:var(--lt-fg-d4d4d8, #d4d4d8);font-size:13px;font-weight:800}
.pw-field input{width:100%;min-height:48px;border:1px solid var(--lt-bd-3f3f46, #3f3f46);border-radius:12px;background:var(--lt-bg-17171a, #17171a);padding:0 14px;color:var(--lt-fg-ffffff, #fff)}
.pw-error{margin-top:6px;color:var(--lt-fg-f87171, #f87171);font-size:12px}
.pw-submit{width:100%;min-height:50px;margin-top:24px;border:0;border-radius:12px;background:#059669;color:#fff;font-weight:900;cursor:pointer}
.pw-submit:hover{background:#047857}
.pw-logout{margin-top:14px;text-align:center}
.pw-logout button{border:0;background:none;color:var(--lt-fg-a1a1aa, #a1a1aa);font-size:13px;text-decoration:underline;cursor:pointer}
</style>
@endpush

@section('content')
<section class="pw-shell">
    <div class="pw-card">
        <div class="pw-icon"><i class="fas fa-key"></i></div>
        <div class="pw-kicker">Account security</div>
        <h1 class="pw-title">Change your password</h1>
        <p class="pw-copy">
            Welcome, {{ $user->name }}. Your account was set up by the My Leader Kenya team.
            Choose your own password before you continue to your dashboard.
        </p>

        @if($errors->any())
            <div class="pw-alert">Please correct the highlighted details.</div>
        @endif

        <form method="POST" action="{{ route('account.password.force.update') }}">
            @csrf
            @method('PUT')
            <div class="pw-field">
                <label for="force-password">New password</label>
                <input id="force-password" type="password" name="password" required autocomplete="new-password" autofocus>
                @error('password')<div class="pw-error">{{ $message }}</div>@enderror
            </div>
            <div class="pw-field">
                <label for="force-password-confirmation">Confirm new password</label>
                <input id="force-password-confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
            </div>
            <button type="submit" class="pw-submit">Save Password and Continue</button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="pw-logout">
            @csrf
            <button type="submit">Log out</button>
        </form>
    </div>
</section>
@endsection
