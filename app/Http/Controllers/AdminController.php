<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AdminRole;
use App\Models\BlogCategory;
use App\Models\Client;
use App\Models\ClientFeedback;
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
use App\Support\Totp;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class AdminController extends Controller
{
    public function login()
    {
        return view('admin.login');
    }

    public function forgotPassword()
    {
        return view('admin.forgot-password');
    }

    public function sendPasswordResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        $user = User::where('email', $data['email'])->whereIn('role', AdminRole::query()->select('key'))->first();

        if ($user) {
            $broker = Password::broker();
            if (! $broker->getRepository()->recentlyCreatedToken($user)) {
                $token = $broker->createToken($user);
                $user->sendPasswordResetNotification($token);
            }
        }

        return back()->with('status', __('If an administrator account matches that email, a password reset link is on its way.'));
    }

    public function resetPasswordForm(Request $request, string $token)
    {
        return view('admin.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $status = Password::broker()->reset($data, function (User $user, string $password): void {
            abort_unless(AdminRole::where('key', $user->role)->exists(), 404);
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('admin.login')->with('status', __($status));
        }

        return back()->withErrors(['email' => __($status)]);
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::validate($credentials)) {
            return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
        }
        $user = User::where('email', $credentials['email'])->first();
        if (! $user?->adminRole()->exists()) {
            return back()->withErrors(['email' => 'This account does not have administrator access.'])->onlyInput('email');
        }
        if ($user->hasTwoFactorEnabled()) {
            $request->session()->regenerate();
            $request->session()->put([
                'admin_two_factor_user_id' => $user->id,
                'admin_two_factor_remember' => $request->boolean('remember'),
                'admin_two_factor_started_at' => now()->timestamp,
            ]);

            return redirect()->route('admin.two-factor.challenge');
        }
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        ActivityLog::record('auth.login');

        return redirect()->intended(route('admin.dashboard'));
    }

    public function twoFactorChallenge(Request $request): View|RedirectResponse
    {
        if (! $this->pendingTwoFactorUser($request)) {
            return redirect()->route('admin.login');
        }

        return view('admin.two-factor-challenge');
    }

    public function verifyTwoFactorChallenge(Request $request): RedirectResponse
    {
        $user = $this->pendingTwoFactorUser($request);
        abort_unless($user, 403);
        $data = $request->validate(['code' => ['required', 'string', 'max:32']]);
        $code = preg_replace('/\s+/', '', $data['code']);
        $valid = Totp::verify($user->two_factor_secret, $code);
        $recoveryCodes = $user->two_factor_recovery_codes ?? [];
        if (! $valid) {
            foreach ($recoveryCodes as $index => $hash) {
                if (Hash::check(strtoupper($code), $hash)) {
                    unset($recoveryCodes[$index]);
                    $user->forceFill(['two_factor_recovery_codes' => array_values($recoveryCodes)])->save();
                    $valid = true;
                    break;
                }
            }
        }
        if (! $valid) {
            return back()->withErrors(['code' => 'That code is invalid or has already been used.']);
        }

        $remember = (bool) $request->session()->pull('admin_two_factor_remember', false);
        $request->session()->forget(['admin_two_factor_user_id', 'admin_two_factor_started_at']);
        Auth::login($user, $remember);
        $request->session()->regenerate();
        ActivityLog::record('auth.login_two_factor');

        return redirect()->intended(route('admin.dashboard'));
    }

    private function pendingTwoFactorUser(Request $request): ?User
    {
        $id = $request->session()->get('admin_two_factor_user_id');
        $started = (int) $request->session()->get('admin_two_factor_started_at', 0);
        if (! $id || $started < now()->subMinutes(10)->timestamp) {
            $request->session()->forget(['admin_two_factor_user_id', 'admin_two_factor_remember', 'admin_two_factor_started_at']);

            return null;
        }

        $user = User::whereKey($id)->whereIn('role', AdminRole::query()->select('key'))->first();

        return $user?->hasTwoFactorEnabled() ? $user : null;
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
        $user = auth()->user();
        $canSales = $user->hasAdminPermission('sales.manage');
        $canProducts = $user->hasAdminPermission('products.manage');
        $canServices = $user->hasAdminPermission('services.manage');
        $canPortfolio = $user->hasAdminPermission('portfolio.manage');
        $canBlog = $user->hasAdminPermission('blog.manage');
        $canClients = $user->hasAdminPermission('clients.manage');
        $canContent = $canProducts || $canServices || $canPortfolio || $canBlog || $canClients;
        if ($canSales && ! $canContent) {
            return view('admin.dashboard-sales', ['newInquiries' => Inquiry::where('status', 'New')->count(), 'pendingDemos' => Inquiry::where('type', 'demo')->where(fn ($q) => $q->whereNull('demo_status')->orWhere('demo_status', 'pending'))->count(), 'recent' => Inquiry::latest()->paginate(8)]);
        }
        $stats = [];
        $statLinks = [];
        $newInquiryCount = 0;
        $pendingDemoCount = 0;
        if ($canSales) {
            $newInquiryCount = Inquiry::where('status', 'New')->count();
            $pendingDemoCount = Inquiry::where('type', 'demo')->where(fn ($q) => $q->whereNull('demo_status')->orWhere('demo_status', 'pending'))->count();
            $stats['Total inquiries'] = Inquiry::count();
            $statLinks['Total inquiries'] = route('admin.inquiries');
        }
        if ($canProducts) {
            $stats += ['Products' => Product::count(), 'Published products' => Product::where('published', true)->count(), 'Coming soon' => Product::where('availability', 'Coming Soon')->count()];
            $statLinks += [
                'Products' => route('admin.catalog.index', 'products'),
                'Published products' => route('admin.catalog.index', ['products', 'status' => 'published']),
                'Coming soon' => route('admin.catalog.index', ['products', 'availability' => 'Coming Soon']),
            ];
        }
        if ($canServices) {
            $stats['Services'] = Service::count();
            $statLinks['Services'] = route('admin.catalog.index', 'services');
        }
        if ($canPortfolio) {
            $stats['Portfolio projects'] = Project::count();
            $statLinks['Portfolio projects'] = route('admin.content.index', 'projects');
        }
        if ($canBlog) {
            $stats['Published blog posts'] = Post::where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())->count();
            $statLinks['Published blog posts'] = route('admin.content.index', 'posts');
        }
        if ($canClients) {
            $stats['Clients'] = Client::count();
            $statLinks['Clients'] = route('admin.clients');
            $stats['Client feedback to review'] = ClientFeedback::where('approved', false)->count();
            $statLinks['Client feedback to review'] = route('admin.clients', ['feedback' => 'pending']);
        }
        $now = now();
        $currentMonthInquiries = $canSales ? Inquiry::whereBetween('created_at', [$now->copy()->startOfMonth(), $now])->count() : 0;
        $previousMonthInquiries = $canSales ? Inquiry::whereBetween('created_at', [$now->copy()->subMonth()->startOfMonth(), $now->copy()->startOfMonth()])->count() : 0;
        $contentTypes = [Product::class, Service::class, Project::class, Post::class, Faq::class, Testimonial::class, Industry::class, BlogCategory::class, ProductCategory::class, Client::class, ClientFeedback::class];
        $activityQuery = ActivityLog::with('user')->latest();
        if ($user->hasAdminPermission('activity.view')) {
            // Activity access is explicit.
        } elseif ($canContent) {
            $activityQuery->whereIn('subject_type', $contentTypes);
        } else {
            $activityQuery->whereRaw('1 = 0');
        }
        $days = collect(range(6, 0))->map(fn ($daysAgo) => $now->copy()->subDays($daysAgo)->startOfDay());
        $dailyCounts = $canSales ? Inquiry::where('created_at', '>=', $days->first())->get(['created_at'])->groupBy(fn ($item) => $item->created_at->toDateString())->map->count() : collect();
        $inquiryTrend = $days->map(fn ($day) => ['label' => $day->format('D'), 'date' => $day->toDateString(), 'count' => (int) $dailyCounts->get($day->toDateString(), 0)]);
        $statusCounts = $canSales ? Inquiry::selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status') : collect();
        $followUps = $canSales ? Inquiry::whereNotNull('follow_up_at')->whereDate('follow_up_at', '<=', $now)->whereNotIn('status', ['Converted', 'Closed'])->orderBy('follow_up_at')->take(5)->get() : collect();
        $overdueFollowUpCount = $canSales ? Inquiry::whereNotNull('follow_up_at')->whereDate('follow_up_at', '<=', $now->toDateString())->whereNotIn('status', ['Converted', 'Closed'])->count() : 0;
        $upcomingDemos = $canSales ? Inquiry::where('type', 'demo')->whereIn('demo_status', ['pending', 'confirmed', 'rescheduled'])->whereNotNull('preferred_date')->whereDate('preferred_date', '>=', $now->toDateString())->orderBy('preferred_date')->take(5)->get() : collect();
        $recentContent = collect();
        if ($canProducts) {
            $recentContent = $recentContent->concat(Product::latest('updated_at')->take(3)->get(['id', 'name as title', 'updated_at'])->map(fn ($item) => ['title' => $item->title, 'type' => 'Product', 'updated_at' => $item->updated_at, 'url' => route('admin.catalog.edit', ['products', $item->id])]));
        }
        if ($canBlog) {
            $recentContent = $recentContent->concat(Post::latest('updated_at')->take(3)->get(['id', 'title', 'updated_at'])->map(fn ($item) => ['title' => $item->title, 'type' => 'Article', 'updated_at' => $item->updated_at, 'url' => route('admin.content.edit', ['posts', $item->id])]));
        }
        if ($canPortfolio) {
            $recentContent = $recentContent->concat(Project::latest('updated_at')->take(3)->get(['id', 'title', 'updated_at'])->map(fn ($item) => ['title' => $item->title, 'type' => 'Project', 'updated_at' => $item->updated_at, 'url' => route('admin.content.edit', ['projects', $item->id])]));
        }
        $recentContent = $recentContent->sortByDesc('updated_at')->take(6)->values();

        return view('admin.dashboard', [
            'stats' => $stats, 'recent' => $canSales ? Inquiry::latest()->take(6)->get() : collect(), 'recentActivity' => $activityQuery->take(8)->get(),
            'inquiryTrend' => $inquiryTrend, 'statusCounts' => $statusCounts, 'currentMonthInquiries' => $currentMonthInquiries, 'previousMonthInquiries' => $previousMonthInquiries,
            'followUps' => $canSales ? $followUps : collect(), 'upcomingDemos' => $canSales ? $upcomingDemos : collect(), 'recentContent' => $recentContent,
            'statLinks' => $statLinks, 'overdueFollowUpCount' => $overdueFollowUpCount,
            'newInquiryCount' => $newInquiryCount, 'pendingDemoCount' => $pendingDemoCount,
            'canSales' => $canSales, 'canProducts' => $canProducts, 'canServices' => $canServices, 'canBlog' => $canBlog,
            'canPortfolio' => $canPortfolio, 'canClients' => $canClients, 'canActivity' => $user->hasAdminPermission('activity.view'),
        ]);
    }

    public function search(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        abort_if(mb_strlen($term) > 120, 422);
        $results = collect();
        if ($term !== '') {
            $add = function ($query, callable $title, callable $subtitle, callable $url, string $type) use ($results) {
                foreach ($query->take(5)->get() as $item) {
                    $results->push(['title' => $title($item), 'subtitle' => $subtitle($item), 'url' => $url($item), 'type' => $type]);
                }
            };
            if (auth()->user()->hasAdminPermission('products.manage')) {
                $add(Product::where('name', 'like', "%{$term}%"), fn ($i) => $i->name, fn ($i) => $i->short_description, fn ($i) => route('admin.catalog.edit', ['products', $i->id]), 'Product');
            }
            if (auth()->user()->hasAdminPermission('services.manage')) {
                $add(Service::where('title', 'like', "%{$term}%"), fn ($i) => $i->title, fn ($i) => $i->description, fn ($i) => route('admin.catalog.edit', ['services', $i->id]), 'Service');
            }
            if (auth()->user()->hasAdminPermission('portfolio.manage')) {
                $add(Project::where('title', 'like', "%{$term}%"), fn ($i) => $i->title, fn ($i) => $i->category, fn ($i) => route('admin.content.edit', ['projects', $i->id]), 'Portfolio');
                $add(Faq::where('question', 'like', "%{$term}%"), fn ($i) => $i->question, fn ($i) => $i->answer, fn ($i) => route('admin.content.edit', ['faqs', $i->id]), 'FAQ');
                $add(Testimonial::where('name', 'like', "%{$term}%"), fn ($i) => $i->name, fn ($i) => $i->company, fn ($i) => route('admin.content.edit', ['testimonials', $i->id]), 'Testimonial');
                $add(Industry::where('name', 'like', "%{$term}%"), fn ($i) => $i->name, fn ($i) => $i->description, fn ($i) => route('admin.content.edit', ['industries', $i->id]), 'Industry');
            }
            if (auth()->user()->hasAdminPermission('blog.manage')) {
                $add(Post::where('title', 'like', "%{$term}%"), fn ($i) => $i->title, fn ($i) => $i->excerpt, fn ($i) => route('admin.content.edit', ['posts', $i->id]), 'Article');
            }
            if (auth()->user()->hasAdminPermission('sales.manage')) {
                $add(Inquiry::where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('company', 'like', "%{$term}%")->orWhere('subject', 'like', "%{$term}%")), fn ($i) => $i->name, fn ($i) => $i->subject ?: $i->email, fn ($i) => route('admin.inquiries', ['q' => $i->email]), 'Inquiry');
            }
            if (auth()->user()->hasAdminPermission('clients.manage')) {
                $add(Client::where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('company', 'like', "%{$term}%")->orWhere('system_name', 'like', "%{$term}%")), fn ($i) => $i->company ?: $i->name, fn ($i) => $i->system_name, fn ($i) => route('admin.clients.show', $i), 'Client');
            }
        }

        return view('admin.search', ['term' => $term, 'results' => $results]);
    }

    public function inquiries(Request $request)
    {
        $items = Inquiry::query()->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->q.'%')->orWhere('email', 'like', '%'.$request->q.'%')->orWhere('company', 'like', '%'.$request->q.'%')))->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))->when($request->boolean('follow_up_due'), fn ($q) => $q->whereNotNull('follow_up_at')->whereDate('follow_up_at', '<=', today())->whereNotIn('status', ['Converted', 'Closed']))->latest()->paginate(15)->withQueryString();

        return view('admin.inquiries', ['items' => $items]);
    }

    public function showInquiry(Inquiry $inquiry): View
    {
        $replies = ActivityLog::with('user')
            ->where('action', 'inquiry.reply_sent')
            ->where('subject_type', Inquiry::class)
            ->where('subject_id', $inquiry->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.sales-show', compact('inquiry', 'replies') + ['isDemo' => $inquiry->type === 'demo']);
    }

    public function showDemo(Inquiry $inquiry): View
    {
        abort_unless($inquiry->type === 'demo', 404);

        $replies = ActivityLog::with('user')
            ->where('action', 'inquiry.reply_sent')
            ->where('subject_type', Inquiry::class)
            ->where('subject_id', $inquiry->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.sales-show', compact('inquiry', 'replies') + ['isDemo' => true]);
    }

    public function replyInquiry(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $data = $request->validate([
            'reply_subject' => 'required|string|max:190',
            'reply_body' => 'required|string|max:10000',
        ]);

        if (config('mail.default') === 'log') {
            return back()->withErrors([
                'reply' => 'Outgoing email is disabled because MAIL_MAILER is set to log. Configure SMTP mail settings before sending from the admin panel.',
            ])->withInput();
        }

        try {
            Mail::raw($data['reply_body'], function ($message) use ($inquiry, $data): void {
                $message->to($inquiry->email)->subject($data['reply_subject']);

                if (config('mail.from.address')) {
                    $message->replyTo(config('mail.from.address'), config('mail.from.name'));
                }
            });
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'reply' => 'The email could not be sent. Check the outgoing mail configuration and try again.',
            ])->withInput();
        }

        ActivityLog::record('inquiry.reply_sent', $inquiry, [
            'recipient' => $inquiry->email,
            'subject' => $data['reply_subject'],
            'body' => $data['reply_body'],
        ]);

        if ($inquiry->status === 'New') {
            $inquiry->update(['status' => 'Contacted']);
        }

        return redirect()->route($inquiry->type === 'demo' ? 'admin.demos.show' : 'admin.inquiries.show', $inquiry)
            ->with('success', 'Reply sent to '.$inquiry->email.'.');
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
        abort_unless(auth()->user()->hasAdminPermission('settings.manage'), 403);

        return view('admin.settings', ['settings' => Setting::pluck('value', 'key')]);
    }

    public function updateSettings(Request $request)
    {
        abort_unless(auth()->user()->hasAdminPermission('settings.manage'), 403);
        $data = $request->validate(['company_name' => 'required|string|max:190', 'tagline' => 'nullable|string|max:190', 'email' => 'nullable|email|max:190', 'phone' => 'nullable|string|max:60', 'whatsapp' => 'nullable|string|max:60', 'address' => 'nullable|string|max:500', 'footer_description' => 'nullable|string|max:1000', 'copyright_text' => 'nullable|string|max:240', 'inquiry_notification_email' => 'nullable|email|max:190', 'linkedin_url' => 'nullable|url|max:500', 'facebook_url' => 'nullable|url|max:500', 'instagram_url' => 'nullable|url|max:500', 'logo_upload' => 'nullable|image|max:1048576', 'favicon_upload' => 'nullable|image|max:1048576', 'about_hero_image_upload' => 'nullable|image|max:1048576', 'services_hero_image_upload' => 'nullable|image|max:1048576', 'remove_logo' => 'nullable|boolean', 'remove_favicon' => 'nullable|boolean', 'remove_about_hero_image' => 'nullable|boolean', 'remove_services_hero_image' => 'nullable|boolean']);
        foreach (['logo_upload' => 'logo', 'favicon_upload' => 'favicon', 'about_hero_image_upload' => 'about_hero_image', 'services_hero_image_upload' => 'services_hero_image'] as $field => $key) {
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
        return view('admin.users', ['users' => User::with('adminRole')->orderBy('name')->paginate(20), 'roles' => AdminRole::orderByDesc('is_system')->orderBy('name')->get()]);
    }

    public function roles()
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);

        return view('admin.roles', ['roles' => AdminRole::withCount('users')->orderByDesc('is_system')->orderBy('name')->get(), 'permissions' => AdminRole::PERMISSIONS]);
    }

    public function createRole(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('admin_roles', 'name')],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::in(array_keys(AdminRole::PERMISSIONS))],
        ]);
        $key = 'custom_'.str_replace('-', '_', Str::slug($data['name']));
        if (AdminRole::where('key', $key)->exists()) {
            return back()->withErrors(['name' => 'A role with a similar name already exists.'])->withInput();
        }
        $role = AdminRole::create(['key' => $key, 'name' => $data['name'], 'permissions' => array_values(array_unique($data['permissions'] ?? [])), 'is_system' => false]);
        ActivityLog::record('role.created', $role, ['permissions' => $role->permissions]);

        return back()->with('success', 'Role created.');
    }

    public function updateRole(Request $request, AdminRole $role): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);
        abort_if($role->is_system, 403, 'Built-in roles are protected.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('admin_roles', 'name')->ignore($role->id)],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::in(array_keys(AdminRole::PERMISSIONS))],
        ]);
        $role->update(['name' => $data['name'], 'permissions' => array_values(array_unique($data['permissions'] ?? []))]);
        ActivityLog::record('role.updated', $role, ['permissions' => $role->permissions]);

        return back()->with('success', 'Role permissions saved.');
    }

    public function deleteRole(AdminRole $role): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);
        abort_if($role->is_system, 403, 'Built-in roles cannot be deleted.');
        if ($role->users()->exists()) {
            return back()->withErrors(['role' => 'Reassign this role’s administrators before deleting it.']);
        }
        ActivityLog::record('role.deleted', $role);
        $role->delete();

        return back()->with('success', 'Role deleted.');
    }

    public function showUser(User $user): View
    {
        $activity = ActivityLog::where('user_id', $user->id)->latest()->paginate(15);

        return view('admin.user-show', compact('user', 'activity'));
    }

    public function createUser(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:190', 'email' => 'required|email|unique:users,email', 'password' => 'required|string|min:12', 'role' => ['required', Rule::exists('admin_roles', 'key')]]);
        $assignedRole = AdminRole::where('key', $data['role'])->firstOrFail();
        if (! $this->canAssignAdminRole($assignedRole)) {
            return back()->withErrors(['role' => 'You can only assign a role with permissions you already hold.'])->withInput($request->except('password'));
        }
        $user = new User;
        $user->forceFill($data);
        $user->save();
        ActivityLog::record('user.created', $user, ['role' => $user->role]);

        return back()->with('success', 'Administrator account created.');
    }

    public function updateUser(Request $request, User $user)
    {
        abort_unless($user->adminRole()->exists(), 403, 'Customer accounts cannot be assigned administrator roles here.');
        $data = $request->validate(['role' => ['required', Rule::exists('admin_roles', 'key')]]);
        $assignedRole = AdminRole::where('key', $data['role'])->firstOrFail();
        if (! $this->canAssignAdminRole($assignedRole)) {
            return back()->withErrors(['role' => 'You can only assign a role with permissions you already hold.']);
        }
        if ($user->role === 'super_admin' && $data['role'] !== 'super_admin' && User::where('role', 'super_admin')->count() <= 1) {
            return back()->withErrors(['role' => 'At least one Super Admin must remain.']);
        } $user->forceFill($data)->save();
        ActivityLog::record('user.role_updated', $user, ['role' => $user->role]);

        return back()->with('success', 'Administrator role updated.');
    }

    private function canAssignAdminRole(AdminRole $role): bool
    {
        $actor = auth()->user();
        if ($actor->role === 'super_admin') {
            return true;
        }
        if ($role->key === 'super_admin') {
            return false;
        }

        foreach ($role->permissions ?? [] as $permission) {
            if (! $actor->hasAdminPermission($permission)) {
                return false;
            }
        }

        return true;
    }

    public function profile(): View
    {
        $user = auth()->user()->loadMissing('adminRole');
        $permissions = collect(AdminRole::PERMISSIONS)
            ->filter(fn ($label, $key) => $user->hasAdminPermission($key))
            ->values();
        $recentActivity = ActivityLog::where('user_id', $user->id)->latest()->take(8)->get();
        $currentSessionId = request()->session()->getId();
        $devices = DB::table(config('session.table'))
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(function ($session) use ($currentSessionId) {
                $ua = (string) $session->user_agent;
                $browser = str_contains($ua, 'Edg/') ? 'Microsoft Edge' : (str_contains($ua, 'Firefox/') ? 'Mozilla Firefox' : (str_contains($ua, 'Chrome/') ? 'Google Chrome' : (str_contains($ua, 'Safari/') ? 'Safari' : 'Unknown browser')));
                $platform = str_contains($ua, 'Windows') ? 'Windows' : (str_contains($ua, 'Android') ? 'Android' : (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') ? 'iOS' : (str_contains($ua, 'Mac OS') ? 'macOS' : (str_contains($ua, 'Linux') ? 'Linux' : 'Unknown device'))));
                $session->device_name = $browser.' on '.$platform;
                $session->is_current = hash_equals($currentSessionId, $session->id);

                return $session;
            });
        $setupStartedAt = (int) request()->session()->get('totp_setup_started_at', 0);
        if ($setupStartedAt < now()->subMinutes(10)->timestamp) {
            request()->session()->forget(['totp_setup_secret', 'totp_setup_started_at']);
        }
        $setupSecret = request()->session()->get('totp_setup_secret') ? Crypt::decryptString(request()->session()->get('totp_setup_secret')) : null;
        $setupUri = $setupSecret ? 'otpauth://totp/'.rawurlencode('MatechGrid:'.$user->email).'?secret='.$setupSecret.'&issuer='.rawurlencode('MatechGrid').'&algorithm=SHA1&digits=6&period=30' : null;
        $recoveryCodesOnce = request()->session()->pull('recovery_codes_once');
        $recoveryCodesOnce = $recoveryCodesOnce ? json_decode(Crypt::decryptString($recoveryCodesOnce), true) : null;

        return view('admin.profile', compact('user', 'permissions', 'recentActivity', 'devices', 'setupSecret', 'setupUri', 'currentSessionId', 'recoveryCodesOnce'));
    }

    public function beginTwoFactorSetup(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        if ($request->user()->hasTwoFactorEnabled()) {
            return back()->with('error', 'Authenticator sign-in is already enabled.');
        }
        $request->session()->put(['totp_setup_secret' => Crypt::encryptString(Totp::secret()), 'totp_setup_started_at' => now()->timestamp]);

        return back()->with('success', 'Scan the setup key in your authenticator app, then verify a current code to finish.');
    }

    public function twoFactorQr(Request $request): Response
    {
        $setupStartedAt = (int) $request->session()->get('totp_setup_started_at', 0);
        $encryptedSecret = $setupStartedAt >= now()->subMinutes(10)->timestamp ? $request->session()->get('totp_setup_secret') : null;
        abort_unless($encryptedSecret, 404);

        $secret = Crypt::decryptString($encryptedSecret);
        $user = $request->user();
        $uri = 'otpauth://totp/'.rawurlencode('MatechGrid:'.$user->email).'?secret='.$secret.'&issuer='.rawurlencode('MatechGrid').'&algorithm=SHA1&digits=6&period=30';
        $writer = new Writer(new ImageRenderer(new RendererStyle(280, 4), new SvgImageBackEnd));

        return response($writer->writeString($uri), 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'private, no-store, no-cache, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function confirmTwoFactorSetup(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'digits:6'], 'current_password' => ['required', 'current_password']]);
        $encryptedSecret = (int) $request->session()->get('totp_setup_started_at', 0) >= now()->subMinutes(10)->timestamp ? $request->session()->get('totp_setup_secret') : null;
        $secret = $encryptedSecret ? Crypt::decryptString($encryptedSecret) : null;
        if (! $secret || ! Totp::verify($secret, $request->string('code')->toString())) {
            return back()->withErrors(['code' => 'The code did not match. Check your authenticator and try again.']);
        }
        $codes = $this->newRecoveryCodes();
        $hashes = array_map(fn ($code) => Hash::make($code), $codes);
        $request->user()->forceFill(['two_factor_secret' => $secret, 'two_factor_recovery_codes' => $hashes, 'two_factor_confirmed_at' => now()])->save();
        $request->session()->forget(['totp_setup_secret', 'totp_setup_started_at']);
        ActivityLog::record('security.two_factor_enabled');

        return back()->with('recovery_codes_once', Crypt::encryptString(json_encode($codes)))->with('success', 'Authenticator sign-in is enabled. Save these recovery codes now.');
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password'], 'code' => ['required', 'string', 'max:32']]);
        $user = $request->user();
        $code = strtoupper(preg_replace('/\s+/', '', $request->string('code')->toString()));
        if (! $user->hasTwoFactorEnabled() || ! Totp::verify($user->two_factor_secret, $code)) {
            return back()->withErrors(['code' => 'Enter a valid authenticator code to disable this protection.']);
        }
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        ActivityLog::record('security.two_factor_disabled');

        return back()->with('success', 'Authenticator sign-in has been disabled.');
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password'], 'code' => ['required', 'digits:6']]);
        $user = $request->user();
        if (! $user->hasTwoFactorEnabled() || ! Totp::verify($user->two_factor_secret, $request->string('code')->toString())) {
            return back()->withErrors(['code' => 'Enter a valid authenticator code to replace recovery codes.']);
        }
        $codes = $this->newRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => array_map(fn ($code) => Hash::make($code), $codes)])->save();
        ActivityLog::record('security.recovery_codes_regenerated');

        return back()->with('recovery_codes_once', Crypt::encryptString(json_encode($codes)))->with('success', 'New recovery codes created. Previous codes are no longer valid.');
    }

    private function newRecoveryCodes(): array
    {
        return collect(range(1, 8))->map(fn () => strtoupper(Str::random(4).'-'.Str::random(4)))->all();
    }

    public function revokeDevice(Request $request, string $sessionId): RedirectResponse
    {
        abort_if(hash_equals($request->session()->getId(), $sessionId), 422, 'Use the sign out button to end this session.');
        DB::table(config('session.table'))->where('user_id', $request->user()->id)->where('id', $sessionId)->delete();
        ActivityLog::record('security.device_revoked', null, ['session' => substr(hash('sha256', $sessionId), 0, 12)]);

        return back()->with('success', 'That device has been signed out.');
    }

    public function revokeOtherDevices(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        DB::table(config('session.table'))->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();
        ActivityLog::record('security.other_devices_revoked');

        return back()->with('success', 'All other signed-in devices have been signed out.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
        ]);
        $user->fill($data)->save();
        ActivityLog::record('profile.updated', $user, ['fields' => array_keys($data)]);

        return back()->with('success', 'Your profile details were updated.');
    }

    public function updateProfilePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $user = $request->user();
        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        ActivityLog::record('profile.password_updated', $user);

        return back()->with('success', 'Your password was changed.');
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
        $data = $request->validate(['title' => 'nullable|string|max:190', 'description' => 'nullable|string|max:320', 'canonical_url' => 'nullable|url|max:500', 'robots' => ['required', Rule::in(['index,follow', 'index,nofollow', 'noindex,follow', 'noindex,nofollow'])], 'og_image' => 'nullable|image|max:1048576', 'remove_og_image' => 'nullable|boolean']);
        unset($data['remove_og_image']);
        if ($request->hasFile('og_image') || $request->boolean('remove_og_image')) {
            $prior = PageSeo::where('page_key', $pageKey)->value('og_image');
            if ($prior) {
                Storage::disk('public')->delete($prior);
            } $data['og_image'] = $request->hasFile('og_image') ? $request->file('og_image')->store('seo', 'public') : null;
        }
        PageSeo::updateOrCreate(['page_key' => $pageKey], $data);
        ActivityLog::record('seo.updated', null, ['page' => $pageKey]);

        return back()->with('success', 'SEO settings saved.');
    }
}
