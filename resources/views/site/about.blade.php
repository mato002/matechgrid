@extends('site.layout')

@section('title', 'About '.$company.' | Business Technology Partner')
@section('description', 'Learn about '.$company.', our business-first approach to software, technology services, and practical digital solutions.')

@section('content')
    <section class="about-hero">
        <div class="container about-hero-layout">
            <div class="about-hero-copy"><div class="breadcrumbs"><a href="{{ route('home') }}">Home</a><span>/</span>About</div><span class="eyebrow"><i></i> ABOUT {{ mb_strtoupper($company) }}</span><h1>Technology should make <em>work better.</em></h1><p>We bring business understanding and technology together to help organizations solve operational challenges, serve people better, and move forward with confidence.</p><a class="button" href="{{ route('contact', ['type' => 'quote']) }}">Talk with our team <span>↗</span></a></div>
            <div class="about-hero-visual about-hero-photo">
                @if($aboutHeroImage)
                    <img class="about-hero-photo-image" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($aboutHeroImage) }}" alt="{{ $company }} team collaborating on business technology" fetchpriority="high">
                @else
                    <img class="about-hero-photo-image" src="https://images.pexels.com/photos/4623089/pexels-photo-4623089.jpeg?auto=compress&amp;cs=tinysrgb&amp;w=1400" alt="A diverse team discussing ideas around a laptop" fetchpriority="high">
                @endif
                <div class="about-photo-overlay"><span>BUSINESS FIRST. TECHNOLOGY WITH PURPOSE.</span><strong>Build for the way<br>people work.</strong><small>Thoughtful software. Practical progress.</small></div>
                @unless($aboutHeroImage)<a class="about-photo-credit" href="https://www.pexels.com/photo/people-working-in-office-4623089/" target="_blank" rel="noopener">Photo by Ketut Subiyanto / Pexels</a>@endunless
            </div>
        </div>
    </section>

    <section class="about-intro-section"><div class="container about-intro-grid"><div><span class="eyebrow"><i></i> WHO WE ARE</span><h2>Good technology starts by understanding <em>your business.</em></h2></div><div><p class="about-lead">{{ $company }} develops business software and delivers technology services with a practical goal: make useful improvements to the way organizations work.</p><p>That can mean adapting a product, building an application, connecting systems, or improving a process. We focus on the need first and shape the solution around the people who will use it.</p><a class="service-text-link" href="{{ route('services.index') }}">Explore how we help <span>↗</span></a></div></div></section>

    <section class="about-principles-section"><div class="container"><div class="company-section-heading"><div><span class="eyebrow"><i></i> WHAT GUIDES OUR WORK</span><h2>Practical, thoughtful, <em>collaborative.</em></h2></div><p>Our principles keep the focus on your business goals and the people who depend on the solution.</p></div><div class="about-principles-grid"><article><span>01</span><h3>Business before technology</h3><p>We start with the challenge and the outcome you want, then choose an appropriate technical path.</p></article><article><span>02</span><h3>Clear collaboration</h3><p>We make scope, decisions, and next steps understandable throughout the engagement.</p></article><article><span>03</span><h3>Useful by design</h3><p>We consider how a solution fits real workflows, users, and existing systems.</p></article><article><span>04</span><h3>Room to grow</h3><p>We consider maintainability and future needs as we plan and deliver the work.</p></article></div></div></section>

    <section class="about-approach-section"><div class="container"><div class="company-section-heading"><div><span class="eyebrow"><i></i> HOW WE WORK</span><h2>A considered path from <em>need to delivery.</em></h2></div><p>Every project is different. The steps below provide a shared structure that can adapt to the work.</p></div><div class="about-approach-grid"><article><span>01</span><h3>Discover</h3><p>Understand the goals, users, current processes, and constraints.</p></article><article><span>02</span><h3>Plan</h3><p>Set priorities, agree on scope, and choose the delivery approach.</p></article><article><span>03</span><h3>Design and build</h3><p>Create and connect a solution around the agreed requirements.</p></article><article><span>04</span><h3>Improve</h3><p>Handover, support, and ongoing improvements help the solution stay useful.</p></article></div></div></section>

    @if($services->isNotEmpty())
        <section class="about-services-section"><div class="container"><div class="company-section-heading"><div><span class="eyebrow"><i></i> WHAT WE DO</span><h2>Technology for your <em>next move.</em></h2></div><a class="service-text-link" href="{{ route('services.index') }}">View all services <span>↗</span></a></div><div class="about-service-list">@foreach($services as $service)<a href="{{ route('services.show', $service->slug) }}"><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><strong>{{ $service->title }}</strong><small>{{ $service->description }}</small><i>↗</i></a>@endforeach</div></div></section>
    @endif

    <section class="company-cta"><div class="container company-cta-inner"><div><span class="eyebrow eyebrow-light"><i></i> LET’S TALK</span><h2>Bring us the challenge. <em>We’ll start with the work.</em></h2><p>Tell us what your organization wants to improve and we’ll talk through a practical way forward.</p></div><a class="button button-white" href="{{ route('contact') }}">Contact {{ $company }} <span>↗</span></a></div></section>
@endsection
