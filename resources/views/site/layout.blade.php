<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $seoDefaults = config('seo.pages')[request()->route()?->getName()] ?? [];
        $seoTitle = $pageSeo?->title ?: ($seoDefaults['title'] ?? trim($__env->yieldContent('title', $companyName.' | '.$brandTagline)));
        $seoDescription = $pageSeo?->description ?: ($seoDefaults['description'] ?? trim($__env->yieldContent('description', 'MatechGrid Softwares builds reliable, scalable software and technology solutions for modern businesses.')));
        $ogImage = $pageSeo?->og_image ?: (trim($__env->yieldContent('og_image', '')) ?: 'brand/matechgrid-logo-full.png');
        $ogImageUrl = str_starts_with($ogImage, 'http') ? $ogImage : (str_starts_with($ogImage, '/') ? url($ogImage) : url(\Illuminate\Support\Facades\Storage::disk('public')->url($ogImage)));
        $organizationSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $companyName,
            'url' => url('/'),
            'logo' => asset('brand/matechgrid-favicon.png'),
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
    <link rel="canonical" href="{{ $pageSeo?->canonical_url ?: url()->current() }}"><meta name="theme-color" content="#102b70"><link rel="icon" type="image/png" sizes="512x512" href="{{ asset('brand/matechgrid-favicon.png') }}">
    <script type="application/ld+json">{{ json_encode($organizationSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) }}</script>
    <script type="module" src="https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.23/dist/turbo.es2017-esm.min.js"></script>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}"><link rel="stylesheet" href="{{ asset('css/site.css') }}">@if(file_exists(public_path('build/manifest.json'))){{ app(\Illuminate\Foundation\Vite::class)->fonts('open-sans') }}@vite(['resources/css/app.css','resources/js/app.js'])@endif @if(request()->routeIs('products.index'))<link rel="stylesheet" href="{{ asset('css/products.css') }}">@endif @if(request()->routeIs('about','services.index','services.show'))<link rel="stylesheet" href="{{ asset('css/company-pages.css') }}">@endif
    <link rel="stylesheet" href="{{ asset('css/typography.css') }}">
</head>
<body>
<header class="site-header"><div class="container nav-wrap">
    <a class="brand" href="{{ route('home') }}" aria-label="MatechGrid Softwares home">@if(\App\Models\Setting::get('logo'))<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url(\App\Models\Setting::get('logo')) }}" alt="{{ \App\Models\Setting::get('company_name','MatechGrid Softwares') }}" style="max-height:46px;max-width:230px;object-fit:contain">@else<img class="brand-symbol" src="{{ asset('brand/matechgrid-symbol.png') }}" alt=""><span class="brand-name">{{ $companyName }}</span>@endif</a>
    <button class="menu-toggle" aria-label="Toggle navigation" aria-expanded="false" onclick="document.querySelector('.nav-links').classList.toggle('open');this.setAttribute('aria-expanded',this.getAttribute('aria-expanded')!=='true')">☰</button>
    <nav class="nav-links" aria-label="Main navigation"><a href="{{ route('home') }}">Home</a><a href="{{ route('about') }}">About</a><a href="{{ route('products.index') }}">Products</a><a href="{{ route('services.index') }}">Services</a><a href="{{ route('portfolio.index') }}">Portfolio</a><a href="{{ route('blog.index') }}">Insights</a><a href="{{ route('contact') }}">Contact</a><a class="button button-small" href="{{ route('contact') }}?type=quote">Get a Quote <span>↗</span></a></nav>
</div></header>
<main>@if(session('success'))<div class="container"><div class="alert-success" role="status">{{ session('success') }}</div></div>@endif @if($errors->any())<div class="container"><div class="form-error-summary" role="alert"><strong>Please review the highlighted form fields.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif @yield('content')</main>
<footer class="footer"><div class="container footer-grid"><div><a class="brand brand-light" href="{{ route('home') }}">@if(\App\Models\Setting::get('logo'))<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url(\App\Models\Setting::get('logo')) }}" alt="{{ \App\Models\Setting::get('company_name','MatechGrid Softwares') }}" style="max-height:46px;max-width:230px;object-fit:contain">@else<img class="brand-symbol" src="{{ asset('brand/matechgrid-symbol.png') }}" alt=""><span class="brand-name">{{ $companyName }}</span>@endif</a><p class="footer-copy">{{ \App\Models\Setting::get('footer_description', 'Building thoughtful software and technology solutions that help businesses move forward.') }}</p><div class="social-links">@foreach(["linkedin_url"=>"LinkedIn","facebook_url"=>"Facebook","instagram_url"=>"Instagram"] as $key=>$label)@if(\App\Models\Setting::get($key))<a href="{{ \App\Models\Setting::get($key) }}" target="_blank" rel="noopener">{{ $label }} ↗</a>@endif @endforeach</div></div><div><h4>Explore</h4><a href="{{ route('about') }}">About us</a><a href="{{ route('products.index') }}">Products</a><a href="{{ route('services.index') }}">Services</a><a href="{{ route('portfolio.index') }}">Portfolio</a><a href="{{ route('blog.index') }}">Insights</a></div><div><h4>Get in touch</h4>@if(\App\Models\Setting::get('email'))<a href="mailto:{{ \App\Models\Setting::get('email') }}">{{ \App\Models\Setting::get('email') }}</a>@endif @if(\App\Models\Setting::get('phone'))<a href="tel:{{ \App\Models\Setting::get('phone') }}">{{ \App\Models\Setting::get('phone') }}</a>@endif <a href="{{ route('contact') }}">Contact our team</a></div><div><h4>Information</h4><a href="{{ route('privacy') }}">Privacy policy</a><a href="{{ route('terms') }}">Terms and conditions</a><a href="{{ route('industries') }}">Industries</a></div><div class="footer-qr"><h4>Access this system</h4><a href="{{ url('/') }}" aria-label="Open {{ $companyName }}"><span class="footer-qr-image">{!! $systemQrCode !!}</span><span>Scan to visit</span></a></div></div><div class="container footer-bottom"><span>{{ str_replace(['{year}','{company}'],[date('Y'),\App\Models\Setting::get('company_name','MatechGrid Softwares')],\App\Models\Setting::get('copyright_text','© {year} {company}. All rights reserved.')) }}</span><span>{{ \App\Models\Setting::get('tagline','Building Technology. Powering Businesses.') }}</span></div></footer>
</body></html>
