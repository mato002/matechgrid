@extends('admin.layout')

@section('content')
    @php($title = $kind === 'products' ? $item->name : $item->title)
    <div class="admin-heading">
        <div>
            <span class="eyebrow">{{ $kind === 'products' ? 'PRODUCT CATALOGUE' : 'SERVICE CATALOGUE' }}</span>
            <h1>{{ $title }}</h1>
        </div>
        <div class="admin-detail-actions">
            <a class="button button-small" data-admin-modal data-modal-title="Edit {{ $title }}" href="{{ route('admin.catalog.edit', [$kind, $item->id]) }}">Edit</a>
            <a class="text-link" href="{{ $publicUrl }}" target="_blank" rel="noopener">View public page ↗</a>
            <a class="text-link" href="{{ route('admin.catalog.index', $kind) }}">← Back to {{ $kind }}</a>
            <form method="post" action="{{ route('admin.catalog.destroy', [$kind, $item->id]) }}" onsubmit="return confirm('Delete this {{ $kind === 'products' ? 'product' : 'service' }}? This cannot be undone.')">@csrf @method('DELETE')<button class="button button-small button-danger">Delete</button></form>
        </div>
    </div>

    <div class="admin-detail-grid">
        <section class="admin-box admin-detail-main">
            <div class="admin-detail-meta">
                <span class="admin-status-pill {{ $item->published ? 'is-live' : 'is-draft' }}">{{ $item->published ? 'Published' : 'Draft' }}</span>
                @if ($kind === 'products')
                    <span class="admin-status-pill">{{ $item->availability }}</span>
                    @if ($item->category)<span class="admin-status-pill">{{ $item->category->name }}</span>@endif
                @endif
            </div>
            @if ($item->image)
                <img class="admin-detail-hero" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image) }}" alt="{{ $title }}">
            @elseif ($kind === 'services')
                <img class="admin-detail-hero" src="https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&amp;fit=crop&amp;w=1400&amp;q=84" alt="Default preview for {{ $title }}">
                <p class="admin-detail-image-note" style="margin:-10px 0 12px;color:#78869a;font-size:12px">No service image has been uploaded. This is the same default preview shown on the public service page. Use Edit to add a service image.</p>
            @endif
            <h2>{{ $kind === 'products' ? 'Overview' : 'Service overview' }}</h2>
            @if ($kind === 'products')
                <p class="admin-detail-copy">{{ $item->short_description }}</p>
                <div class="admin-detail-copy">{{ $item->description ?: 'No full description has been added.' }}</div>
                @if ($item->target_customers)<h3>Target customers</h3><div class="admin-detail-copy">{{ $item->target_customers }}</div>@endif
                @if ($item->deployment_options)<h3>Deployment options</h3><div class="admin-detail-copy">{{ $item->deployment_options }}</div>@endif
            @else
                <div class="admin-detail-copy">{{ $item->description }}</div>
                @if ($item->details)<h3>Detailed content</h3><div class="admin-detail-copy">{{ $item->details }}</div>@endif
            @endif
        </section>

        <aside class="admin-detail-side">
            <section class="admin-box">
                <h2>Record details</h2>
                <dl class="admin-detail-list">
                    <div><dt>URL slug</dt><dd>{{ $item->slug }}</dd></div>
                    <div><dt>Created</dt><dd>{{ $item->created_at->format('d M Y, H:i') }}</dd></div>
                    <div><dt>Last updated</dt><dd>{{ $item->updated_at->format('d M Y, H:i') }}</dd></div>
                    <div><dt>SEO title</dt><dd>{{ $item->seo_title ?: 'Using the page title' }}</dd></div>
                    <div><dt>SEO description</dt><dd>{{ $item->seo_description ?: 'Using the page description' }}</dd></div>
                </dl>
            </section>

            @if ($kind === 'products')
                <section class="admin-box">
                    <h2>Features</h2>
                    @if ($item->features->isNotEmpty())
                        <ul class="admin-detail-bullets">@foreach ($item->features as $feature)<li>{{ $feature->feature }}</li>@endforeach</ul>
                    @else<p>No features have been added yet.</p>@endif
                </section>
                <section class="admin-box">
                    <h2>Product FAQs</h2>
                    @forelse ($item->faqs as $faq)
                        <details class="admin-detail-faq"><summary>{{ $faq->question }}</summary><p>{{ $faq->answer }}</p></details>
                    @empty<p>No product FAQs have been added yet.</p>@endforelse
                </section>
                @if ($item->images->isNotEmpty())
                    <section class="admin-box"><h2>Gallery</h2><div class="admin-detail-gallery">@foreach ($item->images as $image)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->path) }}" alt="{{ $title }} screenshot">@endforeach</div></section>
                @endif
            @endif
        </aside>
    </div>
@endsection
