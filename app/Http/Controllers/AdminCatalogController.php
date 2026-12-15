<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductFaq;
use App\Models\ProductFeature;
use App\Models\ProductImage;
use App\Models\Service;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminCatalogController extends Controller
{
    private function model(string $kind)
    {
        abort_unless(in_array($kind, ['products', 'services'], true), 404);

        return $kind === 'products' ? new Product : new Service;
    }

    public function index(Request $request, string $kind)
    {
        $model = $this->model($kind);
        $items = $model->newQuery()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where($kind === 'products' ? 'name' : 'title', 'like', '%'.$request->q.'%')->orWhere($kind === 'products' ? 'short_description' : 'description', 'like', '%'.$request->q.'%')))
            ->when($request->filled('status'), fn ($q) => $q->where('published', $request->status === 'published'))
            ->when($kind === 'products' && $request->filled('availability'), fn ($q) => $q->where('availability', $request->availability))
            ->when($kind === 'services', fn ($q) => $q->orderBy('sort_order')->orderBy('title'))
            ->when($kind === 'products', fn ($q) => $q->latest())
            ->paginate(20)->withQueryString();

        return view('admin.catalog-index', compact('kind', 'items'));
    }

    public function create(string $kind)
    {
        $model = $this->model($kind);
        if ($kind === 'services') {
            $model->sort_order = ((int) Service::max('sort_order')) + 1;
            $model->homepage_featured = true;
        }

        return view('admin.catalog-form', ['kind' => $kind, 'item' => $model, 'categories' => ProductCategory::orderBy('name')->get()]);
    }

    public function show(string $kind, int $id): View
    {
        $query = $this->model($kind)->newQuery();
        if ($kind === 'products') {
            $query->with(['category', 'images', 'features', 'faqs']);
        }
        $item = $query->findOrFail($id);
        $publicUrl = route($kind === 'products' ? 'products.show' : 'services.show', $item->slug);

        return view('admin.catalog-show', compact('kind', 'item', 'publicUrl'));
    }

    public function store(Request $request, string $kind)
    {
        $model = $this->model($kind);
        $data = $this->validated($request, $kind);
        unset($data['gallery'],$data['features'],$data['product_faqs'],$data['category_name'],$data['remove_image']);
        $data['slug'] = str(($data['slug'] ?? null) ?: ($data['name'] ?? $data['title']))->slug()->toString();
        $this->applyImage($request, $data);
        $data['published'] = $request->boolean('published');
        if ($kind === 'services') {
            $data['homepage_featured'] = $request->boolean('homepage_featured');
            $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        }
        if ($kind === 'products') {
            $data['featured'] = $request->boolean('featured');
        }
        $item = DB::transaction(function () use ($data, $request, $kind, $model) {
            if ($kind === 'products') {
                $data['product_category_id'] = $this->category($request);
            } $created = $model->newQuery()->create($data);
            $this->syncProductDetails($request, $kind, $created);

            return $created;
        });
        $this->storeGallery($request, $kind, $item);
        ActivityLog::record("{$kind}.created", $item);
        if ($request->expectsJson()) {
            $request->session()->flash('success', 'Content created.');

            return response()->json(['message' => 'Content created.']);
        }

        return redirect()->route('admin.catalog.index', $kind)->with('success', 'Content created.');
    }

    public function edit(string $kind, int $id)
    {
        $model = $this->model($kind)->newQuery()->findOrFail($id);

        return view('admin.catalog-form', ['kind' => $kind, 'item' => $model, 'categories' => ProductCategory::orderBy('name')->get()]);
    }

    public function update(Request $request, string $kind, int $id)
    {
        $model = $this->model($kind)->newQuery()->findOrFail($id);
        $data = $this->validated($request, $kind, $model->id);
        unset($data['gallery'],$data['features'],$data['product_faqs'],$data['category_name'],$data['remove_image']);
        $data['slug'] = str(($data['slug'] ?? null) ?: ($data['name'] ?? $data['title']))->slug()->toString();
        if ($request->hasFile('image') || $request->boolean('remove_image')) {
            if ($model->image) {
                Storage::disk('public')->delete($model->image);
            } $data['image'] = $request->hasFile('image') ? $request->file('image')->store('site', 'public') : null;
        }
        if ($kind === 'products') {
            $data['featured'] = $request->boolean('featured');
        }
        $data['published'] = $request->boolean('published');
        if ($kind === 'services') {
            $data['homepage_featured'] = $request->boolean('homepage_featured');
            $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        }
        DB::transaction(function () use ($data, $request, $kind, $model) {
            if ($kind === 'products') {
                $data['product_category_id'] = $this->category($request);
            } $model->update($data);
            $this->syncProductDetails($request, $kind, $model);
        });
        $this->storeGallery($request, $kind, $model);
        ActivityLog::record("{$kind}.updated", $model);
        if ($request->expectsJson()) {
            $request->session()->flash('success', 'Content updated.');

            return response()->json(['message' => 'Content updated.']);
        }

        return redirect()->route('admin.catalog.index', $kind)->with('success', 'Content updated.');
    }

    public function destroy(string $kind, int $id)
    {
        $model = $this->model($kind)->newQuery()->findOrFail($id);
        ActivityLog::record("{$kind}.deleted", $model);
        if ($model->image) {
            Storage::disk('public')->delete($model->image);
        } if ($kind === 'products') {
            foreach ($model->images as $image) {
                Storage::disk('public')->delete($image->path);
            }
        } $model->delete();

        return redirect()->route('admin.catalog.index', $kind)->with('success', 'Content deleted.');
    }

    public function deleteProductImage(ProductImage $image)
    {
        Storage::disk('public')->delete($image->path);
        ActivityLog::record('product.image_deleted', $image);
        $image->delete();

        return back()->with('success', 'Product screenshot removed.');
    }

    private function validated(Request $request, string $kind, ?int $id = null): array
    {
        $titleField = $kind === 'products' ? 'name' : 'title';

        return $request->validate([$titleField => 'required|string|max:190', 'slug' => ['nullable', 'string', 'max:190', Rule::unique($kind === 'products' ? 'products' : 'services', 'slug')->ignore($id)], 'category_name' => $kind === 'products' ? 'nullable|string|max:120' : 'nullable', 'short_description' => $kind === 'products' ? 'required|string|max:500' : 'nullable', 'description' => $kind === 'products' ? 'nullable|string|max:20000' : 'required|string|max:20000', 'details' => 'nullable|string|max:20000', 'availability' => $kind === 'products' ? 'required|in:Available,Customizable,Coming Soon,Private Deployment' : 'nullable', 'product_url' => $kind === 'products' ? 'nullable|url:http,https|max:2048' : 'prohibited', 'features' => $kind === 'products' ? 'nullable|string|max:5000' : 'nullable', 'product_faqs' => $kind === 'products' ? 'nullable|string|max:10000' : 'nullable', 'target_customers' => $kind === 'products' ? 'nullable|string|max:2000' : 'nullable', 'deployment_options' => $kind === 'products' ? 'nullable|string|max:2000' : 'nullable', 'seo_title' => 'nullable|string|max:190', 'seo_description' => 'nullable|string|max:320', 'image' => 'nullable|image|max:1048576', 'remove_image' => 'nullable|boolean', 'gallery' => 'nullable|array|max:12', 'gallery.*' => 'image|max:1048576', 'published' => 'nullable|boolean', 'featured' => 'nullable|boolean', 'homepage_featured' => $kind === 'services' ? 'nullable|boolean' : 'prohibited', 'sort_order' => $kind === 'services' ? 'required|integer|min:0|max:9999' : 'prohibited']);
    }

    private function applyImage(Request $request, array &$data): void
    {
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('site', 'public');
        }
    }

    private function category(Request $request): ?int
    {
        $name = trim((string) $request->input('category_name'));
        if ($name === '') {
            return null;
        } $category = ProductCategory::firstOrCreate(['slug' => str($name)->slug()], ['name' => $name]);

        return $category->id;
    }

    private function storeGallery(Request $request, string $kind, Product|Service $item): void
    {
        if ($kind === 'products' && $request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $order => $file) {
                ProductImage::create(['product_id' => $item->id, 'path' => $file->store('site/products', 'public'), 'sort_order' => $order]);
            }
        }
    }

    private function syncProductDetails(Request $request, string $kind, Product|Service $item): void
    {
        if ($kind !== 'products') {
            return;
        } ProductFeature::where('product_id', $item->id)->delete();
        foreach (array_values(array_filter(array_map('trim', preg_split('/\R/', $request->input('features', ''))))) as $order => $feature) {
            ProductFeature::create(['product_id' => $item->id, 'feature' => $feature, 'sort_order' => $order]);
        } ProductFaq::where('product_id', $item->id)->delete();
        foreach (preg_split('/\R/', $request->input('product_faqs', '')) as $order => $line) {
            $parts = array_map('trim', explode('||', $line, 2));
            if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
                ProductFaq::create(['product_id' => $item->id, 'question' => $parts[0], 'answer' => $parts[1], 'sort_order' => $order]);
            }
        }
    }
}
