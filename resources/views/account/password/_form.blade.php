{{-- Change-password form shared by the My Account and aspirant dashboards. --}}
@if(session('success'))<div class="news-alert">{{ session('success') }}</div>@endif
<form class="news-form pw-self-form" method="POST" action="{{ route('account.password.update') }}">
    @csrf
    @method('PUT')
    <div class="news-form-grid">
        <div class="news-field full">
            <label for="current_password">Current password *</label>
            <input id="current_password" type="password" name="current_password" required autocomplete="current-password">
            @error('current_password')<p class="news-error">{{ $message }}</p>@enderror
        </div>
        <div class="news-field">
            <label for="password">New password *</label>
            <input id="password" type="password" name="password" required autocomplete="new-password">
            @error('password')<p class="news-error">{{ $message }}</p>@enderror
        </div>
        <div class="news-field">
            <label for="password_confirmation">Confirm new password *</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
        </div>
    </div>
    <p class="news-help">Use at least 8 characters. You stay signed in on this device after the change.</p>
    <button type="submit" class="news-submit"><i class="fas fa-key"></i>&nbsp; Update Password</button>
</form>
<style>.pw-self-form{max-width:720px}</style>
