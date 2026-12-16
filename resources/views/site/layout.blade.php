<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $seoDefaults = config('seo.pages')[request()->route()?->getName()] ?? [];
        $seoTitle = $pageSeo?->title ?: ($seoDefaults['title'] ?? trim($__env->yieldContent('title', $companyName.' | '.$brandTagline)));
        $seoDescription = $pageSeo?->description ?: ($seoDefaults['description'] ?? trim($__env->yieldContent('description', 'MatechGrid Softwares builds reliable, scalable software and technology solutions for modern businesses.')));
        $ogImage = $pageSeo?->og_image ?: (trim($__env->yieldContent('og_image', '')) ?: $brandLogoUrl);
        $ogImageUrl = str_starts_with($ogImage, 'http') ? $ogImage : (str_starts_with($ogImage, '/') ? url($ogImage) : url(\Illuminate\Support\Facades\Storage::disk('public')->url($ogImage)));
        $organizationSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $companyName,
            'url' => url('/'),
            'logo' => $brandLogoUrl,
            'description' => $brandTagline,
            'sameAs' => array_values(array_filter([
                \App\Models\Setting::get('linkedin_url'),
                \App\Models\Setting::get('facebook_url'),
                \App\Models\Setting::get('instagram_url'),
            ])),
        ];
        $contactPoint = array_filter([
            '@type' => 'ContactPoint',
            'contactType' => 'customer support',
            'email' => \App\Models\Setting::get('email'),
            'telephone' => \App\Models\Setting::get('phone'),
        ]);
        if (count($contactPoint) > 2) {
            $organizationSchema['contactPoint'] = $contactPoint;
        }
    @endphp
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    <meta name="robots" content="{{ $pageSeo?->robots ?: 'index,follow' }}"><meta property="og:title" content="{{ $seoTitle }}"><meta property="og:description" content="{{ $seoDescription }}"><meta property="og:type" content="website"><meta property="og:url" content="{{ $pageSeo?->canonical_url ?: url()->current() }}"><meta property="og:image" content="{{ $ogImageUrl }}"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="{{ $seoTitle }}"><meta name="twitter:description" content="{{ $seoDescription }}"><meta name="twitter:image" content="{{ $ogImageUrl }}">
    <link rel="canonical" href="{{ $pageSeo?->canonical_url ?: url()->current() }}"><meta name="theme-color" content="#102b70"><link rel="icon" type="image/png" sizes="512x512" href="{{ $brandFaviconUrl }}">
    <script type="application/ld+json">{{ json_encode($organizationSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) }}</script>
    @if(config('services.turnstile.site_key') && config('services.turnstile.secret_key'))
        <script>
            window.matechGridTurnstileSuccess = (token) => {
                const responseField = document.querySelector('#contact-form input[name="cf-turnstile-response"]');

                if (responseField) {
                    responseField.value = token;
                }
            };
            window.matechGridTurnstileExpired = () => {
                const responseField = document.querySelector('#contact-form input[name="cf-turnstile-response"]');

                if (responseField) {
                    responseField.value = '';
                }
            };
            window.matechGridTurnstileRender = () => {
                const widget = document.getElementById('matechgrid-turnstile');

                if (!widget || !window.turnstile || widget.dataset.widgetId) {
                    return;
                }

                widget.dataset.widgetId = window.turnstile.render(widget, {
                    sitekey: widget.dataset.sitekey,
                    theme: 'light',
                    appearance: 'always',
                    callback: window.matechGridTurnstileSuccess,
                    'expired-callback': window.matechGridTurnstileExpired,
                    'error-callback': window.matechGridTurnstileExpired,
                });
            };
            document.addEventListener('turbo:load', window.matechGridTurnstileRender);
            document.addEventListener('turbo:before-cache', () => {
                const widget = document.getElementById('matechgrid-turnstile');

                if (widget && widget.dataset.widgetId && window.turnstile) {
                    window.turnstile.remove(widget.dataset.widgetId);
                    widget.innerHTML = '';
                    delete widget.dataset.widgetId;
                    window.matechGridTurnstileExpired();
                }
            });
        </script>
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=matechGridTurnstileRender" async defer></script>
    @endif
    <script type="module" src="https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.23/dist/turbo.es2017-esm.min.js"></script>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}"><link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">@if(file_exists(public_path('build/manifest.json'))){{ app(\Illuminate\Foundation\Vite::class)->fonts('open-sans') }}@vite(['resources/css/app.css','resources/js/app.js'])@endif @if(request()->routeIs('products.index'))<link rel="stylesheet" href="{{ asset('css/products.css') }}?v={{ filemtime(public_path('css/products.css')) }}">@endif @if(request()->routeIs('products.show'))<link rel="stylesheet" href="{{ asset('css/product-detail.css') }}?v={{ filemtime(public_path('css/product-detail.css')) }}">@endif @if(request()->routeIs('about','services.index','services.show'))<link rel="stylesheet" href="{{ asset('css/company-pages.css') }}">@endif
    <link rel="stylesheet" href="{{ asset('css/typography.css') }}"><link rel="stylesheet" href="{{ asset('css/mobile.css') }}?v={{ filemtime(public_path('css/mobile.css')) }}">
