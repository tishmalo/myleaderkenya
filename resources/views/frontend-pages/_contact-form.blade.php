{{-- Contact Us form: the message lands in Admin -> Communications -> Contact Messages. --}}
@php
    $recaptchaSiteKey = $recaptchaSiteKey ?? '';
    $authUser = auth()->user();
@endphp
<style>
.fp-contact-grid { max-width: var(--site-max, 1240px); display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr); gap: clamp(24px, 4vw, 56px); align-items: start; }
.cf-card { border: 1px solid rgba(var(--lt-ink, 255,255,255),calc(0.09 * var(--lt-line, 1))); border-radius: 18px; background: var(--lt-bg-111113, #111113); padding: clamp(20px, 3vw, 32px); scroll-margin-top: 110px; }
.cf-card h2 { font-family: 'Oswald', sans-serif; font-size: 26px; margin: 0 0 4px; }
.cf-card > p { margin: 0 0 18px; color: rgba(var(--lt-ink, 245,245,240),calc(var(--lt-text-lift, 0) + .6 * var(--lt-text-k, 1))); font-size: 14px; }
.cf-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.cf-field { display: grid; gap: 6px; }
.cf-field.full { grid-column: 1 / -1; }
.cf-field label { font-size: 13px; font-weight: 700; color: var(--lt-fg-d4d4d8, #d4d4d8); }
.cf-field label small { font-weight: 500; color: var(--lt-fg-71717a, #71717a); }
.cf-field input, .cf-field textarea { width: 100%; border: 1px solid var(--lt-bd-3f3f46, #3f3f46); border-radius: 12px; background: var(--lt-bg-17171a, #17171a); color: var(--lt-fg-ffffff, #fff); padding: 12px 14px; font: inherit; font-size: 15px; outline: none; }
.cf-field input:focus, .cf-field textarea:focus { border-color: #10b981; }
.cf-field textarea { min-height: 150px; resize: vertical; }
.cf-error { color: var(--lt-fg-f87171, #f87171); font-size: 12px; }
.cf-alert { border-radius: 12px; padding: 12px 14px; margin-bottom: 16px; font-size: 14px; }
.cf-alert.ok { border: 1px solid rgba(16,185,129,.35); background: rgba(16,185,129,.1); color: var(--lt-fg-a7f3d0, #a7f3d0); }
.cf-alert.err { border: 1px solid rgba(239,68,68,.35); background: rgba(239,68,68,.1); color: var(--lt-fg-fecaca, #fecaca); }
.cf-hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
.cf-submit { margin-top: 16px; width: 100%; min-height: 50px; border: 0; border-radius: 12px; background: #bb0000; color: #fff; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; cursor: pointer; }
.cf-submit:hover { background: #a30000; }
.cf-submit:disabled { opacity: .6; cursor: wait; }
@media (max-width: 860px) { .fp-contact-grid { grid-template-columns: 1fr; } }
@media (max-width: 560px) { .cf-grid { grid-template-columns: 1fr; } }
</style>

<div class="cf-card" id="contact-form">
    <h2>Send us a message</h2>
    <p>Write to the My Leader Kenya team. We reply by email or phone.</p>

    @if(session('contact_success'))
        <div class="cf-alert ok" role="status"><i class="fas fa-circle-check"></i> {{ session('contact_success') }}</div>
    @endif
    @if($errors->any())
        <div class="cf-alert err" role="alert">Please check the highlighted fields.</div>
    @endif

    <form method="POST" action="{{ route('contact.public.store') }}" data-contact-form>
        @csrf
        <input type="hidden" name="_load_time" value="">
        <input type="hidden" name="g-recaptcha-response" value="">
        <div class="cf-hp" aria-hidden="true"><label>Website <input type="text" name="company_website" value="" tabindex="-1" autocomplete="off"></label></div>

        <div class="cf-grid">
            <div class="cf-field">
                <label for="cf-name">Full name</label>
                <input id="cf-name" name="name" value="{{ old('name', $authUser?->name) }}" maxlength="120" required autocomplete="name">
                @error('name')<span class="cf-error">{{ $message }}</span>@enderror
            </div>
            <div class="cf-field">
                <label for="cf-email">Email address</label>
                <input id="cf-email" type="email" name="email" value="{{ old('email', $authUser?->email) }}" maxlength="190" required autocomplete="email">
                @error('email')<span class="cf-error">{{ $message }}</span>@enderror
            </div>
            <div class="cf-field">
                <label for="cf-phone">Phone number <small>(optional)</small></label>
                <input id="cf-phone" type="tel" name="phone" value="{{ old('phone', $authUser?->phone) }}" maxlength="30" placeholder="0712 345 678" autocomplete="tel">
                @error('phone')<span class="cf-error">{{ $message }}</span>@enderror
            </div>
            <div class="cf-field">
                <label for="cf-organization">Organisation or campaign <small>(optional)</small></label>
                <input id="cf-organization" name="organization" value="{{ old('organization') }}" maxlength="150" autocomplete="organization">
                @error('organization')<span class="cf-error">{{ $message }}</span>@enderror
            </div>
            <div class="cf-field full">
                <label for="cf-subject">Subject <small>(optional)</small></label>
                <input id="cf-subject" name="subject" value="{{ old('subject') }}" maxlength="150">
                @error('subject')<span class="cf-error">{{ $message }}</span>@enderror
            </div>
            <div class="cf-field full">
                <label for="cf-message">Message</label>
                <textarea id="cf-message" name="message" maxlength="5000" required>{{ old('message') }}</textarea>
                @error('message')<span class="cf-error">{{ $message }}</span>@enderror
            </div>
        </div>
        <button type="submit" class="cf-submit"><i class="fas fa-paper-plane"></i> Send Message</button>
    </form>
</div>

@if($recaptchaSiteKey !== '')
<script src="https://www.google.com/recaptcha/api.js?render={{ $recaptchaSiteKey }}" async defer></script>
@endif
<script>
(function () {
    var form = document.querySelector('[data-contact-form]');
    if (!form) return;
    form.querySelector('input[name="_load_time"]').value = String(Date.now());
    var siteKey = @js($recaptchaSiteKey);
    form.addEventListener('submit', function (event) {
        var button = form.querySelector('.cf-submit');
        if (!siteKey || !window.grecaptcha || form.dataset.tokenReady === '1') {
            button.disabled = true;
            return;
        }
        event.preventDefault();
        button.disabled = true;
        grecaptcha.ready(function () {
            grecaptcha.execute(siteKey, { action: 'contact' }).then(function (token) {
                form.querySelector('input[name="g-recaptcha-response"]').value = token;
                form.dataset.tokenReady = '1';
                form.submit();
            }, function () { button.disabled = false; });
        });
    });
})();
</script>
