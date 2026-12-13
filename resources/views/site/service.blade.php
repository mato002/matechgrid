@extends('site.layout')
@section('title',$service->seo_title ?: $service->title.' | MatechGrid Softwares')
@section('description',$service->seo_description ?: $service->description)
@section('og_image',$service->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($service->image) : '')
@section('content')
    <section class="service-detail-hero">
        <div class="container">
            <div class="breadcrumbs"><a href="{{ route('home') }}">Home</a><span>/</span><a href="{{ route('services.index') }}">Services</a><span>/</span>{{ $service->title }}</div>
            <span class="eyebrow"><i></i> MATECHGRID SERVICES</span>
            <h1>{{ $service->title }}</h1>
            <p class="service-detail-intro">{{ $service->description }}</p>
        </div>
    </section>
    <section class="service-detail-body">
        <div class="container service-detail-layout">
            <div class="service-detail-art">
                @if($service->image)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($service->image) }}" alt="{{ $service->title }}" loading="lazy">
                @else
                    <img src="https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&amp;fit=crop&amp;w=1400&amp;q=84" alt="Software development workspace" loading="lazy">
                @endif
            </div>
            <div class="service-detail-copy"><span class="eyebrow"><i></i> OUR APPROACH</span><h2>Start with the outcome <em>you need.</em></h2><p class="service-detail-lead">{{ $service->details ?: $service->description }}</p><p>We clarify requirements and scope with you before work begins, then agree on delivery, integration, and ongoing support in a way that fits the project.</p><a class="button" href="{{ route('contact', ['type' => 'quote', 'product' => $service->title]) }}">Discuss this service <span>↗</span></a></div>
        </div>
    </section>
    <section class="service-process-section"><div class="container"><div class="company-section-heading company-section-heading-light"><div><span class="eyebrow eyebrow-light"><i></i> WORKING TOGETHER</span><h2>Clear steps. Shared <em>understanding.</em></h2></div><p>We keep you involved as the work moves from requirements to delivery and support.</p></div><div class="service-process-grid"><article><span>01</span><h3>Discuss your needs</h3><p>Share your goals, workflows, and the challenges you want to solve.</p></article><article><span>02</span><h3>Agree on a plan</h3><p>Confirm scope, priorities, timeline, and delivery approach together.</p></article><article><span>03</span><h3>Deliver the work</h3><p>Build, connect, and review the solution against the agreed needs.</p></article><article><span>04</span><h3>Plan what follows</h3><p>Discuss handover, support, and any improvements that come next.</p></article></div></div></section>
@endsection
