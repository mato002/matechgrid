<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#102b70">
    <title>Admin sign in | MatechGrid Softwares</title>
    <link rel="icon" type="image/png" href="{{ asset('brand/matechgrid-symbol.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-auth.css') }}">
</head>
<body class="auth-page">
<main class="auth-shell">
    <aside class="auth-brand-panel">
        <a class="auth-brand" href="{{ route('home') }}" aria-label="MatechGrid Softwares home">
            <img src="{{ asset('brand/matechgrid-symbol.png') }}" alt="">
            <span>MatechGrid <strong>Softwares</strong></span>
        </a>
        <div class="auth-brand-message">
            <span class="auth-kicker"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> SECURE ADMIN WORKSPACE</span>
            <h2>Welcome back.<br><em>Let’s get to work.</em></h2>
            <p>Manage your website, products, and customer requests from one secure place.</p>
            <div class="auth-brand-points"><span><i class="fa-solid fa-lock" aria-hidden="true"></i> Protected access</span><span><i class="fa-solid fa-layer-group" aria-hidden="true"></i> One connected workspace</span></div>
        </div>
        <div class="auth-brand-footer"><span>© {{ now()->year }} MatechGrid Softwares</span><span>Built for better business</span></div>
        <span class="auth-orb auth-orb-one" aria-hidden="true"></span><span class="auth-orb auth-orb-two" aria-hidden="true"></span>
    </aside>
    <section class="auth-form-panel" aria-labelledby="login-heading">
        <a class="auth-back-link" href="{{ route('home') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to website</a>
        <div class="auth-card">
            <span class="auth-form-kicker">ADMIN ACCESS</span>
            <h1 id="login-heading">Sign in to your account</h1>
            <p class="auth-intro">Use your authorized MatechGrid administrator account.</p>
            @if(session('status'))<div class="auth-alert auth-alert-success" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><span>{{ session('status') }}</span></div>@endif
            @if($errors->any())<div class="auth-alert auth-alert-error" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><span>{{ $errors->first() }}</span></div>@endif
            <form method="post" action="{{ route('admin.authenticate') }}" class="auth-form">
                @csrf
                <div class="auth-field"><label for="email">Email address</label><div class="auth-input-wrap"><i class="fa-regular fa-envelope" aria-hidden="true"></i><input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" inputmode="email" required autofocus aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"></div>@error('email')<span class="auth-field-error">{{ $message }}</span>@enderror</div>
                <div class="auth-field"><div class="auth-field-heading"><label for="password">Password</label><a href="{{ route('password.request') }}">Forgot password?</a></div><div class="auth-input-wrap"><i class="fa-solid fa-lock" aria-hidden="true"></i><input id="password" type="password" name="password" autocomplete="current-password" required><button class="auth-password-toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="password"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></div>@error('password')<span class="auth-field-error">{{ $message }}</span>@enderror</div>
                <label class="auth-remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))><span>Remember me on this device</span></label>
                <button class="auth-submit" type="submit"><span>Sign in securely</span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
            </form>
            <p class="auth-help">Need an administrator account? <span>Contact your system administrator.</span></p>
        </div>
        <div class="auth-mobile-footer">© {{ now()->year }} MatechGrid Softwares</div>
    </section>
</main>
<script>document.querySelectorAll('[data-password-toggle]').forEach(button=>button.addEventListener('click',()=>{const field=document.getElementById(button.dataset.passwordToggle);const reveal=field.type==='password';field.type=reveal?'text':'password';button.setAttribute('aria-pressed',String(reveal));button.setAttribute('aria-label',reveal?'Hide password':'Show password');button.innerHTML=`<i class="fa-regular ${reveal?'fa-eye-slash':'fa-eye'}" aria-hidden="true"></i>`;}));</script>
</body>
</html>