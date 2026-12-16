@extends('admin.layout')
@section('title', 'My profile')
@section('content')
<div class="admin-heading admin-profile-heading">
    <div><span class="eyebrow">ACCOUNT CENTER</span><h1>My profile</h1><p>Manage your identity, sign-in security, and account access.</p></div>
</div>

<section class="admin-profile-hero">
    <div class="admin-profile-identity">
        <div class="admin-profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($user->name), 0, 1)) }}</div>
        <div class="admin-profile-identity-copy"><span class="admin-profile-overline">MATECHGRID ADMIN ACCOUNT</span><h2>{{ $user->name }}</h2><p><i class="fa-regular fa-envelope" aria-hidden="true"></i> {{ $user->email }}</p></div>
    </div>
    <div class="admin-profile-hero-meta"><span class="admin-profile-active"><i></i> Active account</span><span class="admin-role-pill"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> {{ $user->adminRole?->name ?? str_replace('_', ' ', $user->role) }}</span><small>Member since {{ $user->created_at?->format('M Y') ?? '—' }}</small></div>
</section>

@if(session('success'))<div class="admin-alert admin-alert-success" role="status">{{ session('success') }}</div>@endif
@if(session('error'))<div class="admin-alert admin-alert-error" role="alert">{{ session('error') }}</div>@endif
<nav class="admin-profile-nav" data-profile-tabs role="tablist" aria-label="Profile sections">
    <button type="button" id="profile-tab-details" role="tab" aria-selected="true" aria-controls="profile-details" tabindex="0"><i class="fa-solid fa-id-card" aria-hidden="true"></i> Personal details</button>
    <button type="button" id="profile-tab-security" role="tab" aria-selected="false" aria-controls="profile-security" tabindex="-1"><i class="fa-solid fa-lock" aria-hidden="true"></i> Security</button>
    <button type="button" id="profile-tab-devices" role="tab" aria-selected="false" aria-controls="profile-devices" tabindex="-1"><i class="fa-solid fa-laptop" aria-hidden="true"></i> Active devices</button>
    <button type="button" id="profile-tab-access" role="tab" aria-selected="false" aria-controls="profile-access" tabindex="-1"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Access</button>
    <button type="button" id="profile-tab-activity" role="tab" aria-selected="false" aria-controls="profile-activity" tabindex="-1"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Recent activity</button>
</nav>

