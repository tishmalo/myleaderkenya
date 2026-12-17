@extends('layouts.landing')

@section('title', 'Kenya Aspirants and Candidates for 2027 General Election')
@section('meta_description', 'Find the Kenya 2027 Aspirants and Candidates for General Elections, Campaign Tools, Databases, Political Parties and Voters in all Counties')

@section('content')
@push('styles')
    @vite('resources/css/views/landing.css')
@endpush


<!-- ÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚Â
     AUTH MODAL
ÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚Â -->
<div class="auth-modal-backdrop" id="authModal" onclick="handleBackdropClick(event)">
    <div class="auth-modal" role="dialog" aria-modal="true" aria-label="Login or Register">
        <div class="auth-modal-stripe"></div>
        <button class="auth-modal-close" onclick="closeModal()" aria-label="Close">&times;</button>

        <div class="auth-modal-inner">

            <!-- Left brand panel -->
            <div class="auth-panel-left">
                <div class="auth-panel-logo">
                    <img src="{{ asset('images/mlkfav.png') }}" alt="My Leader Kenya">
                </div>
                <div class="auth-panel-title">MY LEADER KENYA</div>
                <p class="auth-panel-sub">Kenya's youth voter movement.<br>Register. Vote. Lead.</p>
                <div class="auth-panel-flags">
                    <div class="auth-flag-bar" style="background:var(--kenya-green)"></div>
                    <div class="auth-flag-bar" style="background:var(--kenya-black);border:1px solid rgba(var(--lt-ink, 255,255,255),calc(0.1 * var(--lt-line, 1)))"></div>
                    <div class="auth-flag-bar" style="background:var(--kenya-red)"></div>
                </div>
            </div>

            <!-- Right forms panel -->
            <div class="auth-panel-right">

                <div class="auth-tabs">
                    <button class="auth-tab active" id="tab-login"    onclick="switchTab('login')">Login</button>
                    <!-- <button class="auth-tab"         id="tab-register" onclick="switchTab('register')">Join Now</button> -->
                </div>

                @if ($errors->any())
                <div class="auth-errors">
                    <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
                @endif

                <!-- ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ LOGIN ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ -->
                <div class="auth-form-panel active" id="panel-login">
                    <form action="{{ route('login') }}" method="POST">
                        @csrf
                        <input type="hidden" name="_form_type" value="login">

                        <div class="auth-field">
                            <label>Email Address</label>
                            <div class="auth-field-wrap">
                                <input type="email" name="email" placeholder="admin@nikokadi.top"
                                       value="{{ old('email') }}" required autocomplete="username" autofocus>
                                <span class="auth-field-icon"><i class="fas fa-envelope"></i></span>
                            </div>
                        </div>

                        <div class="auth-field">
                            <label>Password</label>
                            <div class="auth-field-wrap">
                                <input type="password" id="modal-login-pwd" name="password"
                                       placeholder="&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;" required autocomplete="current-password">
                                <span class="auth-field-icon"><i class="fas fa-lock"></i></span>
                                <button type="button" class="auth-pwd-toggle"
                                        onclick="togglePwd('modal-login-pwd',this)" aria-label="Toggle password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        @if (Route::has('password.request'))
                            <div class="auth-forgot-link">
                                <a href="{{ route('password.request') }}">Forgot your password?</a>
                            </div>
                        @endif

                        <button type="submit" class="auth-submit">
                            <i class="fas fa-sign-in-alt"></i> Login to My Account
                        </button>
                    </form>
                    <div class="auth-bottom-link">
                        Don't have an account? <button onclick="switchTab('register')">Register now &rarr;</button>
                    </div>
                </div>

                <!-- ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ REGISTER ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ -->
                <div class="auth-form-panel" id="panel-register">
                    <form action="{{ route('register') }}" method="POST">
                        @csrf
                        <input type="hidden" name="_form_type" value="register">

                        <div class="auth-field">
                            <label>Full Name <span style="color:var(--kenya-red)">*</span></label>
                            <div class="auth-field-wrap"><input type="text" name="name" placeholder="John Doe" value="{{ old('name') }}" required autocomplete="name"><span class="auth-field-icon"><i class="fas fa-user"></i></span></div>
                        </div>
                        <div class="auth-grid-2">
                            <div class="auth-field"><label>Phone <span style="color:var(--kenya-red)">*</span></label><div class="auth-field-wrap"><input type="tel" name="phone" placeholder="07XX XXX XXX" value="{{ old('phone') }}" required autocomplete="tel"><span class="auth-field-icon"><i class="fas fa-phone"></i></span></div></div>
                            <div class="auth-field"><label>Email <span style="color:var(--kenya-red)">*</span></label><div class="auth-field-wrap"><input type="email" id="modal-reg-email" name="email" placeholder="john@email.com" value="{{ old('email') }}" required autocomplete="email"><span class="auth-field-icon"><i class="fas fa-envelope"></i></span></div><div class="pwd-strength-label" id="modal-email-status" aria-live="polite"></div></div>
                        </div>
                        <div class="auth-divider">Password</div>

                        <div class="auth-grid-2">
                            <div class="auth-field">
                                <label>Password <span style="color:var(--kenya-red)">*</span></label>
                                <div class="auth-field-wrap">
                                    <input type="password" id="modal-reg-pwd" name="password"
                                           placeholder="&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;" required autocomplete="new-password"
                                           oninput="modalPwdStrength(this.value)">
                                    <span class="auth-field-icon"><i class="fas fa-lock"></i></span>
                                    <button type="button" class="auth-pwd-toggle"
                                            onclick="togglePwd('modal-reg-pwd',this)" aria-label="Toggle password">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="pwd-strength-bar"><div class="pwd-strength-fill" id="modal-pwd-fill"></div></div>
                                <div class="pwd-strength-label" id="modal-pwd-label"></div>
                            </div>
                            <div class="auth-field">
                                <label>Confirm Password <span style="color:var(--kenya-red)">*</span></label>
                                <div class="auth-field-wrap">
                                    <input type="password" id="modal-reg-pwd2" name="password_confirmation" oninput="checkModalPasswordMatch()"
                                           placeholder="&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;" required autocomplete="new-password">
                                    <span class="auth-field-icon"><i class="fas fa-lock"></i></span>
                                    <button type="button" class="auth-pwd-toggle"
                                            onclick="togglePwd('modal-reg-pwd2',this)" aria-label="Toggle password">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div><div class="pwd-strength-label" id="modal-pwd-match" aria-live="polite"></div>
                            </div>
                        </div>

                        <button type="submit" class="auth-submit">
                            <i class="fas fa-user-plus"></i> Create My Account
                        </button>
                    </form>
                    <div class="auth-bottom-link">
                        Already have an account? <button onclick="switchTab('login')">Login here &rarr;</button>
                    </div>
                </div>

            </div><!-- /auth-panel-right -->
        </div><!-- /auth-modal-inner -->
    </div><!-- /auth-modal -->
