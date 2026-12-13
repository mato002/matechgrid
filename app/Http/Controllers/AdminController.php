<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BlogCategory;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\Inquiry;
use App\Models\PageSeo;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function login()
    {
        return view('admin.login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
        }
        if (! in_array($request->user()->role, ['super_admin', 'content_manager', 'sales_manager'], true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'This account does not have administrator access.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        ActivityLog::record('auth.login');

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        ActivityLog::record('auth.logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function dashboard()
    {
        $role = auth()->user()->role;
        if ($role === 'sales_manager') {
            return view('admin.dashboard-sales', ['newInquiries' => Inquiry::where('status', 'New')->count(), 'pendingDemos' => Inquiry::where('type', 'demo')->where(fn ($q) => $q->whereNull('demo_status')->orWhere('demo_status', 'pending'))->count(), 'recent' => Inquiry::latest()->paginate(8)]);
        }
        $stats = [
            'Products' => Product::count(), 'Published products' => Product::where('published', true)->count(), 'Coming soon' => Product::where('availability', 'Coming Soon')->count(),
            'Services' => Service::count(), 'Portfolio projects' => Project::count(), 'Published blog posts' => Post::where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())->count(),
        ];
        $now = now();
        $currentMonthInquiries = Inquiry::whereBetween('created_at', [$now->copy()->startOfMonth(), $now])->count();
        $previousMonthInquiries = Inquiry::whereBetween('created_at', [$now->copy()->subMonth()->startOfMonth(), $now->copy()->startOfMonth()])->count();
        if ($role === 'super_admin') {
            $stats += ['Total inquiries' => Inquiry::count(), 'New inquiries' => Inquiry::where('status', 'New')->count(), 'Pending demo requests' => Inquiry::where('type', 'demo')->where(fn ($q) => $q->whereNull('demo_status')->orWhere('demo_status', 'pending'))->count()];
        }
        $contentTypes = [Product::class, Service::class, Project::class, Post::class, Faq::class, Testimonial::class, Industry::class, BlogCategory::class, ProductCategory::class];
        $activityQuery = ActivityLog::with('user')->latest();
        if ($role === 'content_manager') {
            $activityQuery->whereIn('subject_type', $contentTypes);
        }
        $days = collect(range(6, 0))->map(fn ($daysAgo) => $now->copy()->subDays($daysAgo)->startOfDay());
        $dailyCounts = Inquiry::where('created_at', '>=', $days->first())->get(['created_at'])->groupBy(fn ($item) => $item->created_at->toDateString())->map->count();
        $inquiryTrend = $days->map(fn ($day) => ['label' => $day->format('D'), 'date' => $day->toDateString(), 'count' => (int) $dailyCounts->get($day->toDateString(), 0)]);
        $statusCounts = Inquiry::selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $followUps = Inquiry::whereNotNull('follow_up_at')->whereDate('follow_up_at', '<=', $now)->whereNotIn('status', ['Converted', 'Closed'])->orderBy('follow_up_at')->take(5)->get();
        $upcomingDemos = Inquiry::where('type', 'demo')->whereIn('demo_status', ['pending', 'confirmed', 'rescheduled'])->whereNotNull('preferred_date')->whereDate('preferred_date', '>=', $now->toDateString())->orderBy('preferred_date')->take(5)->get();
        $recentContent = collect();
        if (in_array($role, ['super_admin', 'content_manager'], true)) {
            $recentContent = Product::latest('updated_at')->take(3)->get(['id', 'name as title', 'updated_at'])->map(fn ($item) => ['title' => $item->title, 'type' => 'Product', 'updated_at' => $item->updated_at, 'url' => route('admin.catalog.edit', ['products', $item->id])])
                ->concat(Post::latest('updated_at')->take(3)->get(['id', 'title', 'updated_at'])->map(fn ($item) => ['title' => $item->title, 'type' => 'Article', 'updated_at' => $item->updated_at, 'url' => route('admin.content.edit', ['posts', $item->id])]))
                ->concat(Project::latest('updated_at')->take(3)->get(['id', 'title', 'updated_at'])->map(fn ($item) => ['title' => $item->title, 'type' => 'Project', 'updated_at' => $item->updated_at, 'url' => route('admin.content.edit', ['projects', $item->id])]))
                ->sortByDesc('updated_at')->take(6)->values();
        }

        return view('admin.dashboard', [
            'stats' => $stats, 'recent' => $role === 'super_admin' ? Inquiry::latest()->take(6)->get() : collect(), 'recentActivity' => $activityQuery->take(8)->get(),
            'inquiryTrend' => $inquiryTrend, 'statusCounts' => $statusCounts, 'currentMonthInquiries' => $currentMonthInquiries, 'previousMonthInquiries' => $previousMonthInquiries,
            'followUps' => $role === 'super_admin' ? $followUps : collect(), 'upcomingDemos' => $role === 'super_admin' ? $upcomingDemos : collect(), 'recentContent' => $recentContent,
        ]);
    }

    public function search(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        abort_if(mb_strlen($term) > 120, 422);
        $results = collect();
        if ($term !== '') {
            $role = auth()->user()->role;
            $add = function ($query, callable $title, callable $subtitle, callable $url, string $type) use ($results) {
                foreach ($query->take(5)->get() as $item) {
                    $results->push(['title' => $title($item), 'subtitle' => $subtitle($item), 'url' => $url($item), 'type' => $type]);
                }
            };
            if (in_array($role, ['super_admin', 'content_manager'], true)) {
                $add(Product::where('name', 'like', "%{$term}%"), fn ($i) => $i->name, fn ($i) => $i->short_description, fn ($i) => route('admin.catalog.edit', ['products', $i->id]), 'Product');
                $add(Service::where('title', 'like', "%{$term}%"), fn ($i) => $i->title, fn ($i) => $i->description, fn ($i) => route('admin.catalog.edit', ['services', $i->id]), 'Service');
                $add(Project::where('title', 'like', "%{$term}%"), fn ($i) => $i->title, fn ($i) => $i->category, fn ($i) => route('admin.content.edit', ['projects', $i->id]), 'Portfolio');
                $add(Post::where('title', 'like', "%{$term}%"), fn ($i) => $i->title, fn ($i) => $i->excerpt, fn ($i) => route('admin.content.edit', ['posts', $i->id]), 'Article');
                $add(Faq::where('question', 'like', "%{$term}%"), fn ($i) => $i->question, fn ($i) => $i->answer, fn ($i) => route('admin.content.edit', ['faqs', $i->id]), 'FAQ');
                $add(Testimonial::where('name', 'like', "%{$term}%"), fn ($i) => $i->name, fn ($i) => $i->company, fn ($i) => route('admin.content.edit', ['testimonials', $i->id]), 'Testimonial');
                $add(Industry::where('name', 'like', "%{$term}%"), fn ($i) => $i->name, fn ($i) => $i->description, fn ($i) => route('admin.content.edit', ['industries', $i->id]), 'Industry');
            }
            if (in_array($role, ['super_admin', 'sales_manager'], true)) {
                $add(Inquiry::where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('company', 'like', "%{$term}%")->orWhere('subject', 'like', "%{$term}%")), fn ($i) => $i->name, fn ($i) => $i->subject ?: $i->email, fn ($i) => route('admin.inquiries', ['q' => $i->email]), 'Inquiry');
            }
        }

        return view('admin.search', ['term' => $term, 'results' => $results]);
    }

    public function inquiries(Request $request)
    {
        $items = Inquiry::query()->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->q.'%')->orWhere('email', 'like', '%'.$request->q.'%')->orWhere('company', 'like', '%'.$request->q.'%')))->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))->latest()->paginate(15)->withQueryString();

        return view('admin.inquiries', ['items' => $items]);
    }

    public function showInquiry(Inquiry $inquiry): View
    {
        return view('admin.sales-show', ['inquiry' => $inquiry, 'isDemo' => $inquiry->type === 'demo']);
    }

    public function showDemo(Inquiry $inquiry): View
    {
        abort_unless($inquiry->type === 'demo', 404);

        return view('admin.sales-show', ['inquiry' => $inquiry, 'isDemo' => true]);
    }

    public function updateInquiry(Request $request, Inquiry $inquiry)
    {
        $data = $request->validate(['status' => 'required|in:New,Contacted,In Progress,Converted,Closed', 'internal_notes' => 'nullable|string|max:10000', 'follow_up_at' => 'nullable|date']);
        $inquiry->update($data);
        ActivityLog::record('inquiry.updated', $inquiry, ['status' => $inquiry->status]);

        return back()->with('success', 'Inquiry updated.');
    }

    public function demos(Request $request)
    {
        $items = Inquiry::where('type', 'demo')->when($request->filled('status'), function ($q) use ($request) {
            $request->status === 'pending' ? $q->where(fn ($w) => $w->whereNull('demo_status')->orWhere('demo_status', 'pending')) : $q->where('demo_status', $request->status);
        })->latest()->paginate(20)->withQueryString();

        return view('admin.demos', compact('items'));
    }

    public function updateDemo(Request $request, Inquiry $inquiry)
    {
        abort_unless($inquiry->type === 'demo', 404);
        $data = $request->validate(['demo_status' => 'required|in:pending,confirmed,rescheduled,completed,cancelled', 'rescheduled_at' => 'nullable|date', 'internal_notes' => 'nullable|string|max:10000']);
        if ($data['demo_status'] === 'rescheduled') {
            $request->validate(['rescheduled_at' => 'required|date']);
        } $inquiry->update($data);
        ActivityLog::record('demo.updated', $inquiry, ['status' => $inquiry->demo_status]);

        return back()->with('success', 'Demo request updated.');
    }

    public function settings()
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);

        return view('admin.settings', ['settings' => Setting::pluck('value', 'key')]);
    }

    public function updateSettings(Request $request)
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);
        $data = $request->validate(['company_name' => 'required|string|max:190', 'tagline' => 'nullable|string|max:190', 'email' => 'nullable|email|max:190', 'phone' => 'nullable|string|max:60', 'whatsapp' => 'nullable|string|max:60', 'address' => 'nullable|string|max:500', 'footer_description' => 'nullable|string|max:1000', 'copyright_text' => 'nullable|string|max:240', 'inquiry_notification_email' => 'nullable|email|max:190', 'linkedin_url' => 'nullable|url|max:500', 'facebook_url' => 'nullable|url|max:500', 'instagram_url' => 'nullable|url|max:500', 'logo_upload' => 'nullable|image|max:2048', 'favicon_upload' => 'nullable|image|max:1024', 'remove_logo' => 'nullable|boolean', 'remove_favicon' => 'nullable|boolean']);
        foreach (['logo_upload' => 'logo', 'favicon_upload' => 'favicon'] as $field => $key) {
            $removeField = 'remove_'.$key;
            if ($request->hasFile($field) || $request->boolean($removeField)) {
                $old = Setting::get($key);
                if ($old) {
                    Storage::disk('public')->delete($old);
                } if ($request->hasFile($field)) {
                    Setting::updateOrCreate(['key' => $key], ['value' => $request->file($field)->store('branding', 'public')]);
                } else {
                    Setting::where('key', $key)->delete();
                }
            } unset($data[$field],$data[$removeField]);
        }
        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        ActivityLog::record('settings.updated', null, ['keys' => array_keys($data)]);

        return back()->with('success', 'Website settings saved.');
    }

    public function users()
    {
        return view('admin.users', ['users' => User::orderBy('name')->paginate(20)]);
    }

    public function showUser(User $user): View
    {
        $activity = ActivityLog::where('user_id', $user->id)->latest()->paginate(15);

        return view('admin.user-show', compact('user', 'activity'));
    }

    public function createUser(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:190', 'email' => 'required|email|unique:users,email', 'password' => 'required|string|min:12', 'role' => 'required|in:super_admin,content_manager,sales_manager']);
        $user = new User;
        $user->forceFill($data);
        $user->save();
        ActivityLog::record('user.created', $user, ['role' => $user->role]);

        return back()->with('success', 'Administrator account created.');
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate(['role' => 'required|in:super_admin,content_manager,sales_manager']);
        if ($user->role === 'super_admin' && $data['role'] !== 'super_admin' && User::where('role', 'super_admin')->count() <= 1) {
            return back()->withErrors(['role' => 'At least one Super Admin must remain.']);
        } $user->forceFill($data)->save();
        ActivityLog::record('user.role_updated', $user, ['role' => $user->role]);

        return back()->with('success', 'Administrator role updated.');
    }

    public function activity()
    {
        return view('admin.activity', ['items' => ActivityLog::with('user')->latest()->paginate(40)]);
    }

    public function blogCategories()
    {
        return view('admin.blog-categories', ['categories' => BlogCategory::withCount('posts')->orderBy('name')->paginate(20)]);
    }

    public function showBlogCategory(BlogCategory $category): View
    {
        $items = $category->posts()->latest()->paginate(15);

        return view('admin.category-show', ['kind' => 'blog', 'category' => $category, 'items' => $items]);
    }

    public function editBlogCategory(BlogCategory $category): View
    {
        return view('admin.category-form', ['kind' => 'blog', 'category' => $category]);
    }

    public function updateBlogCategory(Request $request, BlogCategory $category): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'slug' => ['nullable', 'string', 'max:140', Rule::unique('blog_categories', 'slug')->ignore($category->id)]]);
        $category->update(['name' => $data['name'], 'slug' => str(($data['slug'] ?? null) ?: $data['name'])->slug()->toString()]);
        ActivityLog::record('blog_category.updated', $category);
        if ($request->expectsJson()) {
            $request->session()->flash('success', 'Blog category updated.');

            return response()->json(['message' => 'Blog category updated.']);
        }

        return back()->with('success', 'Blog category updated.');
    }

    public function saveBlogCategory(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'slug' => 'nullable|string|max:140']);
        $slug = str(($data['slug'] ?? null) ?: $data['name'])->slug()->toString();
        $category = BlogCategory::updateOrCreate(['slug' => $slug], ['name' => $data['name']]);
        ActivityLog::record('blog_category.saved', $category);

        return back()->with('success', 'Blog category saved.');
    }

    public function deleteBlogCategory(BlogCategory $category)
    {
        ActivityLog::record('blog_category.deleted', $category);
        $category->delete();

        return redirect()->route('admin.blog-categories')->with('success', 'Blog category deleted. Articles remain and become uncategorized.');
    }

    public function productCategories()
    {
        return view('admin.product-categories', ['categories' => ProductCategory::withCount('products')->orderBy('name')->paginate(20)]);
    }

    public function showProductCategory(ProductCategory $category): View
    {
        $items = $category->products()->latest()->paginate(15);

        return view('admin.category-show', ['kind' => 'products', 'category' => $category, 'items' => $items]);
    }

    public function editProductCategory(ProductCategory $category): View
    {
        return view('admin.category-form', ['kind' => 'products', 'category' => $category]);
    }

    public function updateProductCategory(Request $request, ProductCategory $category): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'slug' => ['nullable', 'string', 'max:140', Rule::unique('product_categories', 'slug')->ignore($category->id)]]);
        $category->update(['name' => $data['name'], 'slug' => str(($data['slug'] ?? null) ?: $data['name'])->slug()->toString()]);
        ActivityLog::record('product_category.updated', $category);
        if ($request->expectsJson()) {
            $request->session()->flash('success', 'Product category updated.');

            return response()->json(['message' => 'Product category updated.']);
        }

        return back()->with('success', 'Product category updated.');
    }

    public function saveProductCategory(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'slug' => 'nullable|string|max:140']);
        $slug = str(($data['slug'] ?? null) ?: $data['name'])->slug()->toString();
        $category = ProductCategory::updateOrCreate(['slug' => $slug], ['name' => $data['name']]);
        ActivityLog::record('product_category.saved', $category);

        return back()->with('success', 'Product category saved.');
    }

    public function deleteProductCategory(ProductCategory $category)
    {
        ActivityLog::record('product_category.deleted', $category);
        $category->delete();

        return redirect()->route('admin.product-categories')->with('success', 'Category deleted. Products remain and become uncategorized.');
    }

    public function seo()
    {
        $pages = ['home' => 'Home', 'about' => 'About', 'products.index' => 'Products', 'services.index' => 'Services', 'portfolio.index' => 'Portfolio', 'blog.index' => 'Insights', 'industries' => 'Industries', 'contact' => 'Contact', 'privacy' => 'Privacy policy', 'terms' => 'Terms'];

        return view('admin.seo', ['pages' => $pages, 'seo' => PageSeo::all()->keyBy('page_key')]);
    }

    public function updateSeo(Request $request, string $pageKey)
    {
        $allowed = ['home', 'about', 'products.index', 'services.index', 'portfolio.index', 'blog.index', 'industries', 'contact', 'privacy', 'terms'];
        abort_unless(in_array($pageKey, $allowed, true), 404);
        $data = $request->validate(['title' => 'nullable|string|max:190', 'description' => 'nullable|string|max:320', 'canonical_url' => 'nullable|url|max:500', 'robots' => ['required', Rule::in(['index,follow', 'index,nofollow', 'noindex,follow', 'noindex,nofollow'])], 'og_image' => 'nullable|image|max:5120', 'remove_og_image' => 'nullable|boolean']);
        unset($data['remove_og_image']);
        if ($request->hasFile('og_image') || $request->boolean('remove_og_image')) {
            $prior = PageSeo::where('page_key',$pageKey)->value('og_image');
            if ($prior) {
                Storage::disk('public')->delete($prior);
            } $data['og_image'] = $request->hasFile('og_image') ? $request->file('og_image')->store('seo','public') : null;
        }
        PageSeo::updateOrCreate(['page_key' => $pageKey],$data);
        ActivityLog::record('seo.updated',null,['page' => $pageKey]);

        return back()->with('success','SEO settings saved.');
    }
}
