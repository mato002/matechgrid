@extends('site.layout')

@section('title', 'Business Technology Services | MatechGrid Softwares')
@section('description', 'Explore software development, integrations, automation, and technology services designed around your business goals.')

@section('content')
    @php($serviceStockPhotos = [
        'https://images.unsplash.com/photo-1519389950473-47ba0277781c?auto=format&fit=crop&w=1200&q=82',
        'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=1200&q=82',
        'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&w=1200&q=82',
        'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=1200&q=82',
        'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=1200&q=82',
        'https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=1200&q=82',
    ])
    <section class="service-hero">
        <div class="container service-hero-layout">
            <div class="service-hero-copy">
                <div class="breadcrumbs"><a href="{{ route('home') }}">Home</a><span>/</span>Services</div>
                <span class="eyebrow"><i></i> TECHNOLOGY THAT WORKS FOR YOU</span>
                <h1>Move from business challenge to <em>working solution.</em></h1>
                <p class="service-hero-lead">Get the right software, expertise, and support to move your business forward. We start with your goals and create a practical path to results.</p>
                <div class="service-hero-actions"><a class="button" href="#service-list">Explore our services <span>↓</span></a><a class="service-text-link" href="{{ route('contact', ['type' => 'quote']) }}">Discuss a project <span>↗</span></a></div>
            </div>
            <div class="service-hero-art service-hero-photo">
                @if($servicesHeroImage)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($servicesHeroImage) }}" alt="MatechGrid services" fetchpriority="high">@else<img src="{{ config('brand.default_services_hero') }}" alt="Colleagues collaborating around a laptop" fetchpriority="high">@endif
                <div class="service-hero-photo-overlay"><span>PEOPLE. PROCESS. TECHNOLOGY.</span><strong>Build a better way<br>to work.</strong><small>Explore services for your next step.</small></div>
            </div>
        </div>
        <div class="container service-principles"><div><span>01</span><strong>Understand your goals</strong><small>Start with your priorities.</small></div><div><span>02</span><strong>Choose your solution</strong><small>Fit the tools to your work.</small></div><div><span>03</span><strong>Grow with support</strong><small>Keep improving over time.</small></div></div>
    </section>

    <section class="service-list-section" id="service-list">
        <div class="container">
            <div class="company-section-heading"><div><span class="eyebrow"><i></i> HOW WE CAN HELP</span><h2>Services built around <em>your priorities.</em></h2></div><details class="mobile-section-more"><summary><span>How we work</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary><p>We start by understanding the problem, the people involved, and what a useful result looks like.</p></details></div>
            @if($services->isNotEmpty())
                <div class="service-catalogue-grid">
                    @foreach($services as $service)
                        <article class="service-catalogue-card">
                            <div class="service-card-visual service-tone-{{ $loop->iteration % 3 + 1 }}">
                                @if($service->image)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($service->image) }}" alt="{{ $service->title }}" loading="lazy">@else<img src="{{ $serviceStockPhotos[(($services->firstItem() ?? 1) + $loop->index - 1) % count($serviceStockPhotos)] }}" alt="{{ $service->title }} team and technology" loading="lazy">@endif
                                <span class="service-card-number">SERVICE / {{ str_pad(($services->firstItem() ?? 1) + $loop->index, 2, '0', STR_PAD_LEFT) }}</span>
                            </div>
                            <div class="service-card-body"><span class="service-card-kicker">MATECHGRID SERVICES</span><h3>{{ $service->title }}</h3><details class="mobile-card-more"><summary><span>Quick details</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary><p>{{ $service->description }}</p></details><a href="{{ route('services.show', $service->slug) }}">Explore this service <span>↗</span></a></div>
                        </article>
                    @endforeach
                </div>
                @if($services->hasPages())<div class="company-pagination">{{ $services->links() }}</div>@endif
            @else
                <div class="company-empty-state"><span class="eyebrow">LET’S START WITH YOUR GOAL</span><h3>Tell us what you’re trying to improve.</h3><p>We’ll help you explore an appropriate technology approach and next step.</p><a class="button" href="{{ route('contact', ['type' => 'quote']) }}">Talk with our team <span>↗</span></a></div>
            @endif
        </div>
    </section>

    <section class="service-process-section"><div class="container"><div class="company-section-heading company-section-heading-light"><div><span class="eyebrow eyebrow-light"><i></i> A CLEAR WAY FORWARD</span><h2>A simple path to <em>better work.</em></h2></div><details class="mobile-section-more"><summary><span>Our process</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary><p>Work collaboratively with our team and make informed decisions at every step.</p></details></div><div class="service-process-grid"><article><span>01</span><h3>Understand</h3><details class="mobile-card-more"><summary><span>What happens</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary><p>We discuss your goals, users, current systems, and constraints.</p></details></article><article><span>02</span><h3>Plan</h3><details class="mobile-card-more"><summary><span>What happens</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary><p>We agree on scope, priorities, delivery approach, and expectations.</p></details></article><article><span>03</span><h3>Build</h3><details class="mobile-card-more"><summary><span>What happens</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary><p>We implement the solution and integrate it with the work around it.</p></details></article><article><span>04</span><h3>Improve</h3><details class="mobile-card-more"><summary><span>What happens</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary><p>We plan for handover, ongoing support, and future improvements.</p></details></article></div></div></section>

    <section class="company-cta"><div class="container company-cta-inner"><div><span class="eyebrow eyebrow-light"><i></i> HAVE A CHALLENGE IN MIND?</span><h2>Let’s work out the <em>right next step.</em></h2><p>Share what you want to achieve and we’ll help you explore the options.</p></div><a class="button button-white" href="{{ route('contact', ['type' => 'quote']) }}">Start a conversation <span>↗</span></a></div></section>
@endsection
