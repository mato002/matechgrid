<?php

use App\Http\Controllers\AdminCatalogController;
use App\Http\Controllers\AdminContentController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminProductBrandingController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\PublicSiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/about', [PublicSiteController::class, 'about'])->name('about');
Route::get('/products', [PublicSiteController::class, 'products'])->name('products.index');
Route::get('/api/products/{product:slug}/branding', [PublicSiteController::class, 'productBranding'])->name('products.branding');
Route::get('/products/{product:slug}', [PublicSiteController::class, 'product'])->name('products.show');
Route::get('/services', [PublicSiteController::class, 'services'])->name('services.index');
Route::get('/services/{service:slug}', [PublicSiteController::class, 'service'])->name('services.show');
Route::get('/portfolio', [PublicSiteController::class, 'portfolio'])->name('portfolio.index');
Route::get('/portfolio/{project:slug}', [PublicSiteController::class, 'project'])->name('portfolio.show');
Route::get('/insights', [PublicSiteController::class, 'blog'])->name('blog.index');
Route::get('/insights/{post:slug}', [PublicSiteController::class, 'post'])->name('blog.show');
Route::get('/industries', [PublicSiteController::class, 'industries'])->name('industries');
Route::get('/industries/{industry:slug}', [PublicSiteController::class, 'industry'])->name('industries.show');
Route::get('/contact', [PublicSiteController::class, 'contact'])->name('contact');
Route::get('/privacy-policy', [PublicSiteController::class, 'policy'])->name('privacy');
Route::get('/terms', [PublicSiteController::class, 'terms'])->name('terms');
Route::post('/inquiries', [InquiryController::class, 'store'])->middleware('throttle:5,1')->name('inquiries.store');
Route::get('/sitemap.xml', [PublicSiteController::class, 'sitemap'])->name('sitemap');
Route::get('/admin/login', [AdminController::class, 'login'])->name('admin.login');
Route::post('/admin/login', [AdminController::class, 'authenticate'])->middleware('throttle:5,1')->name('admin.authenticate');
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::post('/logout', [AdminController::class, 'logout'])->name('logout');
    Route::get('/', [AdminController::class, 'dashboard'])->middleware('admin.role:super_admin,content_manager,sales_manager')->name('dashboard');
    Route::get('/search', [AdminController::class, 'search'])->middleware('admin.role:super_admin,content_manager,sales_manager')->name('search');
    Route::middleware('admin.role:super_admin')->group(function () {
        Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
        Route::put('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::post('/users', [AdminController::class, 'createUser'])->name('users.create');
        Route::get('/users/{user}', [AdminController::class, 'showUser'])->name('users.show');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::get('/activity', [AdminController::class, 'activity'])->name('activity');
        Route::get('/seo', [AdminController::class, 'seo'])->name('seo');
        Route::put('/seo/{pageKey}', [AdminController::class, 'updateSeo'])->name('seo.update');
    });
    Route::middleware('admin.role:super_admin,content_manager')->group(function () {
        Route::get('/product-branding', [AdminProductBrandingController::class, 'index'])->name('product-branding.index');
        Route::get('/product-branding/{product}', [AdminProductBrandingController::class, 'edit'])->name('product-branding.edit');
        Route::put('/product-branding/{product}', [AdminProductBrandingController::class, 'update'])->name('product-branding.update');
        Route::get('/product-categories', [AdminController::class, 'productCategories'])->name('product-categories');
        Route::post('/product-categories', [AdminController::class, 'saveProductCategory'])->name('product-categories.save');
        Route::get('/product-categories/{category}', [AdminController::class, 'showProductCategory'])->name('product-categories.show');
        Route::get('/product-categories/{category}/edit', [AdminController::class, 'editProductCategory'])->name('product-categories.edit');
        Route::put('/product-categories/{category}', [AdminController::class, 'updateProductCategory'])->name('product-categories.update');
        Route::delete('/product-categories/{category}', [AdminController::class, 'deleteProductCategory'])->name('product-categories.delete');
        Route::delete('/product-images/{image}', [AdminCatalogController::class, 'deleteProductImage'])->name('product-images.delete');
        Route::get('/blog-categories', [AdminController::class, 'blogCategories'])->name('blog-categories');
        Route::post('/blog-categories', [AdminController::class, 'saveBlogCategory'])->name('blog-categories.save');
        Route::get('/blog-categories/{category}', [AdminController::class, 'showBlogCategory'])->name('blog-categories.show');
        Route::get('/blog-categories/{category}/edit', [AdminController::class, 'editBlogCategory'])->name('blog-categories.edit');
        Route::put('/blog-categories/{category}', [AdminController::class, 'updateBlogCategory'])->name('blog-categories.update');
        Route::delete('/blog-categories/{category}', [AdminController::class, 'deleteBlogCategory'])->name('blog-categories.delete');
        Route::get('/{kind}', [AdminCatalogController::class, 'index'])->whereIn('kind', ['products', 'services'])->name('catalog.index');
        Route::get('/{kind}/create', [AdminCatalogController::class, 'create'])->whereIn('kind', ['products', 'services'])->name('catalog.create');
        Route::post('/{kind}', [AdminCatalogController::class, 'store'])->whereIn('kind', ['products', 'services'])->name('catalog.store');
        Route::get('/{kind}/{id}', [AdminCatalogController::class, 'show'])->whereIn('kind', ['products', 'services'])->whereNumber('id')->name('catalog.show');
        Route::get('/{kind}/{id}/edit', [AdminCatalogController::class, 'edit'])->whereIn('kind', ['products', 'services'])->whereNumber('id')->name('catalog.edit');
        Route::put('/{kind}/{id}', [AdminCatalogController::class, 'update'])->whereIn('kind', ['products', 'services'])->whereNumber('id')->name('catalog.update');
        Route::delete('/{kind}/{id}', [AdminCatalogController::class, 'destroy'])->whereIn('kind', ['products', 'services'])->whereNumber('id')->name('catalog.destroy');
    });
    Route::middleware('admin.role:super_admin,content_manager')->group(function () {
        Route::delete('/project-images/{image}', [AdminContentController::class, 'deleteProjectImage'])->name('project-images.delete');
        Route::get('/content/{kind}', [AdminContentController::class, 'index'])->whereIn('kind', ['projects', 'posts', 'faqs', 'testimonials', 'industries'])->name('content.index');
        Route::get('/content/{kind}/create', [AdminContentController::class, 'create'])->whereIn('kind', ['projects', 'posts', 'faqs', 'testimonials', 'industries'])->name('content.create');
        Route::post('/content/{kind}', [AdminContentController::class, 'store'])->whereIn('kind', ['projects', 'posts', 'faqs', 'testimonials', 'industries'])->name('content.store');
        Route::get('/content/{kind}/{id}', [AdminContentController::class, 'show'])->whereIn('kind', ['projects', 'posts', 'faqs', 'testimonials', 'industries'])->whereNumber('id')->name('content.show');
        Route::get('/content/{kind}/{id}/edit', [AdminContentController::class, 'edit'])->whereIn('kind', ['projects', 'posts', 'faqs', 'testimonials', 'industries'])->whereNumber('id')->name('content.edit');
        Route::put('/content/{kind}/{id}', [AdminContentController::class, 'update'])->whereIn('kind', ['projects', 'posts', 'faqs', 'testimonials', 'industries'])->whereNumber('id')->name('content.update');
        Route::delete('/content/{kind}/{id}', [AdminContentController::class, 'destroy'])->whereIn('kind', ['projects', 'posts', 'faqs', 'testimonials', 'industries'])->name('content.destroy');
    });
    Route::middleware('admin.role:super_admin,sales_manager')->group(function () {
        Route::get('/demos', [AdminController::class, 'demos'])->name('demos');
        Route::get('/demos/{inquiry}', [AdminController::class, 'showDemo'])->name('demos.show');
        Route::get('/inquiries', [AdminController::class, 'inquiries'])->name('inquiries');
        Route::get('/inquiries/{inquiry}', [AdminController::class, 'showInquiry'])->name('inquiries.show');
        Route::patch('/inquiries/{inquiry}', [AdminController::class, 'updateInquiry'])->name('inquiries.update');
        Route::patch('/demos/{inquiry}', [AdminController::class, 'updateDemo'])->name('demos.update');
    });
});
