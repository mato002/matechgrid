<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BlogCategory;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\Post;
use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\Testimonial;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminContentController extends Controller
{
    private function query(string $kind)
    {
        abort_unless(in_array($kind, ['projects', 'posts', 'faqs', 'testimonials', 'industries'], true), 404);

        return match ($kind) {
            'projects' => Project::query(), 'posts' => Post::query()->with('category'), 'faqs' => Faq::query()->orderBy('sort_order'), 'testimonials' => Testimonial::query(), default => Industry::query()
        };
    }

    public function index(Request $request, string $kind)
    {
        $query = $this->query($kind);
        if ($request->filled('q')) {
            $query->where(function ($w) use ($kind, $request) {
                $columns = match ($kind) {
                    'projects' => ['title', 'category', 'description'],'posts' => ['title', 'excerpt', 'body'],'faqs' => ['question', 'answer'],'testimonials' => ['name', 'company', 'quote'],default => ['name', 'description', 'challenges', 'solutions']
                };
                foreach ($columns as $column) {
                    $w->orWhere($column, 'like', '%'.$request->q.'%');
                }
            });
        }
        if ($kind === 'posts' && $request->filled('status')) {
            $query->where('status', $request->status);
        }
        if (in_array($kind, ['projects', 'faqs', 'testimonials', 'industries'], true) && $request->filled('status')) {
            $query->where('published', $request->status === 'published');
        }
        if ($kind === 'testimonials' && $request->filled('approval')) {
            $query->where('approved', $request->approval === 'approved');
        }
        if ($kind !== 'faqs') {
            $query->latest();
        }
        $items = $query->paginate(20)->withQueryString();

        return view('admin.content-index', compact('kind', 'items'));
    }

    public function create(string $kind)
    {
        $this->query($kind);

        return view('admin.content-form', ['kind' => $kind, 'item' => null]);
    }

    public function show(string $kind, int $id): View
    {
        $query = $this->query($kind);
        if ($kind === 'projects') {
            $query->with('images');
        }
        if ($kind === 'posts') {
            $query->with(['category', 'author']);
        }
        $item = $query->findOrFail($id);
        $publicUrl = match ($kind) {
            'projects' => route('portfolio.show', $item->slug),
            'posts' => route('blog.show', $item->slug),
            'industries' => route('industries.show', $item->slug),
            default => null,
        };

        return view('admin.content-show', compact('kind', 'item', 'publicUrl'));
    }

    public function edit(string $kind, int $id)
    {
        $item = $this->query($kind)->findOrFail($id);
        if ($kind === 'projects') {
            $item->load('images');
        }

        return view('admin.content-form', compact('kind', 'item'));
    }

    public function store(Request $request, string $kind)
    {
        $this->query($kind);
        $item = $this->persist($request, $kind);
        ActivityLog::record("{$kind}.created", $item);
        if ($request->expectsJson()) {
            $request->session()->flash('success', 'Content created.');

            return response()->json(['message' => 'Content created.']);
        }

        return redirect()->route('admin.content.index', $kind)->with('success', 'Content created.');
    }

    public function update(Request $request, string $kind, int $id)
    {
        $item = $this->query($kind)->findOrFail($id);
        $this->persist($request, $kind, $item);
        ActivityLog::record("{$kind}.updated", $item);
        if ($request->expectsJson()) {
            $request->session()->flash('success', 'Content updated.');

            return response()->json(['message' => 'Content updated.']);
        }

        return redirect()->route('admin.content.index', $kind)->with('success', 'Content updated.');
    }

    public function destroy(string $kind, int $id)
    {
        $item = $this->query($kind)->findOrFail($id);
        ActivityLog::record("{$kind}.deleted", $item);
        if ($item->image) {
            Storage::disk('public')->delete($item->image);
        } if ($kind === 'projects') {
            foreach ($item->images as $image) {
                Storage::disk('public')->delete($image->path);
            }
        } $item->delete();

        return redirect()->route('admin.content.index', $kind)->with('success', 'Content deleted.');
    }

    public function deleteProjectImage(ProjectImage $image)
    {
        Storage::disk('public')->delete($image->path);
        ActivityLog::record('project.image_deleted', $image);
        $image->delete();

        return back()->with('success', 'Screenshot removed.');
    }

    private function persist(Request $request, string $kind, ?Model $item = null): Model
    {
        $rules = match ($kind) {
            'projects' => ['title' => 'required|string|max:190', 'slug' => ['nullable', 'string', 'max:190', Rule::unique('projects')->ignore($item?->id)], 'category' => 'nullable|string|max:120', 'client_name' => 'nullable|string|max:190', 'description' => 'required|string|max:20000', 'problem' => 'nullable|string|max:20000', 'solution' => 'nullable|string|max:20000', 'technologies' => 'nullable|string|max:2000', 'url' => 'nullable|url|max:500', 'image' => 'nullable|image|max:1048576', 'remove_image' => 'nullable|boolean', 'screenshots' => 'nullable|array|max:12', 'screenshots.*' => 'image|max:1048576', 'featured' => 'nullable|boolean', 'published' => 'nullable|boolean', 'seo_title' => 'nullable|string|max:190', 'seo_description' => 'nullable|string|max:320'],
            'posts' => ['title' => 'required|string|max:190', 'slug' => ['nullable', 'string', 'max:190', Rule::unique('posts')->ignore($item?->id)], 'category_name' => 'nullable|string|max:120', 'excerpt' => 'nullable|string|max:500', 'body' => 'required|string|max:50000', 'image' => 'nullable|image|max:1048576', 'remove_image' => 'nullable|boolean', 'featured' => 'nullable|boolean', 'status' => 'required|in:draft,published', 'published_at' => 'nullable|date', 'seo_title' => 'nullable|string|max:190', 'seo_description' => 'nullable|string|max:320'],
            'faqs' => ['question' => 'required|string|max:500', 'answer' => 'required|string|max:10000', 'sort_order' => 'required|integer|min:0|max:10000', 'published' => 'nullable|boolean'],
            'industries' => ['name' => 'required|string|max:190', 'slug' => ['nullable', 'string', 'max:190', Rule::unique('industries')->ignore($item?->id)], 'description' => 'required|string|max:10000', 'challenges' => 'nullable|string|max:10000', 'solutions' => 'nullable|string|max:10000', 'seo_title' => 'nullable|string|max:190', 'seo_description' => 'nullable|string|max:320', 'published' => 'nullable|boolean'],
            default => ['name' => 'required|string|max:190', 'role' => 'nullable|string|max:190', 'company' => 'nullable|string|max:190', 'quote' => 'required|string|max:5000', 'image' => 'nullable|image|max:1048576', 'remove_image' => 'nullable|boolean', 'approved' => 'nullable|boolean', 'published' => 'nullable|boolean'],
        };
        $data = $request->validate($rules);
        $screenshots = $data['screenshots'] ?? [];
        unset($data['screenshots'],$data['remove_image']);
        if ($kind === 'projects') {
            $data['slug'] = str(($data['slug'] ?? null) ?: $data['title'])->slug()->toString();
            $data['technologies'] = array_values(array_filter(array_map('trim', preg_split('/\R/', $data['technologies'] ?? ''))));
            $data['featured'] = $request->boolean('featured');
            $data['published'] = $request->boolean('published');
        } elseif ($kind === 'posts') {
            $data['slug'] = str(($data['slug'] ?? null) ?: $data['title'])->slug()->toString();
            $categoryName = trim((string) ($data['category_name'] ?? ''));
            unset($data['category_name']);
            $data['blog_category_id'] = $categoryName ? BlogCategory::firstOrCreate(['slug' => str($categoryName)->slug()], ['name' => $categoryName])->id : null;
            $data['user_id'] = $item?->user_id ?: auth()->id();
            $data['featured'] = $request->boolean('featured');
            $data['published_at'] = $data['status'] === 'published' ? ($data['published_at'] ?? $item?->published_at ?? now()) : null;
        } elseif ($kind === 'industries') {
            $data['slug'] = str(($data['slug'] ?? null) ?: $data['name'])->slug()->toString();
            $data['published'] = $request->boolean('published');
        } elseif ($kind === 'testimonials') {
            $data['approved'] = $request->boolean('approved');
            $data['published'] = $request->boolean('published');
        } else {
            $data['published'] = $request->boolean('published');
        }
        if ($request->hasFile('image') || $request->boolean('remove_image')) {
            if ($item?->image) {
                Storage::disk('public')->delete($item->image);
            } $data['image'] = $request->hasFile('image') ? $request->file('image')->store('site', 'public') : null;
        }
        if (! $item) {
            $item = match ($kind) {
                'projects' => new Project, 'posts' => new Post, 'faqs' => new Faq, 'testimonials' => new Testimonial, default => new Industry
            };
        }
        $item->fill($data);
        $item->save();
        if ($kind === 'projects' && $screenshots) {
            foreach ($screenshots as $order => $image) {
                ProjectImage::create(['project_id' => $item->id, 'path' => $image->store('site/projects', 'public'), 'sort_order' => $order]);
            }
        }

        return $item;
    }
}
