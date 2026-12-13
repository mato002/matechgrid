@extends('admin.layout')

@section('title', 'Brand · '.$product->name)
@section('content')
<div class="admin-heading">
    <div><span class="eyebrow">PRODUCT IDENTITY</span><h1>{{ $product->name }} branding</h1><p>These settings belong only to this product and do not change the corporate website or other products.</p></div>
    <a class="text-link" href="{{ route('admin.product-branding.index') }}">← All product brands</a>
</div>

<div class="admin-detail-grid">
    <section class="admin-box">
        <h2>Brand preview</h2>
        <div class="product-brand-preview" style="--product-primary:{{ $product->brand_primary_color ?: '#087beb' }};--product-secondary:{{ $product->brand_secondary_color ?: '#102b70' }};font-family:'{{ $product->brand_font_family ?: 'Open Sans' }}',sans-serif">
            <div class="product-brand-preview-lockup">
                @if($product->brand_logo_path)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->brand_logo_path) }}" alt="{{ $product->name }} logo">
                @else
                    <span class="product-brand-monogram">{{ mb_strtoupper(mb_substr($product->name, 0, 2)) }}</span>
                @endif
                <div><strong>{{ $product->name }}</strong><small>By MatechGrid Softwares</small></div>
            </div>
            <div class="product-brand-preview-swatches"><span>Primary</span><i style="background:var(--product-primary)"></i><span>Secondary</span><i style="background:var(--product-secondary)"></i></div>
        </div>
        <div class="product-app-preview-grid" style="--product-primary:{{ $product->brand_primary_color ?: '#087beb' }};--product-secondary:{{ $product->brand_secondary_color ?: '#102b70' }};font-family:'{{ $product->brand_font_family ?: 'Open Sans' }}',sans-serif">
            <div class="product-login-preview">
                <div class="product-preview-lockup">@if($product->brand_logo_dark_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->brand_logo_dark_path) }}" alt="">@elseif($product->brand_logo_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->brand_logo_path) }}" alt="">@else<span>{{ mb_strtoupper(mb_substr($product->name, 0, 2)) }}</span>@endif</div>
                <b>Welcome back</b><small>Sign in to {{ $product->name }}</small><i></i><i></i><strong>Sign in</strong><em>By MatechGrid Softwares</em>
            </div>
            <div class="product-dashboard-preview">
                <aside>@if($product->brand_logo_light_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->brand_logo_light_path) }}" alt="">@elseif($product->brand_icon_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->brand_icon_path) }}" alt="">@else<span>{{ mb_strtoupper(mb_substr($product->name, 0, 2)) }}</span>@endif<small>Overview</small><small>Reports</small></aside>
                <div><b>{{ $product->name }} dashboard</b><section><i></i><i></i><i></i></section><em>By MatechGrid Softwares</em></div>
            </div>
        </div>
        <p class="form-footnote">The product manifest lets its independently deployed login and dashboard use these same values without changing other products.</p>
    </section>

    <section class="admin-box">
        <h2>Assets and appearance</h2>
        <form class="admin-form" method="post" enctype="multipart/form-data" action="{{ route('admin.product-branding.update', $product) }}">
            @csrf @method('PUT')

            @foreach([
                'brand_logo' => ['Product logo', 'brand_logo_path', 'Primary logo for the public catalogue and product screens.'],
                'brand_icon' => ['Product icon (square)', 'brand_icon_path', 'Square PNG or WebP used for compact app marks.'],
                'brand_favicon' => ['Product favicon (square)', 'brand_favicon_path', 'Square PNG or WebP used in the deployed product app browser tab.'],
                'brand_logo_light' => ['Light logo variant', 'brand_logo_light_path', 'Use on dark product surfaces.'],
                'brand_logo_dark' => ['Dark logo variant', 'brand_logo_dark_path', 'Use on light product surfaces.'],
            ] as $field => [$label, $path, $hint])
                <label class="full product-brand-asset-field">{{ $label }}<small>{{ $hint }}</small>
                    <input type="file" name="{{ $field }}" accept="image/png,image/jpeg,image/webp">
                    @if($product->{$path})
                        <span class="product-brand-current-asset"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->{$path}) }}" alt="Current {{ strtolower($label) }}"><span>Current asset</span></span>
                        <span class="product-brand-remove"><input type="checkbox" name="remove_{{ $field }}" value="1"> Remove this asset</span>
                    @endif
                    @error($field)<small class="admin-error-text">{{ $message }}</small>@enderror
                </label>
            @endforeach

            <label>Primary colour<input type="color" name="brand_primary_color" value="{{ old('brand_primary_color', $product->brand_primary_color ?: '#087beb') }}"><small>Used for product actions, highlights, and active states.</small>@error('brand_primary_color')<small class="admin-error-text">{{ $message }}</small>@enderror</label>
            <label>Secondary colour<input type="color" name="brand_secondary_color" value="{{ old('brand_secondary_color', $product->brand_secondary_color ?: '#102b70') }}"><small>Used for headings, navigation, and supporting elements.</small>@error('brand_secondary_color')<small class="admin-error-text">{{ $message }}</small>@enderror</label>
            <label class="full">Product typography<select name="brand_font_family"><option value="">Use Open Sans</option>@foreach($fonts as $font)<option value="{{ $font }}" @selected(old('brand_font_family', $product->brand_font_family) === $font)>{{ $font }}</option>@endforeach</select><small>The font choice is included in the product manifest; it is applied only inside that product application.</small>@error('brand_font_family')<small class="admin-error-text">{{ $message }}</small>@enderror</label>
            <div class="full product-brand-endorsement">Parent-company endorsement <strong>By MatechGrid Softwares</strong><small>This endorsement remains visible across product catalogue branding.</small></div>
            <button class="button full" type="submit">Save {{ $product->name }} branding <span>↗</span></button>
        </form>
    </section>
</div>
@endsection
