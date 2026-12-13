@extends('admin.layout')

@section('content')
    @php($isProductCategory = $kind === 'products')
    @php($categoryLabel = $isProductCategory ? 'Product category' : 'Blog category')
    <div class="admin-heading">
        <div><span class="eyebrow">{{ $isProductCategory ? 'PRODUCT CATALOGUE' : 'BLOG MANAGEMENT' }}</span><h1>{{ $category->name }}</h1></div>
        <div class="admin-detail-actions">
            <a class="button button-small" data-admin-modal data-modal-title="Edit {{ $categoryLabel }}" href="{{ route($isProductCategory ? 'admin.product-categories.edit' : 'admin.blog-categories.edit', $category) }}">Edit category</a>
            <a class="text-link" href="{{ route($isProductCategory ? 'admin.product-categories' : 'admin.blog-categories') }}">← Back to categories</a>
            <form method="post" action="{{ route($isProductCategory ? 'admin.product-categories.delete' : 'admin.blog-categories.delete', $category) }}" onsubmit="return confirm('Delete this category? Its content will remain uncategorized.')">@csrf @method('DELETE')<button class="button button-small button-danger">Delete category</button></form>
        </div>
    </div>
    <section class="admin-box">
        <div class="admin-detail-meta"><span class="admin-status-pill">Slug: {{ $category->slug }}</span><span class="admin-status-pill">{{ $items->total() }} {{ $isProductCategory ? 'products' : 'articles' }}</span></div>
        <h2>{{ $isProductCategory ? 'Products in this category' : 'Articles in this category' }}</h2>
        <div class="admin-table-wrap"><table class="admin-table">
            <thead><tr><th>Name</th><th>Status</th><th>Last updated</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse ($items as $item)
                    @php($itemTitle = $isProductCategory ? $item->name : $item->title)
                    <tr>
                        <td><strong>{{ $itemTitle }}</strong><br>{{ \Illuminate\Support\Str::limit(($isProductCategory ? $item->short_description : $item->excerpt) ?: 'No summary has been added.', 120) }}</td>
                        <td>{{ $isProductCategory ? ($item->published ? 'Published' : 'Draft') : ucfirst($item->status) }}</td>
                        <td>{{ $item->updated_at->format('d M Y') }}</td>
                        <td class="admin-row-actions"><a href="{{ route($isProductCategory ? 'admin.catalog.show' : 'admin.content.show', $isProductCategory ? ['products',$item->id] : ['posts',$item->id]) }}">View</a><a data-admin-modal data-modal-title="Edit {{ $itemTitle }}" href="{{ route($isProductCategory ? 'admin.catalog.edit' : 'admin.content.edit', $isProductCategory ? ['products',$item->id] : ['posts',$item->id]) }}">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4">There are no {{ $isProductCategory ? 'products' : 'articles' }} in this category yet.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $items->links() }}</div>
    </section>
@endsection