</head>
<body>
<header class="site-header"><div class="container nav-wrap">
    <a class="brand" href="{{ route('home') }}" aria-label="{{ $companyName }} home"><img src="{{ $brandLogoUrl }}" alt="{{ $companyName }}" style="max-height:46px;max-width:230px;object-fit:contain"></a>
    <button class="menu-toggle" type="button" aria-label="Toggle navigation" aria-controls="site-navigation" aria-expanded="false">☰</button>
    <nav class="nav-links" id="site-navigation" aria-label="Main navigation"><a href="{{ route('home') }}"><i class="fa-solid fa-house" aria-hidden="true"></i> Home</a><a href="{{ route('about') }}"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> About</a><a href="{{ route('products.index') }}"><i class="fa-solid fa-cubes" aria-hidden="true"></i> Products</a><a href="{{ route('services.index') }}"><i class="fa-solid fa-gears" aria-hidden="true"></i> Services</a><a href="{{ route('portfolio.index') }}"><i class="fa-solid fa-briefcase" aria-hidden="true"></i> Portfolio</a><a href="{{ route('blog.index') }}"><i class="fa-solid fa-newspaper" aria-hidden="true"></i> Insights</a><a href="{{ route('contact') }}"><i class="fa-solid fa-envelope" aria-hidden="true"></i> Contact</a><a class="button button-small" href="{{ route('contact') }}?type=quote">Get a Quote <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a></nav>
