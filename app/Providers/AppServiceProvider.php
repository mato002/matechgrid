<?php

namespace App\Providers;

use App\Models\Inquiry;
use App\Models\PageSeo;
use App\Models\Setting;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('site.layout', function ($view): void {
            $routeName = request()->route()?->getName();
            $view->with('pageSeo', $routeName ? PageSeo::where('page_key', $routeName)->first() : null);
            $view->with('companyName', Setting::get('company_name', 'MatechGrid Softwares'));
            $view->with('brandTagline', Setting::get('tagline', 'Building Technology. Powering Businesses.'));

            $qrRenderer = new ImageRenderer(
                new RendererStyle(180, 8),
                new SvgImageBackEnd,
            );

            $view->with('systemQrCode', (new Writer($qrRenderer))->writeString(url('/')));
        });
        View::composer('admin.layout', function ($view): void {
            if (auth()->check() && in_array(auth()->user()->role, ['super_admin', 'sales_manager'], true)) {
                $view->with('newInquiryCount', Inquiry::where('status', 'New')->count());
                $view->with('pendingDemoCount', Inquiry::where('type', 'demo')->where(fn ($q) => $q->whereNull('demo_status')->orWhere('demo_status', 'pending'))->count());
            }
        });
    }
}
