@extends('admin.layout')

@section('content')
    <div class="admin-heading">
        <div>
            <span class="eyebrow">SEARCH OPTIMIZATION</span>
            <h1>Page SEO</h1>
        </div>
    </div>

    <p>Configure metadata for public pages. Robots defaults remain indexable. Product, project, and article metadata is managed on each content entry.</p>

    <div class="admin-seo-grid">
        @foreach ($pages as $key => $label)
            @php($item = $seo->get($key))
            <section class="admin-box admin-seo-card">
                <h2>{{ $label }}</h2>
                <form class="admin-form" method="post" enctype="multipart/form-data" action="{{ route('admin.seo.update', $key) }}">
                    @csrf
                    @method('PUT')
                    <label>Page title<input name="title" value="{{ $item?->title ?: (config('seo.pages')[$key]['title'] ?? '') }}"></label>
                    <label>Meta description<textarea name="description">{{ $item?->description ?: (config('seo.pages')[$key]['description'] ?? '') }}</textarea></label>
                    <label>Canonical URL<input type="url" name="canonical_url" value="{{ $item?->canonical_url }}"></label>
                    <label>Robots directive
                        <select name="robots">
                            @foreach (['index,follow', 'index,nofollow', 'noindex,follow', 'noindex,nofollow'] as $robot)
                                <option @selected(($item?->robots ?: 'index,follow') === $robot)>{{ $robot }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Open Graph image
                        <input type="file" name="og_image" accept="image/*">
                        @if ($item?->og_image)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->og_image) }}" alt="Current Open Graph image" style="display:block;width:140px;height:90px;object-fit:cover;margin-top:8px">
                            <span><input type="checkbox" name="remove_og_image" value="1"> Remove current image</span>
                        @endif
                    </label>
                    <button class="button button-small">Save {{ $label }} SEO</button>
                </form>
            </section>
        @endforeach
    </div>
@endsection
