@extends('admin.layout')

@section('title', 'Product branding')
@section('content')
<div class="admin-heading">
    <div><span class="eyebrow">PRODUCT IDENTITY</span><h1>Product branding</h1><p>Manage each software product’s identity independently from MatechGrid Softwares.</p></div>
    <a class="button button-outline" href="{{ route('admin.catalog.index', 'products') }}">Back to products</a>
</div>
<div class="admin-box">
    <form class="admin-toolbar" method="get" role="search">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Find a product" aria-label="Find a product">
        <button class="button button-small" type="submit">Search</button>
    </form>
    <table class="admin-table">
        <thead><tr><th>Product</th><th>Brand assets</th><th>Brand colours</th><th>Publication</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($products as $product)
            <tr>
                <td><strong>{{ $product->name }}</strong><br><span>{{ $product->slug }}</span></td>
                <td>
                    @if($product->brand_logo_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->brand_logo_path) }}" alt="{{ $product->name }} logo" style="max-width:130px;max-height:42px;object-fit:contain">@else<span>Logo not set</span>@endif
                    <br><small>{{ collect([$product->brand_icon_path, $product->brand_favicon_path, $product->brand_logo_light_path, $product->brand_logo_dark_path])->filter()->count() }} additional assets</small>
                </td>
                <td><span aria-label="Primary colour" title="Primary colour" style="display:inline-block;width:20px;height:20px;border-radius:50%;background:{{ $product->brand_primary_color ?: '#087beb' }};border:1px solid #cbd5e1"></span> <span aria-label="Secondary colour" title="Secondary colour" style="display:inline-block;width:20px;height:20px;border-radius:50%;background:{{ $product->brand_secondary_color ?: '#102b70' }};border:1px solid #cbd5e1"></span></td>
                <td>{{ $product->published ? 'Published' : 'Draft' }}</td>
                <td><a class="button button-small" href="{{ route('admin.product-branding.edit', $product) }}">Manage brand</a></td>
            </tr>
        @empty
            <tr><td colspan="5">No products found.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="pagination">{{ $products->links() }}</div>
</div>
@endsection
