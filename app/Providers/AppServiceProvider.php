<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\PageSeo;
use App\Models\Inquiry;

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
            $view->with('pageSeo', $routeName ? PageSeo::where('page_key',$routeName)->first() : null);
        });
        View::composer('admin.layout', function ($view): void {
            if (auth()->check() && in_array(auth()->user()->role,['super_admin','sales_manager'],true)) {
                $view->with('newInquiryCount',Inquiry::where('status','New')->count());
                $view->with('pendingDemoCount',Inquiry::where('type','demo')->where(fn($q)=>$q->whereNull('demo_status')->orWhere('demo_status','pending'))->count());
            }
        });
    }
}