</div><!-- /backdrop -->


<!-- ÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚Â
     PAGE
ÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚ÂÃƒÂ¢Ã¢â‚¬Â¢Ã‚Â -->
<div>
    <div class="flag-stripe"></div>

    @include('components.frontend-nav')

    @if(session('warning'))
        <div class="ct-flash"><div>{{ session('warning') }}</div></div>
    @endif

    @if(session('success'))
    <div class="ct-flash">
        <div>{{ session('success') }}</div>
    </div>
    @endif


    <!-- HERO -->
@inject('heroBannerService', 'App\Services\Admin\HeroBannerService')
<section class="hero">
    <div id="hero-slider">
        {{-- Pictures managed under Public Content → Home Banners; the built-in ones until an admin adds some. --}}
        @foreach($heroBannerService->slides() as $slide)
            @if($loop->first)
                <div class="hero-slide active" style="background-image: url('{{ $slide['url'] }}')" @if($slide['alt']) role="img" aria-label="{{ $slide['alt'] }}" @endif></div>
            @else
                <div class="hero-slide" data-bg="{{ $slide['url'] }}" @if($slide['alt']) role="img" aria-label="{{ $slide['alt'] }}" @endif></div>
            @endif
        @endforeach
    </div>

    <div class="hero-overlay"></div>
    <div class="hero-orb-1"></div>
    <div class="hero-orb-2"></div>
    <div class="hero-orb-3"></div>
    <div class="hero-orb-4"></div>
    <div class="hero-bg-texture"></div>
    <div class="hero-bg-vignette"></div>
    <div class="hero-flag-deco">
        <div class="f1"></div>
        <div class="f2"></div>
        <div class="f3"></div>
    </div>

    <div class="hero-inner">
        <div class="hero-copy">
            <h1 class="hero-headline">
                <span class="line-2 typing-headline" aria-label="2027 Kenya Candidates">
                    <span class="typing-line typing-line-one">2027 Kenya</span>
                    <span class="typing-line typing-line-two">Candidates</span>
                </span>
            </h1>

            <p class="hero-sub">
                Your future. Your voice. Your vote.<br>
                Meet the leaders shaping Kenya's next chapter.
            </p>
            <div class="hero-actions">
                <a href="https://play.google.com/store/apps/details?id=com.mlk.tukokadi"
                   target="_blank" rel="noopener noreferrer" class="btn-hero-primary">
                    <i class="fas fa-mobile-alt"></i> Download App
                    <i class="fas fa-external-link-alt" style="font-size:11px;opacity:0.7"></i>
                </a>
                <a href="{{ route('campaign-tools.public') }}" class="btn-hero-secondary">
                    <i class="fas fa-bullhorn"></i> Campaign Tools
                </a>
            </div>
        </div>

        <div class="hero-media">
            <div class="hero-promo">
                @include('components.video-rail', [
                    'videos' => [['id' => 'SNAMMJbnSFo', 'title' => 'My Leader Kenya']],
                    'railSticky' => false,
                ])
            </div>
        </div>

        <div class="hero-card">
            <div class="hero-card-header">
                <div class="hc-dot" style="background:var(--kenya-red)"></div>
                <div class="hc-dot" style="background:rgba(var(--lt-ink, 255,255,255),calc(0.15 * var(--lt-tint, 1)))"></div>
                <div class="hc-dot" style="background:var(--kenya-green)"></div>
            </div>
            <div class="hero-card-banner">
                <div class="aspirant-carousel" data-aspirant-carousel data-endpoint="{{ route('landing.featured-aspirants') }}?per_page=20" data-all-aspirants-url="{{ route('aspirants.public') }}">
                    <div class="aspirant-carousel-empty" data-aspirant-empty>
                        <div>
                            <div class="banner-icon"><i class="fas fa-vote-yea"></i></div>
                            <div class="banner-tagline">Loading featured aspirants</div>
                            <div class="tri-underline"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="hero-card-body">
                <div class="hc-title">Latest News Updates</div>
                @if(($latestBlogs ?? collect())->isNotEmpty())
                    <div class="latest-blog-list">
                        @foreach($latestBlogs as $blog)
                            <a href="{{ route('news.public.show', $blog->slug) }}"
                               class="latest-blog-item{{ $blog->featured_image ? ' has-image' : '' }}">
                                @if($blog->featured_image)
                                    <span class="latest-blog-image">
                                        <img src="{{ Storage::url($blog->featured_image) }}"
                                             alt="{{ $blog->title }}"
                                             loading="lazy"
                                             decoding="async">
                                    </span>
                                @endif
                                <span class="latest-blog-content">
                                    <span class="latest-blog-date">{{ optional($blog->published_at)->format('M d, Y') ?? $blog->created_at->format('M d, Y') }}</span>
                                    <span class="latest-blog-title">{{ $blog->title }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="reason-desc">Latest news updates will appear here once published.</div>
                @endif
                <a href="{{ route('news.public') }}" class="latest-blog-more">
                    More News <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

        <div class="hero-divider">
            <span class="hero-divider-text">MY LEADER KENYA &bull; 2027 AGENDA &bull; CANDIDATES &bull; KENYA</span>
        </div>
    </div>

    <div class="slider-dots" id="slider-dots"></div>
</section>

    <div class="section-stripe" style="background:linear-gradient(90deg, var(--kenya-red) 0% 33.3%, var(--lt-bg-111111, #111) 33.3% 66.6%, var(--kenya-green) 66.6% 100%)"></div>

    <!-- FEATURED ASPIRANTS -->
    <section class="featured-aspirants-section">
        <div class="section-inner">
            <div class="section-header">
                <div class="section-label">Featured Aspirants</div>
                <h2 class="section-title">Aspirants From President to MCA</h2>
            </div>

            @php
                $aspirantGroups = collect($homepageAspirantGroups ?? []);
                $hasAspirants = $aspirantGroups->sum(fn ($group) => $group['candidates']->count()) > 0;
            @endphp

            @if($hasAspirants)
                <div class="aspirants-position-stack">
                    @foreach($aspirantGroups as $group)
                        <div class="aspirants-position-block">
                            <div class="aspirants-position-head">
                                <div class="aspirants-position-title">{{ $group['label'] }}</div>
                                <a href="{{ \App\Support\AspirantUrl::for(['position' => $group['position']]) }}" class="aspirants-view-more">
                                    View more <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                            @if($group['candidates']->isNotEmpty())
                                <div class="aspirants-card-grid">
                                    @foreach($group['candidates'] as $candidate)
                                        @php
                                            $party = $candidate->politicalParty->abbreviation ?? $candidate->politicalParty->name ?? 'Independent';
                                            $area = $candidate->display_area ?? 'Kenya';
                                            $position = $candidate->position->name ?? $group['label'];
                                        @endphp
                                        <a href="{{ route('aspirants.show', $candidate) }}" class="aspirant-mini-card">
                                            <span class="aspirant-mini-photo" aria-hidden="true">
                                                @if($candidate->profile_picture)
                                                    <img src="{{ Storage::url($candidate->profile_picture) }}" alt="" loading="lazy" decoding="async">
                                                @else
                                                    <span>{{ strtoupper(substr($candidate->name, 0, 1)) }}</span>
                                                @endif
                                            </span>
                                            <span class="aspirant-mini-body">
                                                <span class="aspirant-mini-name">{{ $candidate->name }}</span>
                                                <span class="aspirant-mini-meta">{{ $position }}, {{ $area }}</span>
                                                <span class="aspirant-mini-footer">
                                                    <span class="aspirant-mini-party">{{ $party }}</span>
                                                    @if($candidate->featured)
                                                        <span class="aspirant-mini-badge">Featured</span>
                                                    @endif
                                                </span>
                                            </span>
                                        </a>
                                    @endforeach
                                </div>
                            @else
                                <div class="aspirants-empty">No {{ strtolower($group['label']) }} aspirants yet.</div>
                            @endif
                        </div>
                    @endforeach

                    @php
                        $latestAspirants = collect($latestHomepageAspirants ?? []);
                    @endphp
                    @if($latestAspirants->isNotEmpty())
                        <div class="aspirants-position-block">
                            <div class="aspirants-position-head">
                                <div class="aspirants-position-title">Latest Aspirants</div>
                                <a href="{{ route('aspirants.public', ['latest' => 1]) }}" class="aspirants-view-more">
                                    View more <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                            <div class="aspirants-card-grid">
                                @foreach($latestAspirants as $candidate)
                                    @php
                                        $party = $candidate->politicalParty->abbreviation ?? $candidate->politicalParty->name ?? 'Independent';
                                        $area = $candidate->display_area ?? 'Kenya';
                                        $position = $candidate->position->name ?? 'Aspirant';
                                    @endphp
                                    <a href="{{ route('aspirants.show', $candidate) }}" class="aspirant-mini-card">
                                        <span class="aspirant-mini-photo" aria-hidden="true">
                                            @if($candidate->profile_picture)
                                                <img src="{{ Storage::url($candidate->profile_picture) }}" alt="" loading="lazy" decoding="async">
                                            @else
                                                <span>{{ strtoupper(substr($candidate->name, 0, 1)) }}</span>
                                            @endif
                                        </span>
                                        <span class="aspirant-mini-body">
                                            <span class="aspirant-mini-name">{{ $candidate->name }}</span>
                                            <span class="aspirant-mini-meta">{{ $position }}, {{ $area }}</span>
                                            <span class="aspirant-mini-footer">
                                                <span class="aspirant-mini-party">{{ $party }}</span>
                                                @if($candidate->featured)<span class="aspirant-mini-badge">Featured</span>@endif
                                            </span>
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @else
                <div class="aspirants-empty">No aspirants are available yet.</div>
            @endif
        </div>
    </section>

    <div class="section-stripe"></div>

    <!-- ANALYTICS -->
    <section id="analytics" class="analytics-section">
        <div class="section-inner">
            <div class="section-header">
                <div class="section-label">Real-Time Data</div>
                <h2 class="section-title">Live Registration Statistics</h2>
                <p class="section-sub">Real-time data showing how young Kenyans are taking charge of their future.</p>
            </div>

            <div class="stats-grid">
                <div class="stat-card green">
                    <div class="stat-num" id="live-confirmed-voters">{{ number_format($voterStats['confirmedVoters'] ?? 0) }}</div>
                    <div class="stat-label">Confirmed Voters</div>
                    <div class="stat-meta">Avg age: <span id="live-avg-age">{{ $voterStats['avgAge'] ?? '—' }}</span></div>
                    <div class="live-badge"><span class="live-dot" style="background:#00A86B"></span><span class="live-text">Live</span></div>
                </div>
                <div class="stat-card white">
                    <div class="stat-num" id="live-total-users">{{ number_format($totalUsers ?? 0) }}</div>
                    <div class="stat-label">My Leader Kenya Members</div>
                    <div class="stat-meta">&nbsp;</div>
                    <div class="live-badge"><span class="live-dot" style="background:#00A86B"></span><span class="live-text">Live</span></div>
                </div>
                <div class="stat-card red">
                    <div class="stat-num" id="live-total-messages">{{ number_format($totalMessages ?? 0) }}</div>
                    <div class="stat-label">Community Messages</div>
                    <div class="stat-meta">&nbsp;</div>
                    <div class="live-badge"><span class="live-dot" style="background:#ff5555"></span><span class="live-text">Live</span></div>
                </div>
                <div class="stat-card pink">
                    <div class="stat-num" id="live-stations">{{ number_format($stationsCount ?? 0) }}</div>
                    <div class="stat-label">Polling Stations</div>
                    <div class="stat-meta">&nbsp;</div>
                    <div class="live-badge"><span class="live-dot" style="background:#ff6eb4"></span><span class="live-text">Live</span></div>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-card-title">Confirmed Voters by County</div>
                    <div class="chart-wrap"><canvas id="countyChart"></canvas></div>
                </div>
                <div class="chart-card">
                    <div class="chart-card-title">Gender Distribution</div>
                    <div class="chart-wrap"><canvas id="genderChart"></canvas></div>
                </div>
            </div>

        </div>
    </section>

    @if($needsLocationPrompt)
        <section class="poll-location-prompt">
            <div class="section-inner">
                <div class="location-nudge">
                    Tell us where you vote to see polls for your area.
                    <a href="{{ route('account.profile.edit') }}" class="location-nudge-link">Set your location</a>
                </div>
            </div>
        </section>
    @endif

    @if(! empty($polls))
        @foreach($polls as $poll)
            @include('landing.partials.poll', ['poll' => $poll])
        @endforeach
    @endif

    @if(! empty($publicApprovalCards))
        <section class="public-approval-section">
            <div class="section-inner">
                <div class="section-header">
                    <div class="section-label">Public Sentiment</div>
                    <h2 class="section-title">Presidential Public Pulse</h2>
                </div>
                <div class="approval-card-grid">
                    @foreach($publicApprovalCards as $approvalCard)
                        <article class="approval-card {{ $approvalCard['theme'] === 'positive' ? 'is-positive' : 'is-negative' }}">
                            <div class="approval-portrait">
                                <img src="{{ $approvalCard['portrait_url'] }}" alt="" loading="lazy" decoding="async">
                            </div>
                            <div class="approval-body">
                                <h3>{{ $approvalCard['name'] }}</h3>
                                <div class="approval-score-row">
                                    <span class="approval-arrow">{!! $approvalCard['direction'] === 'up' ? '&uarr;' : '&darr;' !!}</span>
                                    <span class="approval-score">{{ $approvalCard['approval'] > 0 ? '+' : '' }}{{ number_format($approvalCard['approval'], 1) }}</span>
                                </div>
                                <div class="approval-confidence">Pulse Score &middot; {{ ucfirst($approvalCard['confidence']) }} confidence</div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        @if(isset($landingCampaignTools) && $landingCampaignTools->isNotEmpty())
            <section class="landing-tools-section" aria-labelledby="landing-tools-title">
                <div class="section-inner">
                    <div class="landing-tools-head">
                        <div>
                            <div class="section-label">Campaign Tools</div>
                            <h2 class="section-title" id="landing-tools-title">Tools for Serious Campaigns</h2>
                        </div>
                        <div class="landing-tools-actions">
                            <button type="button" class="landing-tools-nav" data-tools-carousel-prev aria-label="Previous campaign tools"><i class="fas fa-chevron-left"></i></button>
                            <button type="button" class="landing-tools-nav" data-tools-carousel-next aria-label="Next campaign tools"><i class="fas fa-chevron-right"></i></button>
                            <a href="{{ route('campaign-tools.public') }}" class="landing-tools-more">View More <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>

                    <div class="landing-tools-carousel" data-tools-carousel>
                        @foreach($landingCampaignTools as $tool)
                            @php($modalId = 'landing-campaign-tool-request-' . $tool->id)
                            <article class="landing-tool-card">
                                <a href="{{ route('campaign-tools.show', $tool->slug) }}" class="landing-tool-link">
                                    @if($tool->featured_image)
                                        <span class="landing-tool-media"><img src="{{ Storage::url($tool->featured_image) }}" alt="{{ $tool->title }}" loading="lazy" decoding="async"></span>
                                    @else
                                        <span class="landing-tool-media landing-tool-media-empty"><i class="fas fa-bullhorn"></i></span>
                                    @endif
                                    <span class="landing-tool-body">
                                        <span class="landing-tool-kicker">Campaign Tool</span>
                                        <span class="landing-tool-title">{{ $tool->title }}</span>
                                        @if($tool->excerpt)
                                            <span class="landing-tool-excerpt">{{ $tool->excerpt }}</span>
                                        @endif
                                    </span>
                                </a>
                                <button type="button" class="landing-tool-request" data-feature-request-open="{{ $modalId }}"><i class="fas fa-lightbulb"></i> Request Feature</button>
                            </article>
                            @include('campaign-tools.public._request-modal', ['tool' => $tool, 'modalId' => $modalId])
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
        <div class="section-stripe"></div>
    @endif

    <!-- HOW IT WORKS -->
    <section id="how" class="how-section">
        <div class="section-inner">
            <div class="section-header">
                <div class="section-label">The Process</div>
                <h2 class="section-title">How to Get Your Voter's Card</h2>
            </div>
            <div class="steps-grid">
                <div class="step-card">
                    <div class="step-num">01</div>
                    <div class="step-title">Visit IEBC Centre</div>
                    <p class="step-desc">Go to your nearest IEBC registration point with your National ID.</p>
                </div>
                <div class="step-card">
                    <div class="step-num">02</div>
                    <div class="step-title">Register</div>
                    <p class="step-desc">Fill the form and verify your biometric details with the officials.</p>
                </div>
                <div class="step-card">
                    <div class="step-num">03</div>
                    <div class="step-title">Collect Your Kadi</div>
                    <p class="step-desc">Receive your voter's card and officially join the movement.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ABOUT -->
    <section id="about" class="about-section">
        <div class="about-inner">
            <div class="section-label" style="display:block;margin-bottom:16px">Who We Are</div>
            <h2 class="section-title" style="margin-bottom:28px">About the My Leader Kenya Program</h2>
            <p class="about-text">My Leader Kenya is a non-partisan youth initiative dedicated to increasing voter registration among young Kenyans ahead of the 2027 General Election. We believe that when the youth actively participate in democracy, Kenya becomes stronger, more accountable, and truly representative of its future leaders.</p>
        </div>
    </section>

    <!-- CTA -->
    <div class="cta-section">
        <p class="cta-sub">This is not just registration.</p>
        <p class="cta-main">This is <em>our</em> Future.</p>
        <div class="cta-tag">
            <span class="t1">Kenya 2027.</span><span class="t2"> Candidates &amp; Agenda</span>
        </div>
        @guest
        <div style="margin-top:40px">
            <button onclick="openModal('register')" class="btn-hero-primary" style="display:inline-flex">
                <i class="fas fa-user-plus"></i> Join The Movement
            </button>
        </div>
        @endguest
        @include('components.site-socials')
    </div>

    <!-- FOOTER -->
    <footer>
        <div class="footer-logo">MY LEADER KENYA</div>
        <p class="footer-copy">&copy; {{ date('Y') }} My Leader Kenya. All rights reserved.</p>
        <div class="footer-links">
            <a href="{{ route('privacy') }}">Privacy Policy</a>
            <a href="{{ route('about.public') }}">About Us</a>
            <a href="#">Terms of Service</a>
            <a href="#">Contact Us</a>
        </div>
    </footer>

    <div class="flag-stripe"></div>
</div>


@endsection


@push('scripts')
@vite('resources/js/views/landing.js')
@endpush
