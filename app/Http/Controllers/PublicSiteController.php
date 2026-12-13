<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class PublicSiteController extends Controller
{
    public function home()
    {
        return view('site.home', [
            'products' => Product::with('category')->where('published', true)->where('featured', true)->latest()->take(3)->get(),
            'services' => Service::where('published', true)->take(6)->get(),
            'projects' => Project::where('published', true)->where('featured', true)->take(3)->get(),
            'faqs' => Faq::where('published', true)->orderBy('sort_order')->take(6)->get(),
            'testimonials' => Testimonial::where('approved', true)->where('published', true)->latest()->take(3)->get(),
        ]);
    }

    public function about()
    {
        $company = Setting::get('company_name', 'MatechGrid Softwares');

        return view('site.page', ['title' => 'About '.$company, 'eyebrow' => 'Who we are', 'intro' => 'We build practical, reliable software that helps businesses work better.', 'sections' => [['title' => 'Our mission', 'body' => 'To help businesses solve real operational challenges through thoughtful software and dependable technology.'], ['title' => 'Our vision', 'body' => 'A future where every organization can use technology that fits the way it works and supports where it wants to go.'], ['title' => 'Values that guide our work', 'body' => 'Business first. Practical solutions. Clear collaboration. Responsible delivery. Ongoing support.'], ['title' => 'What we do', 'body' => 'MatechGrid develops business software, web and mobile applications, integrations, automation, and technology services for organizations across industries.'], ['title' => 'Our approach', 'body' => 'We listen first, shape a clear plan, design the experience and architecture, develop and integrate, test and deploy, then maintain and improve the solution.'], ['title' => 'Technology capabilities', 'body' => 'Our current website and application work uses Laravel, PHP, JavaScript, MySQL, HTML and CSS. Other technologies are selected to match project requirements.'], ['title' => 'Why work with MatechGrid', 'body' => 'We focus on your business requirements, offer customizable software options, plan for growth, and stay available for support and ongoing improvements.']]]);
    }

    public function products(Request $request)
    {
        $sort = in_array($request->query('sort'), ['featured', 'newest', 'name'], true)
            ? $request->query('sort')
            : 'featured';

        $productQuery = Product::with(['category', 'features'])
            ->where('published', true)
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q')->trim()->toString().'%';
                $query->where(function ($search) use ($term) {
                    $search->where('name', 'like', $term)
                        ->orWhere('short_description', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhereHas('features', fn ($features) => $features->where('feature', 'like', $term));
                });
            })
            ->when($request->filled('category'), fn ($query) => $query->whereHas('category', fn ($category) => $category->where('slug', $request->string('category')->toString())))
            ->when($request->filled('availability'), fn ($query) => $query->where('availability', $request->string('availability')->toString()));

        match ($sort) {
            'newest' => $productQuery->latest('created_at'),
            'name' => $productQuery->orderBy('name')->orderBy('id'),
            default => $productQuery->orderByDesc('featured')->latest('updated_at'),
        };

        $products = $productQuery->paginate(9)->withQueryString();
        $categories = ProductCategory::query()
            ->withCount(['products' => fn ($query) => $query->where('published', true)])
            ->orderBy('name')
            ->get();
        $availabilityOptions = Product::where('published', true)
            ->select('availability')
            ->distinct()
            ->orderBy('availability')
            ->pluck('availability');
        $catalogStats = [
            'products' => Product::where('published', true)->count(),
            'customizable' => Product::where('published', true)->where('availability', 'Customizable')->count(),
            'categories' => $categories->where('products_count', '>', 0)->count(),
        ];

        return view('site.products-catalogue', compact('products', 'categories', 'availabilityOptions', 'catalogStats', 'sort'));
    }

    public function product(Product $product)
    {
        abort_unless($product->published, 404);

        return view('site.product', ['product' => $product->load('category'), 'related' => Product::where('published', true)->where('id', '!=', $product->id)->take(3)->get()]);
    }

    public function productBranding(Product $product)
    {
        abort_unless($product->published, 404);

        return response()->json($product->brandingManifest())
            ->header('Cache-Control', 'public, max-age=300, s-maxage=900');
    }

    public function services()
    {
        return view('site.cards', ['title' => 'Services', 'eyebrow' => 'How we help', 'intro' => 'Technology services grounded in your business goals.', 'items' => Service::where('published', true)->orderBy('title')->get(), 'kind' => 'service']);
    }

    public function service(Service $service)
    {
        abort_unless($service->published, 404);

        return view('site.service', ['service' => $service]);
    }

    public function portfolio()
    {
        return view('site.cards', ['title' => 'Portfolio', 'eyebrow' => 'Selected work', 'intro' => 'Project examples will appear here as authorized work is published.', 'items' => Project::where('published', true)->orderByDesc('featured')->latest()->paginate(9), 'kind' => 'project']);
    }

    public function project(Project $project)
    {
        abort_unless($project->published, 404);

        return view('site.project', ['project' => $project->load('images')]);
    }

    public function blog(Request $request)
    {
        $posts = Post::with(['category', 'author'])->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($s) => $s->where('title', 'like', '%'.$request->q.'%')->orWhere('excerpt', 'like', '%'.$request->q.'%')->orWhere('body', 'like', '%'.$request->q.'%')))
            ->when($request->filled('category'), fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $request->category)))
            ->orderByDesc('featured')->orderByDesc('published_at')->paginate(9)->withQueryString();

        return view('site.blog', ['posts' => $posts, 'categories' => BlogCategory::orderBy('name')->get()]);
    }

    public function post(Post $post)
    {
        abort_unless($post->status === 'published' && $post->published_at && $post->published_at->lte(now()), 404);

        return view('site.post', ['post' => $post->load(['category', 'author']), 'related' => Post::where('status', 'published')->where('id', '!=', $post->id)->orderByDesc('published_at')->take(3)->get()]);
    }

    public function industries()
    {
        return view('site.industries', ['industries' => Industry::where('published', true)->orderBy('name')->get()]);
    }

    public function industry(Industry $industry)
    {
        abort_unless($industry->published, 404);

        return view('site.industry', compact('industry'));
    }

    public function contact()
    {
        return view('site.contact');
    }

    public function policy()
    {
        return view('site.page', ['title' => 'Privacy Policy', 'eyebrow' => 'Your information', 'intro' => 'We use information you submit to respond to your requests and provide the services you ask for.', 'sections' => [['title' => 'Information we collect', 'body' => 'Contact details and project information you choose to submit through our forms.'], ['title' => 'How we use information', 'body' => 'To respond to inquiries, arrange demonstrations, prepare proposals, and improve our services. We do not sell your personal information.'], ['title' => 'Contact', 'body' => 'For questions about this policy, contact us using the details shown on our contact page.']]]);
    }

    public function terms()
    {
        return view('site.page', ['title' => 'Terms and Conditions', 'eyebrow' => 'Website terms', 'intro' => 'These terms apply to your use of the MatechGrid Softwares website.', 'sections' => [['title' => 'Website information', 'body' => 'Website content describes our services and product concepts. Specific scope, pricing, delivery and support terms are agreed in a written proposal or contract.'], ['title' => 'Intellectual property', 'body' => 'Unless stated otherwise, website content belongs to MatechGrid Softwares. You may not reproduce it for commercial use without permission.'], ['title' => 'Contact', 'body' => 'Contact our team if you have questions about these terms.']]]);
    }

    public function sitemap()
    {
        $urls = collect([URL::to('/'), URL::to('/about'), URL::to('/products'), URL::to('/services'), URL::to('/portfolio'), URL::to('/insights'), URL::to('/industries'), URL::to('/contact'), URL::to('/privacy-policy'), URL::to('/terms')])->merge(Product::where('published', true)->get()->map(fn ($p) => route('products.show', $p->slug)))->merge(Service::where('published', true)->get()->map(fn ($s) => route('services.show', $s->slug)))->merge(Project::where('published', true)->get()->map(fn ($p) => route('portfolio.show', $p->slug)))->merge(Industry::where('published', true)->get()->map(fn ($i) => route('industries.show', $i->slug)))->merge(Post::where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())->get()->map(fn ($p) => route('blog.show',$p->slug)));

        return response()->view('site.sitemap',['urls' => $urls])->header('Content-Type','application/xml');
    }
}
