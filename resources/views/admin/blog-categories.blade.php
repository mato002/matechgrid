@extends('admin.layout')

@section('content')
    <div class="admin-heading">
        <div>
            <span class="eyebrow">BLOG MANAGEMENT</span>
            <h1>Blog categories</h1>
        </div>
        <button class="button" type="button" onclick="document.getElementById('blog-category-create').showModal()">
            Add category <span>+</span>
        </button>
    </div>

    <div class="admin-box">
        <table class="admin-table">
            <thead>
                <tr><th>Name</th><th>Slug</th><th>Articles</th><th>Actions</th></tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                    <tr>
                        <td>{{ $category->name }}</td>
                        <td>{{ $category->slug }}</td>
                        <td>{{ $category->posts_count }}</td>
                        <td class="admin-row-actions">
                            <a href="{{ route('admin.blog-categories.edit', $category) }}" data-admin-modal data-modal-title="Edit blog category">Edit</a>
                            <form method="post" action="{{ route('admin.blog-categories.delete', $category) }}" onsubmit="return confirm('Delete this category? Its articles will remain published without a category.')">
                                @csrf @method('DELETE')
                                <button style="border:0;background:none;color:#b42332;cursor:pointer">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">No blog categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="pagination">{{ $categories->links() }}</div>
    </div>

    <dialog class="admin-modal" id="blog-category-create" aria-labelledby="blog-category-create-title">
        <div class="admin-modal-head">
            <h2 id="blog-category-create-title">Add blog category</h2>
            <button class="admin-modal-close" type="button" aria-label="Close dialog" onclick="document.getElementById('blog-category-create').close()">×</button>
        </div>
        <form class="admin-form" method="post" action="{{ route('admin.blog-categories.save') }}">
            @csrf
            <label>Category name<input name="name" required maxlength="120"></label>
            <label>Slug (optional)<input name="slug" maxlength="140"></label>
            <button class="button" type="submit">Create category</button>
        </form>
    </dialog>
    <script>
        document.getElementById('blog-category-create')?.addEventListener('click', (event) => {
            if (event.target === event.currentTarget) event.currentTarget.close();
        });
    </script>
@endsection
