@extends('site.layout')

@php($productImagePath = $product->image ?: $product->images->first()?->path)

@section('title', $product->seo_title ?: $product->name.' | MatechGrid Softwares')
@section('description', $product->seo_description ?: $product->short_description)
@section('og_image', $productImagePath ? \Illuminate\Support\Facades\Storage::disk('public')->url($productImagePath) : '')

@section('content')
    <section class="product-detail-hero">
        <div class="container">
            <nav class="breadcrumbs product-detail-breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('products.index') }}">Products</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $product->name }}</span>
            </nav>

            <div class="product-detail-hero-grid">
                <div class="product-detail-hero-copy">
                    <span class="product-detail-category">{{ $product->category?->name ?? 'Business software' }}</span>
                    <div class="product-detail-brand-lockup" style="--product-primary:{{ $product->brand_primary_color ?: '#087beb' }};--product-secondary:{{ $product->brand_secondary_color ?: '#102b70' }};--product-font:'{{ $product->brand_font_family ?: 'Open Sans' }}'">
                        @if($product->brand_logo_dark_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->brand_logo_dark_path) }}" alt="{{ $product->name }} logo">
                        @elseif($product->brand_logo_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->brand_logo_path) }}" alt="{{ $product->name }} logo">
                        @elseif($product->brand_icon_path)
                            <img class="product-detail-icon" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->brand_icon_path) }}" alt="{{ $product->name }} icon">
                        @else
                            <span class="product-detail-monogram" aria-hidden="true">{{ mb_strtoupper(mb_substr($product->name, 0, 2)) }}</span>
                        @endif
                        <div class="product-detail-brand-copy">
                            <h1>{{ $product->name }}</h1>
                            <span>By MatechGrid Softwares</span>
                        </div>
                    </div>

                    <p class="product-detail-short-description">{{ $product->short_description }}</p>
                    <div class="product-detail-meta">
                        <span class="product-detail-availability">{{ $product->availability }}</span>
                        @if($product->category)<span>{{ $product->category->name }}</span>@endif
                    </div>
                    <div class="actions product-detail-actions">
                        <a class="button" href="{{ route('contact', ['type' => 'demo', 'product' => $product->name]) }}">Request a demo <span aria-hidden="true">↗</span></a>
                        <a class="button button-outline" href="{{ route('contact', ['type' => 'quote', 'product' => $product->name]) }}">Request a quote</a>
                        @if($product->product_url)
                            <a class="button button-product-launch" href="{{ $product->product_url }}" target="_blank" rel="noopener noreferrer">Open product <span aria-hidden="true">↗</span></a>
                        @endif
                    </div>
                </div>

                <div class="product-detail-hero-art">
                    @if($productImagePath)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($productImagePath) }}" alt="{{ $product->name }} product preview" fetchpriority="high">
                    @else
                        <div class="product-detail-preview-card">
                            <span class="product-detail-preview-label">PRODUCT PREVIEW</span>
                            <span class="product-detail-preview-monogram" style="background:{{ $product->brand_primary_color ?: '#087beb' }}">{{ mb_strtoupper(mb_substr($product->name, 0, 2)) }}</span>
                            <strong>{{ $product->name }}</strong>
                            <small>By MatechGrid Softwares</small>
                            <div><span>Plan</span><span>Build</span><span>Grow</span></div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="product-detail-overview">
        <div class="container product-detail-overview-grid">
            <div class="product-detail-overview-copy">
                <span class="product-detail-section-kicker">PRODUCT OVERVIEW</span>
                <h2>Designed around <em>your operations.</em></h2>
                <div class="product-detail-description">{{ $product->description ?: $product->short_description }}</div>
            </div>
            <aside class="product-detail-facts" aria-label="Product details">
                <span class="product-detail-section-kicker">AT A GLANCE</span>
                <dl>
                    @if($product->category)<div><dt>Category</dt><dd>{{ $product->category->name }}</dd></div>@endif
                    <div><dt>Availability</dt><dd>{{ $product->availability }}</dd></div>
                    <div><dt>Provider</dt><dd>MatechGrid Softwares</dd></div>
                </dl>
            </aside>
        </div>
    </section>

    @if($product->features->isNotEmpty())
        <section class="product-detail-section product-detail-capabilities">
            <div class="container">
                <div class="product-detail-section-heading">
                    <span class="product-detail-section-kicker">CAPABILITIES</span>
                    <h2>What the system helps you do</h2>
                </div>
                <div class="product-detail-feature-grid">
                    @foreach($product->features as $feature)
                        <article>
                            <span>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <h3>{{ $feature->feature }}</h3>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if($product->target_customers || $product->deployment_options)
        <section class="product-detail-section product-detail-fit">
            <div class="container product-detail-fit-grid">
                @if($product->target_customers)
                    <article>
                        <span class="product-detail-section-kicker">WHO IT SUPPORTS</span>
                        <h2>Built for your team.</h2>
                        <p>{{ $product->target_customers }}</p>
                    </article>
                @endif
                @if($product->deployment_options)
                    <article>
                        <span class="product-detail-section-kicker">DEPLOYMENT</span>
                        <h2>Fits your environment.</h2>
                        <p>{{ $product->deployment_options }}</p>
                    </article>
                @endif
            </div>
        </section>
    @endif

    @if($product->faqs->isNotEmpty())
        <section class="product-detail-section product-detail-faq-section">
            <div class="container product-detail-faq-layout">
                <div class="product-detail-section-heading">
                    <span class="product-detail-section-kicker">COMMON QUESTIONS</span>
                    <h2>Good to know.</h2>
                </div>
                <div class="product-detail-faq-list">
                    @foreach($product->faqs as $faq)
                        <details>
                            <summary>{{ $faq->question }}<span aria-hidden="true">+</span></summary>
                            <p>{{ $faq->answer }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if($product->images->isNotEmpty())
        <section class="product-detail-section product-detail-gallery-section">
            <div class="container">
                <div class="product-detail-section-heading">
                    <span class="product-detail-section-kicker">INSIDE THE PRODUCT</span>
                    <h2>See it in action.</h2>
                </div>
                <div class="product-detail-gallery">
                    @foreach($product->images as $image)
                        <figure>
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->path) }}" alt="{{ $product->name }} screen {{ $loop->iteration }}" loading="lazy">
                            <figcaption>{{ $product->name }} · Screen {{ $loop->iteration }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if($related->isNotEmpty())
        <section class="section section-muted product-detail-related">
            <div class="container">
                <div class="section-head">
                    <div><span class="eyebrow">KEEP EXPLORING</span><h2>Related <em>solutions.</em></h2></div>
                    <a class="text-link" href="{{ route('products.index') }}">All products <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div class="card-grid">
                    @foreach($related as $item)
                        <article class="product-card" style="--product-primary:{{ $item->brand_primary_color ?: '#087beb' }};--product-secondary:{{ $item->brand_secondary_color ?: '#102b70' }};--product-font:'{{ $item->brand_font_family ?: 'Open Sans' }}'">
                            <div class="product-visual"><span class="visual-icon" aria-hidden="true"><i class="fa-solid {{ $item->catalogueIcon() }}"></i></span></div>
                            <div class="card-content">
                                <div class="product-brand-lockup">
                                    @if($item->brand_logo_path)
                                        <img class="product-brand-logo" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->brand_logo_path) }}" alt="{{ $item->name }} logo" loading="lazy">
                                    @elseif($item->brand_icon_path)
                                        <img class="product-brand-logo product-brand-icon" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->brand_icon_path) }}" alt="{{ $item->name }} icon" loading="lazy">
                                    @else
                                        <span class="product-brand-monogram">{{ mb_strtoupper(mb_substr($item->name, 0, 2)) }}</span>
                                    @endif
                                    <div class="product-brand-lockup-copy"><strong>{{ $item->name }}</strong><small>By MatechGrid Softwares</small></div>
                                </div>
                                <p>{{ $item->short_description }}</p>
                                <a class="text-link" href="{{ route('products.show', $item->slug) }}">View details <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                                @if($item->product_url)<a class="home-product-launch-link" href="{{ $item->product_url }}" target="_blank" rel="noopener noreferrer">Open product ↗</a>@endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
