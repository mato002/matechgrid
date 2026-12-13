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

<nav class="admin-profile-nav" aria-label="Profile sections"><a href="#profile-details"><i class="fa-solid fa-id-card" aria-hidden="true"></i> Personal details</a><a href="#profile-security"><i class="fa-solid fa-lock" aria-hidden="true"></i> Security</a><a href="#profile-access"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Access</a><a href="#profile-activity"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Recent activity</a></nav>

<div class="admin-profile-content-grid">
    <section class="admin-box admin-profile-section" id="profile-details">
        <div class="admin-profile-section-heading"><span class="admin-profile-section-icon"><i class="fa-solid fa-user-pen" aria-hidden="true"></i></span><div><h2>Personal details</h2><p>Keep your administrator identity and contact email up to date.</p></div></div>
        <form method="post" action="{{ route('admin.profile.update') }}" class="admin-profile-edit-form">@csrf @method('PUT')
            <label>Full name<input name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required>@error('name')<small class="admin-profile-error">{{ $message }}</small>@enderror</label>
            <label>Email address<input type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required>@error('email')<small class="admin-profile-error">{{ $message }}</small>@enderror</label>
            <div class="admin-profile-form-actions"><span>Your email is used to sign in and receive account recovery links.</span><button class="button"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save details</button></div>
        </form>
    </section>

    <section class="admin-box admin-profile-section" id="profile-security">
        <div class="admin-profile-section-heading"><span class="admin-profile-section-icon"><i class="fa-solid fa-key" aria-hidden="true"></i></span><div><h2>Sign-in security</h2><p>Change your password. Your current password is required to confirm the update.</p></div></div>
        <form method="post" action="{{ route('admin.profile.password') }}" class="admin-profile-edit-form admin-password-form">@csrf @method('PUT')
            <label class="full">Current password<input type="password" name="current_password" autocomplete="current-password" required>@error('current_password')<small class="admin-profile-error">{{ $message }}</small>@enderror</label>
            <div class="admin-profile-password-row"><label>New password<input type="password" name="password" autocomplete="new-password" minlength="12" required><small>Use 12 or more characters.</small>@error('password')<small class="admin-profile-error">{{ $message }}</small>@enderror</label><label>Confirm new password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required></label></div>
            <div class="admin-profile-form-actions"><span>Changing your password signs out remembered devices.</span><button class="button"><i class="fa-solid fa-lock" aria-hidden="true"></i> Update password</button></div>
        </form>
    </section>

    <section class="admin-box admin-profile-section" id="profile-access">
        <div class="admin-profile-section-heading"><span class="admin-profile-section-icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span><div><h2>Account access</h2><p>Your current role determines which admin sections you can use.</p></div></div>
        <div class="admin-profile-access-role"><span>Assigned role</span><strong>{{ $user->adminRole?->name ?? str_replace('_', ' ', $user->role) }}</strong><small>Role changes are managed by a Super Admin.</small></div>
        <div class="admin-profile-permissions"><h3>Permissions</h3><div>@forelse($permissions as $permission)<span><i class="fa-solid fa-check" aria-hidden="true"></i>{{ $permission }}</span>@empty<span>No admin permissions assigned.</span>@endforelse</div></div>
    </section>

    <section class="admin-box admin-profile-section" id="profile-activity">
        <div class="admin-profile-section-heading"><span class="admin-profile-section-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span><div><h2>Recent account activity</h2><p>Recent actions recorded for your account.</p></div></div>
        @if($recentActivity->isNotEmpty())<ol class="admin-profile-timeline">@foreach($recentActivity as $entry)<li><span class="admin-profile-timeline-dot"></span><div><strong>{{ \Illuminate\Support\Str::headline(str_replace('.', ' ', $entry->action)) }}</strong><small>{{ $entry->created_at?->format('j M Y · H:i') }}@if($entry->ip_address) <span aria-hidden="true">·</span> {{ $entry->ip_address }}@endif</small></div></li>@endforeach</ol>@else<p class="admin-profile-empty">Your account activity will appear here.</p>@endif
    </section>
</div>
@endsection