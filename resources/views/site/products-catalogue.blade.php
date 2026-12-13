@extends('site.layout')

@section('title', 'Business Software Products | MatechGrid Softwares')
@section('description', 'Explore MatechGrid business software for finance, operations, property, retail, and more. Find a solution for your workflow or request a tailored demonstration.')

@section('content')
    @php($hasFilters = request()->filled('q') || request()->filled('category') || request()->filled('availability') || $sort !== 'featured')

    <section class="products-hero">
        <div class="container products-hero-layout">
            <div class="products-hero-copy">
                <div class="breadcrumbs"><a href="{{ route('home') }}">Home</a><span>/</span>Products</div>
                <span class="eyebrow"><i></i> THE MATECHGRID PRODUCT SUITE</span>
                <h1>Business systems built around <em>your work.</em></h1>
                <p>Explore practical software for the workflows your team depends on. Choose a product that fits your needs, then shape the details to fit your operation.</p>
                <div class="products-hero-actions">
                    <a class="button" href="#product-catalogue">Explore products <span>↓</span></a>
                    <a class="products-hero-link" href="{{ route('contact', ['type' => 'quote']) }}">Talk to our team <span>↗</span></a>
                </div>
            </div>

            <div class="products-hero-panel" aria-label="MatechGrid software catalogue overview">
                <div class="products-hero-panel-top"><span class="products-brand-mark">M<span>•</span></span><div><strong>MatechGrid products</strong><small>Software for connected operations</small></div><span class="products-hero-panel-menu">···</span></div>
                <div class="products-hero-panel-body">
                    <span class="products-hero-panel-label">THE CATALOGUE</span>
                    <strong>Business software.<br>More ways to move forward.</strong>
                    <p>Explore solutions by business need, category, and availability.</p>
                    <div class="products-hero-categories">@foreach($categories->where('products_count', '>', 0)->take(4) as $category)<span>{{ $category->name }}</span>@endforeach</div>
                </div>
                <div class="products-hero-panel-bottom"><span><i></i> {{ number_format($catalogStats['products']) }} published {{ \Illuminate\Support\Str::plural('solution', $catalogStats['products']) }}</span><a href="#product-catalogue" aria-label="Browse the product catalogue">↘</a></div>
            </div>
        </div>
        <div class="container products-proof-row">
            <div><span class="products-proof-icon">01</span><span><strong>Start with a clear need</strong><small>Browse by category and business workflow.</small></span></div>
            <div><span class="products-proof-icon">02</span><span><strong>Choose your starting point</strong><small>Available, customizable, or coming soon.</small></span></div>
            <div><span class="products-proof-icon">03</span><span><strong>Shape the right fit</strong><small>Talk through your requirements with our team.</small></span></div>
        </div>
    </section>

    <section class="products-catalogue" id="product-catalogue">
        <div class="container">
            <div class="products-section-heading">
                <div><span class="eyebrow"><i></i> EXPLORE THE CATALOGUE</span><h2>Find the system that fits <em>your work.</em></h2></div>
                <p>Search products, narrow the list, and open any solution for its features, deployment options, and FAQs.</p>
            </div>

            <form class="products-filter-panel" method="get" action="{{ route('products.index') }}">
                <label class="products-search-field"><span>Search the catalogue</span><span class="products-search-control"><span aria-hidden="true">⌕</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Try a product, feature, or workflow" aria-label="Search product names, descriptions, and features"></span></label>
                <label><span>Category</span><select name="category"><option value="">All categories</option>@foreach($categories->where('products_count', '>', 0) as $category)<option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }} ({{ $category->products_count }})</option>@endforeach</select></label>
                <label><span>Availability</span><select name="availability"><option value="">All availability</option>@foreach($availabilityOptions as $availability)<option value="{{ $availability }}" @selected(request('availability') === $availability)>{{ $availability }}</option>@endforeach</select></label>
                <label><span>Sort by</span><select name="sort"><option value="featured" @selected($sort === 'featured')>Featured first</option><option value="newest" @selected($sort === 'newest')>Recently added</option><option value="name" @selected($sort === 'name')>Name A–Z</option></select></label>
                <button class="button products-filter-submit" type="submit">Find products <span>→</span></button>
            </form>

            <nav class="products-category-shortcuts" aria-label="Browse product categories">
                <span>Browse by category</span>
                <a href="{{ route('products.index') }}" @class(['is-active' => !request('category')])>All products</a>
                @foreach($categories->where('products_count', '>', 0) as $category)
                    <a href="{{ route('products.index', array_filter(['category' => $category->slug, 'q' => request('q'), 'availability' => request('availability'), 'sort' => $sort !== 'featured' ? $sort : null])) }}" @class(['is-active' => request('category') === $category->slug])>{{ $category->name }}</a>
                @endforeach
            </nav>

            <div class="products-results-bar">
                <p><strong>{{ $products->total() }}</strong> {{ \Illuminate\Support\Str::plural('product', $products->total()) }}<span> · </span>{{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }} shown</p>
                @if($hasFilters)<a href="{{ route('products.index') }}">Clear all filters <span>×</span></a>@endif
            </div>

            @if($products->isNotEmpty())
                <div class="products-card-grid">
                    @foreach($products as $product)
                        <article class="product-card product-card-premium" style="--card-index: {{ $loop->index }}">
                            <div class="product-visual product-visual-premium visual-{{ $loop->iteration % 3 + 1 }}">
                                @if($product->image)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}" alt="{{ $product->name }}" loading="lazy">
                                    <span class="product-image-scrim"></span>
                                    <span class="product-image-category">{{ $product->category?->name ?? 'Business software' }}</span>
                                @else
                                    <div class="product-preview-window">
                                        <div class="product-preview-top"><span class="products-brand-mark">M<span>•</span></span><span>{{ $product->category?->name ?? 'MATECHGRID SOFTWARE' }}</span><i>···</i></div>
                                        <div class="product-preview-content">
                                            <span class="product-preview-label">SOLUTION OVERVIEW</span>
                                            <strong>{{ \Illuminate\Support\Str::limit($product->name, 38) }}</strong>
                                            <div class="product-preview-divider"></div>
                                            @forelse($product->features->take(2) as $feature)
                                                <span class="product-preview-feature"><i>✓</i>{{ \Illuminate\Support\Str::limit($feature->feature, 37) }}</span>
                                            @empty
                                                <span class="product-preview-feature"><i>✓</i>{{ $product->availability }} solution</span>
                                                <span class="product-preview-feature"><i>✓</i>Explore the product overview</span>
                                            @endforelse
                                        </div>
                                    </div>
                                @endif
                                @if($product->featured)<span class="product-featured-flag"><i>✦</i> Featured solution</span>@endif
                            </div>
                            <div class="product-premium-content">
                                <div class="product-premium-meta"><span>{{ $product->category?->name ?? 'Business software' }}</span><span class="product-availability product-availability-{{ \Illuminate\Support\Str::slug($product->availability) }}"><i></i>{{ $product->availability }}</span></div>
                                <h3>{{ $product->name }}</h3>
                                <p class="product-premium-description">{{ $product->short_description }}</p>
                                @if($product->features->isNotEmpty())
                                    <div class="product-feature-chips">@foreach($product->features->take(2) as $feature)<span>{{ \Illuminate\Support\Str::limit($feature->feature, 28) }}</span>@endforeach</div>
                                @endif
                                <a class="product-card-link" href="{{ route('products.show', $product->slug) }}"><span>Explore solution</span><span aria-hidden="true">↗</span></a>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="products-pagination">{{ $products->links() }}</div>
            @else
                <div class="products-empty-state"><span class="products-empty-icon">⌕</span><div><span class="eyebrow">NO MATCHES YET</span><h3>Try a different search.</h3><p>Clear one or more filters, or tell us what your team needs. We can help you find a starting point.</p><div class="products-hero-actions"><a class="button button-small" href="{{ route('products.index') }}">Show all products</a><a class="products-hero-link" href="{{ route('contact', ['type' => 'quote']) }}">Talk to our team <span>↗</span></a></div></div></div>
            @endif
        </div>
    </section>

    <section class="products-consultation">
        <div class="container products-consultation-inner"><div><span class="eyebrow eyebrow-light"><i></i> NEED A BETTER FIT?</span><h2>Let’s map the right solution to <em>your operation.</em></h2><p>Share the work you want to improve. Our team can walk you through a product, discuss customization, or help scope a tailored solution.</p></div><a class="button button-white" href="{{ route('contact', ['type' => 'quote']) }}">Discuss your requirements <span>↗</span></a></div>
    </section>
@endsection
