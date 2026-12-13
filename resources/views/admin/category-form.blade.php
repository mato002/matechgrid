@extends(request()->boolean('modal') ? 'admin.fragment' : 'admin.layout')

@section('content')
    @php($isProductCategory = $kind === 'products')
    @php($categoryLabel = $isProductCategory ? 'product category' : 'blog category')
    <div class="admin-heading">
        <div><span class="eyebrow">{{ $isProductCategory ? 'PRODUCT CATALOGUE' : 'BLOG MANAGEMENT' }}</span><h1>Edit {{ $categoryLabel }}</h1></div>
        <a class="text-link" href="{{ route($isProductCategory ? 'admin.product-categories' : 'admin.blog-categories') }}">← Back to categories</a>
    </div>
    <div class="admin-box">
        <form class="admin-form" method="post" action="{{ route($isProductCategory ? 'admin.product-categories.update' : 'admin.blog-categories.update', $category) }}">
            @csrf @method('PUT')
            <label>Category name<input name="name" required maxlength="120" value="{{ old('name', $category->name) }}"></label>
            <label>URL slug<input name="slug" maxlength="140" value="{{ old('slug', $category->slug) }}"></label>
            <button class="button">Save category</button>
        </form>
    </div>
@endsection