</div></header>
<main>@if(session('success'))<div class="container"><div class="alert-success" role="status">{{ session('success') }}</div></div>@endif @if($errors->any())<div class="container"><div class="form-error-summary" role="alert"><strong>Please review the highlighted form fields.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif @yield('content')</main>
<footer class="footer"><div class="container footer-grid"><div class="footer-brand-column"><a class="brand brand-light" href="{{ route('home') }}"><img src="{{ $brandLogoUrl }}" alt="{{ $companyName }}" style="max-height:46px;max-width:230px;object-fit:contain"></a><p class="footer-copy">{{ \App\Models\Setting::get('footer_description', 'Building thoughtful software and technology solutions that help businesses move forward.') }}</p><section class="footer-social" aria-label="Social media"><h4>Follow us</h4><div class="social-links">@php($socialProfiles = [['linkedin_url', 'LinkedIn', 'fa-linkedin-in', 'linkedin'], ['facebook_url', 'Facebook', 'fa-facebook-f', 'facebook'], ['instagram_url', 'Instagram', 'fa-instagram', 'instagram']])@foreach($socialProfiles as [$key, $label, $icon, $network])@php($profileUrl = \App\Models\Setting::get($key))@if($profileUrl)<a class="social-logo social-logo-{{ $network }}" href="{{ $profileUrl }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $label }} (opens in a new tab)"><i class="fa-brands {{ $icon }}" aria-hidden="true"></i></a>@else<span class="social-logo social-logo-{{ $network }} is-unconfigured" role="img" aria-label="{{ $label }} profile link not set" title="Add the {{ $label }} profile URL in website settings"><i class="fa-brands {{ $icon }}" aria-hidden="true"></i></span>@endif @endforeach</div></section></div><details open class="footer-mobile-group"><summary><span><i class="fa-solid fa-compass" aria-hidden="true"></i> Explore</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary><div class="footer-mobile-group-content"><a href="{{ route('about') }}"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> About us</a><a href="{{ route('products.index') }}"><i class="fa-solid fa-cubes" aria-hidden="true"></i> Products</a><a href="{{ route('services.index') }}"><i class="fa-solid fa-gears" aria-hidden="true"></i> Services</a><a href="{{ route('portfolio.index') }}"><i class="fa-solid fa-briefcase" aria-hidden="true"></i> Portfolio</a><a href="{{ route('blog.index') }}"><i class="fa-solid fa-newspaper" aria-hidden="true"></i> Insights</a></div></details><details open class="footer-mobile-group"><summary><span><i class="fa-solid fa-address-book" aria-hidden="true"></i> Get in touch</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary><div class="footer-mobile-group-content">@if(\App\Models\Setting::get('email'))<a href="mailto:{{ \App\Models\Setting::get('email') }}">{{ \App\Models\Setting::get('email') }}</a>@endif @if(\App\Models\Setting::get('phone'))<a href="tel:{{ \App\Models\Setting::get('phone') }}">{{ \App\Models\Setting::get('phone') }}</a>@endif <a href="{{ route('contact') }}"><i class="fa-solid fa-envelope" aria-hidden="true"></i> Contact our team</a></div></details><details open class="footer-mobile-group"><summary><span><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Information</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary><div class="footer-mobile-group-content"><a href="{{ route('privacy') }}"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Privacy policy</a><a href="{{ route('terms') }}"><i class="fa-solid fa-file-contract" aria-hidden="true"></i> Terms and conditions</a><a href="{{ route('industries') }}"><i class="fa-solid fa-industry" aria-hidden="true"></i> Industries</a></div></details><details open class="footer-qr footer-mobile-group"><summary><span><i class="fa-solid fa-qrcode" aria-hidden="true"></i> Access this system</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary><div class="footer-mobile-group-content"><a href="{{ url('/') }}" aria-label="Open {{ $companyName }}"><span class="footer-qr-image">{!! $systemQrCode !!}</span><span>Scan to visit</span></a></div></details></div><div class="container footer-bottom"><span>{{ str_replace(['{year}','{company}'],[date('Y'),\App\Models\Setting::get('company_name','MatechGrid Softwares')],\App\Models\Setting::get('copyright_text','© {year} {company}. All rights reserved.')) }}</span><span>{{ \App\Models\Setting::get('tagline','Building Technology. Powering Businesses.') }}</span></div></footer>
<dialog id="cookie-settings-dialog" class="cookie-settings-dialog" aria-labelledby="cookie-settings-title">
    <form method="dialog" class="cookie-settings-header"><div><span class="eyebrow">YOUR PRIVACY</span><h2 id="cookie-settings-title">Cookie preferences</h2></div><button class="cookie-settings-close" value="close" aria-label="Close cookie preferences">&times;</button></form>
    <p>Choose which optional cookies and scripts this browser may use. Essential cookies stay on so the site and its security checks can work.</p>
    <label class="cookie-choice"><span><strong>Essential</strong><small>Sessions, security, and saving your choices. Always active.</small></span><input type="checkbox" checked disabled aria-label="Essential cookies always active"></label>
    <label class="cookie-choice"><span><strong>Analytics</strong><small>Helps us understand how visitors use the site.</small></span><input type="checkbox" data-cookie-category="analytics"></label>
    <label class="cookie-choice"><span><strong>Marketing</strong><small>Used for advertising and campaign measurement.</small></span><input type="checkbox" data-cookie-category="marketing"></label>
    <div class="cookie-settings-actions"><button type="button" class="button button-small" data-cookie-save>Save choices</button><button type="button" class="cookie-text-button" data-cookie-reject>Reject optional</button></div>
    <a href="{{ route('privacy') }}#cookies">Read our cookie and privacy details</a>
</dialog>
<section class="cookie-consent-banner" data-cookie-banner aria-labelledby="cookie-consent-title" hidden>
    <div class="cookie-consent-copy"><span class="cookie-consent-icon" aria-hidden="true"><i class="fa-solid fa-cookie-bite"></i></span><div><h2 id="cookie-consent-title">Your cookie choices</h2><p>We use essential cookies for security and basic site features. With your permission, we may also use optional analytics or marketing cookies.</p><a href="{{ route('privacy') }}#cookies">Learn more</a></div></div>
    <div class="cookie-consent-actions"><button type="button" class="cookie-text-button" data-cookie-reject>Reject optional</button><button type="button" class="button button-small cookie-customize" data-cookie-open>Customize</button><button type="button" class="button button-small" data-cookie-accept>Accept all</button></div>
</section>
<div class="cookie-settings-footer"><div class="container"><button type="button" data-cookie-open>Cookie settings</button></div></div>
<script src="{{ asset('js/cookie-consent.js') }}?v={{ filemtime(public_path('js/cookie-consent.js')) }}" defer></script>
@if(config('services.turnstile.site_key') && config('services.turnstile.secret_key'))<div class="turnstile-floating" aria-label="Cloudflare security verification"><div id="matechgrid-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div></div>@endif
<script>(()=>{const groups=document.querySelectorAll(".footer-mobile-group");const mobile=window.matchMedia("(max-width: 700px)");const sync=()=>groups.forEach(group=>{group.open=!mobile.matches;});sync();mobile.addEventListener("change",sync);})();</script></body></html>
