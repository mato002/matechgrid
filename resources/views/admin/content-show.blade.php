@extends('admin.layout')

@section('content')
    @php($title = $item->title ?? $item->question ?? $item->name)
    @php($kindLabel = ['projects'=>'Portfolio project','posts'=>'Blog article','faqs'=>'FAQ','testimonials'=>'Testimonial','industries'=>'Industry'][$kind])
    <div class="admin-heading">
        <div><span class="eyebrow">CONTENT MANAGEMENT · {{ strtoupper($kindLabel) }}</span><h1>{{ $title }}</h1></div>
        <div class="admin-detail-actions">
            <a class="button button-small" data-admin-modal data-modal-title="Edit {{ $title }}" href="{{ route('admin.content.edit', [$kind, $item->id]) }}">Edit</a>
            @if ($publicUrl)<a class="text-link" href="{{ $publicUrl }}" target="_blank" rel="noopener">View public page ↗</a>@endif
            <a class="text-link" href="{{ route('admin.content.index', $kind) }}">← Back to {{ $kindLabel }}s</a>
            <form method="post" action="{{ route('admin.content.destroy', [$kind, $item->id]) }}" onsubmit="return confirm('Delete this {{ strtolower($kindLabel) }}? This cannot be undone.')">@csrf @method('DELETE')<button class="button button-small button-danger">Delete</button></form>
        </div>
    </div>

    <div class="admin-detail-grid">
        <section class="admin-box admin-detail-main">
            <div class="admin-detail-meta">
                @if ($kind === 'posts')
                    <span class="admin-status-pill {{ $item->status === 'published' ? 'is-live' : 'is-draft' }}">{{ ucfirst($item->status) }}</span>
                    @if ($item->category)<span class="admin-status-pill">{{ $item->category->name }}</span>@endif
                    @if ($item->published_at)<span class="admin-status-pill">Published {{ $item->published_at->format('d M Y') }}</span>@endif
                @elseif ($kind === 'testimonials')
                    <span class="admin-status-pill {{ $item->approved ? 'is-live' : 'is-draft' }}">{{ $item->approved ? 'Approved' : 'Needs approval' }}</span>
                    <span class="admin-status-pill">{{ $item->published ? 'Visible publicly' : 'Hidden' }}</span>
                @else
                    <span class="admin-status-pill {{ $item->published ? 'is-live' : 'is-draft' }}">{{ $item->published ? 'Published' : 'Draft' }}</span>
                @endif
            </div>

            @if ($item->image)
                <img class="admin-detail-hero" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image) }}" alt="{{ $title }}">
            @endif

            @if ($kind === 'projects')
                <h2>Project overview</h2><div class="admin-detail-copy">{{ $item->description }}</div>
                @if ($item->problem)<h3>Problem addressed</h3><div class="admin-detail-copy">{{ $item->problem }}</div>@endif
                @if ($item->solution)<h3>Solution implemented</h3><div class="admin-detail-copy">{{ $item->solution }}</div>@endif
                <dl class="admin-detail-list">
                    @if ($item->category)<div><dt>Category</dt><dd>{{ $item->category }}</dd></div>@endif
                    @if ($item->client_name)<div><dt>Client</dt><dd>{{ $item->client_name }}</dd></div>@endif
                    @if ($item->url)<div><dt>Project URL</dt><dd><a href="{{ $item->url }}" target="_blank" rel="noopener">{{ $item->url }}</a></dd></div>@endif
                </dl>
                @if ($item->technologies)<h3>Technologies</h3><div class="admin-detail-meta">@foreach ($item->technologies as $technology)<span class="admin-status-pill">{{ $technology }}</span>@endforeach</div>@endif
                @if ($item->images->isNotEmpty())<h3>Project gallery</h3><div class="admin-detail-gallery">@foreach ($item->images as $image)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->path) }}" alt="{{ $title }} screenshot">@endforeach</div>@endif
            @elseif ($kind === 'posts')
                @if ($item->excerpt)<h2>Article summary</h2><p class="admin-detail-copy">{{ $item->excerpt }}</p>@endif
                <h2>Article body</h2><div class="admin-detail-copy">{{ $item->body }}</div>
                <dl class="admin-detail-list">
                    <div><dt>Author</dt><dd>{{ $item->author?->name ?? 'Unknown' }}</dd></div>
                    <div><dt>Category</dt><dd>{{ $item->category?->name ?? 'Uncategorized' }}</dd></div>
                    <div><dt>Featured</dt><dd>{{ $item->featured ? 'Yes' : 'No' }}</dd></div>
                </dl>
            @elseif ($kind === 'faqs')
                <h2>Answer</h2><div class="admin-detail-copy">{{ $item->answer }}</div>
                <dl class="admin-detail-list"><div><dt>Display order</dt><dd>{{ $item->sort_order }}</dd></div></dl>
            @elseif ($kind === 'testimonials')
                @if ($item->image)<img class="admin-detail-avatar" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image) }}" alt="{{ $item->name }}">@endif
                <blockquote class="admin-detail-quote">“{{ $item->quote }}”</blockquote>
                <p class="admin-detail-copy">{{ $item->role }}@if ($item->company), {{ $item->company }}@endif</p>
            @else
                <h2>Industry overview</h2><div class="admin-detail-copy">{{ $item->description }}</div>
                @if ($item->challenges)<h3>Common challenges</h3><div class="admin-detail-copy">{{ $item->challenges }}</div>@endif
                @if ($item->solutions)<h3>Relevant solutions</h3><div class="admin-detail-copy">{{ $item->solutions }}</div>@endif
            @endif
        </section>

        <aside class="admin-detail-side">
            <section class="admin-box"><h2>Record details</h2><dl class="admin-detail-list">
                <div><dt>Record type</dt><dd>{{ $kindLabel }}</dd></div>
                @if ($item->slug)<div><dt>URL slug</dt><dd>{{ $item->slug }}</dd></div>@endif
                <div><dt>Created</dt><dd>{{ $item->created_at->format('d M Y, H:i') }}</dd></div>
                <div><dt>Last updated</dt><dd>{{ $item->updated_at->format('d M Y, H:i') }}</dd></div>
                @if (isset($item->seo_title))<div><dt>SEO title</dt><dd>{{ $item->seo_title ?: 'Using the page title' }}</dd></div>@endif
                @if (isset($item->seo_description))<div><dt>SEO description</dt><dd>{{ $item->seo_description ?: 'Using the page summary' }}</dd></div>@endif
            </dl></section>
        </aside>
    </div>
@endsection