<div class="admin-profile-content-grid">
    <section class="admin-box admin-profile-section" id="profile-details" role="tabpanel" aria-labelledby="profile-tab-details" tabindex="0">
        <div class="admin-profile-section-heading"><span class="admin-profile-section-icon"><i class="fa-solid fa-user-pen" aria-hidden="true"></i></span><div><h2>Personal details</h2><p>Keep your administrator identity and contact email up to date.</p></div></div>
        <form method="post" action="{{ route('admin.profile.update') }}" class="admin-profile-edit-form">@csrf @method('PUT')
            <label>Full name<input name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required>@error('name')<small class="admin-profile-error">{{ $message }}</small>@enderror</label>
            <label>Email address<input type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required>@error('email')<small class="admin-profile-error">{{ $message }}</small>@enderror</label>
            <div class="admin-profile-form-actions"><span>Your email is used to sign in and receive account recovery links.</span><button class="button"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save details</button></div>
        </form>
    </section>

    <section class="admin-box admin-profile-section" id="profile-security" role="tabpanel" aria-labelledby="profile-tab-security" tabindex="0" hidden>
        <div class="admin-profile-section-heading"><span class="admin-profile-section-icon"><i class="fa-solid fa-key" aria-hidden="true"></i></span><div><h2>Sign-in security</h2><p>Change your password. Your current password is required to confirm the update.</p></div></div>
        <form method="post" action="{{ route('admin.profile.password') }}" class="admin-profile-edit-form admin-password-form">@csrf @method('PUT')
            <label class="full">Current password<input type="password" name="current_password" autocomplete="current-password" required>@error('current_password')<small class="admin-profile-error">{{ $message }}</small>@enderror</label>
            <div class="admin-profile-password-row"><label>New password<input type="password" name="password" autocomplete="new-password" minlength="12" required><small>Use 12 or more characters.</small>@error('password')<small class="admin-profile-error">{{ $message }}</small>@enderror</label><label>Confirm new password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required></label></div>
            <div class="admin-profile-form-actions"><span>Changing your password signs out remembered devices.</span><button class="button"><i class="fa-solid fa-lock" aria-hidden="true"></i> Update password</button></div>
        </form>
        <div class="admin-profile-security-block">
            <div class="admin-profile-section-heading"><span class="admin-profile-section-icon"><i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i></span><div><h2>Authenticator app</h2><p>Require a time-based code from an authenticator app each time you sign in.</p></div></div>
            @if($user->hasTwoFactorEnabled())
                <p class="admin-security-status is-enabled"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Enabled since {{ $user->two_factor_confirmed_at->format('j M Y') }}</p>
                <p class="admin-profile-help">Keep your authenticator available. Recovery codes can each be used once if you lose access to your device.</p>
                <form method="post" action="{{ route('admin.profile.two-factor.recovery') }}" class="admin-security-inline-form">@csrf<label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label><label>Authenticator code<input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></label><button class="button button-secondary">Replace recovery codes</button></form>
                <form method="post" action="{{ route('admin.profile.two-factor.disable') }}" class="admin-security-inline-form">@csrf @method('DELETE')<label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label><label>Authenticator code<input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="32" required></label><button class="button button-danger">Disable authenticator protection</button></form>
            @elseif($setupSecret)
                <div class="admin-security-setup"><p><strong>1. Scan this QR code with your authenticator app</strong></p><div class="admin-totp-qr"><img src="{{ route('admin.profile.two-factor.qr') }}" alt="Private QR code for adding your MatechGrid administrator account to an authenticator app" width="280" height="280"><span><i class="fa-solid fa-lock" aria-hidden="true"></i> Private to your signed-in session</span></div><details class="admin-totp-manual"><summary>Can’t scan? Enter the setup key manually</summary><p>In Google Authenticator, Microsoft Authenticator, 1Password, or another TOTP app, choose “Enter setup key”.</p><label>Account setup key<input readonly value="{{ $setupSecret }}" onclick="this.select()" aria-label="Authenticator setup key"></label><label>Manual setup URI<input readonly value="{{ $setupUri }}" onclick="this.select()" aria-label="Authenticator setup URI"></label></details><p class="admin-profile-help">Do not share this QR code or setup key.</p>
                    <form method="post" action="{{ route('admin.profile.two-factor.confirm') }}" class="admin-security-inline-form">@csrf<label>2. Enter the current 6-digit app code<input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></label><label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label><button class="button">Verify and enable</button></form>
                </div>
            @else
                <p class="admin-profile-help">Authenticator protection is currently off. You’ll need your password and a code from the app to finish setup.</p>
                <form method="post" action="{{ route('admin.profile.two-factor.setup') }}" class="admin-security-inline-form">@csrf<label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label><button class="button"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Set up authenticator app</button></form>
            @endif
            @if($errors->any())<div class="admin-alert admin-alert-error" role="alert">{{ $errors->first() }}</div>@endif
            @if($recoveryCodesOnce)<div class="admin-recovery-codes"><h3>Save your recovery codes now</h3><p>Each code works once. This list disappears after this profile view.</p><div>@foreach($recoveryCodesOnce as $recoveryCode)<code>{{ $recoveryCode }}</code>@endforeach</div></div>@endif
        </div>
    </section>

    <section class="admin-box admin-profile-section" id="profile-devices" role="tabpanel" aria-labelledby="profile-tab-devices" tabindex="0" hidden>
        <div class="admin-profile-section-heading"><span class="admin-profile-section-icon"><i class="fa-solid fa-laptop" aria-hidden="true"></i></span><div><h2>Active devices</h2><p>Review sessions signed in to your administrator account and end any you do not recognize.</p></div></div>
        @if($devices->isNotEmpty())<div class="admin-device-list">@foreach($devices as $device)<article class="admin-device-row"><span class="admin-device-icon"><i class="{{ str_contains($device->device_name, 'Android') || str_contains($device->device_name, 'iOS') ? 'fa-solid fa-mobile-screen' : 'fa-solid fa-laptop' }}" aria-hidden="true"></i></span><div class="admin-device-main"><strong>{{ $device->device_name }} @if($device->is_current)<span class="admin-device-current">This device</span>@endif</strong><span>IP {{ $device->ip_address ?: 'Unavailable' }} · Last active {{ \Illuminate\Support\Carbon::createFromTimestamp($device->last_activity)->diffForHumans() }}</span></div>@unless($device->is_current)<form method="post" action="{{ route('admin.profile.devices.revoke', $device->id) }}" onsubmit="return confirm('Sign this device out?')">@csrf @method('DELETE')<button class="button button-secondary">Sign out</button></form>@endunless</article>@endforeach</div>
        @else<p class="admin-profile-empty">No active device sessions were found.</p>@endif
        @if($devices->contains(fn ($device) => ! $device->is_current))<form method="post" action="{{ route('admin.profile.devices.revoke-others') }}" class="admin-device-revoke-all">@csrf @method('DELETE')<label>Confirm with your password<input type="password" name="current_password" autocomplete="current-password" required></label><button class="button button-danger">Sign out all other devices</button></form>@endif
    </section>

    <section class="admin-box admin-profile-section" id="profile-access" role="tabpanel" aria-labelledby="profile-tab-access" tabindex="0" hidden>
        <div class="admin-profile-section-heading"><span class="admin-profile-section-icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span><div><h2>Account access</h2><p>Your current role determines which admin sections you can use.</p></div></div>
        <div class="admin-profile-access-role"><span>Assigned role</span><strong>{{ $user->adminRole?->name ?? str_replace('_', ' ', $user->role) }}</strong><small>Role changes are managed by a Super Admin.</small></div>
        <div class="admin-profile-permissions"><h3>Permissions</h3><div>@forelse($permissions as $permission)<span><i class="fa-solid fa-check" aria-hidden="true"></i>{{ $permission }}</span>@empty<span>No admin permissions assigned.</span>@endforelse</div></div>
    </section>

    <section class="admin-box admin-profile-section" id="profile-activity" role="tabpanel" aria-labelledby="profile-tab-activity" tabindex="0" hidden>
        <div class="admin-profile-section-heading"><span class="admin-profile-section-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span><div><h2>Recent account activity</h2><p>Recent actions recorded for your account.</p></div></div>
        @if($recentActivity->isNotEmpty())<ol class="admin-profile-timeline">@foreach($recentActivity as $entry)<li><span class="admin-profile-timeline-dot"></span><div><strong>{{ \Illuminate\Support\Str::headline(str_replace('.', ' ', $entry->action)) }}</strong><small>{{ $entry->created_at?->format('j M Y · H:i') }}@if($entry->ip_address) <span aria-hidden="true">·</span> {{ $entry->ip_address }}@endif</small></div></li>@endforeach</ol>@else<p class="admin-profile-empty">Your account activity will appear here.</p>@endif
    </section>
</div>
@endsection
