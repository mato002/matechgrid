<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    protected $fillable = [
        'product_category_id', 'name', 'slug', 'short_description', 'description', 'availability', 'product_url', 'image',
        'target_customers', 'deployment_options', 'featured', 'published', 'seo_title', 'seo_description',
        'brand_logo_path', 'brand_icon_path', 'brand_favicon_path', 'brand_logo_light_path', 'brand_logo_dark_path',
        'brand_primary_color', 'brand_secondary_color', 'brand_font_family',
    ];

    protected function casts(): array
    {
        return ['featured' => 'boolean', 'published' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function features(): HasMany
    {
        return $this->hasMany(ProductFeature::class)->orderBy('sort_order');
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(ProductFaq::class)->orderBy('sort_order');
    }

    /** A distinct, locally bundled Font Awesome pictogram for catalogue previews. */
    public function catalogueIcon(): string
    {
        $name = mb_strtolower($this->name);

        return match (true) {
            str_contains($name, 'utility'), str_contains($name, 'water'), str_contains($name, 'electric') => 'fa-droplet',
            str_contains($name, 'isp'), str_contains($name, 'hotspot'), str_contains($name, 'telecom') => 'fa-wifi',
            str_contains($name, 'inventory'), str_contains($name, 'stock'), str_contains($name, 'warehouse') => 'fa-boxes-stacked',
            str_contains($name, 'pos'), str_contains($name, 'retail'), str_contains($name, 'sales') => 'fa-cash-register',
            str_contains($name, 'finance'), str_contains($name, 'billing'), str_contains($name, 'payroll'), str_contains($name, 'account') => 'fa-money-bill-wave',
            str_contains($name, 'school'), str_contains($name, 'education'), str_contains($name, 'learning') => 'fa-graduation-cap',
            str_contains($name, 'property'), str_contains($name, 'estate'), str_contains($name, 'housing') => 'fa-building',
            str_contains($name, 'logistics'), str_contains($name, 'transport'), str_contains($name, 'fleet') => 'fa-truck-fast',
            str_contains($name, 'health'), str_contains($name, 'clinic'), str_contains($name, 'medical') => 'fa-heart-pulse',
            str_contains($name, 'marketplace'), str_contains($name, 'commerce'), str_contains($name, 'shop') => 'fa-cart-shopping',
            str_contains($name, 'hotel'), str_contains($name, 'hospitality'), str_contains($name, 'booking') => 'fa-hotel',
            str_contains($name, 'church'), str_contains($name, 'faith') => 'fa-church',
            str_contains($name, 'project'), str_contains($name, 'task') => 'fa-list-check',
            default => 'fa-laptop-code',
        };
    }

    /** Public, product-scoped manifest for an independently deployed product app. */
    public function brandingManifest(): array
    {
        $assetUrl = fn (?string $path): ?string => $path ? Storage::disk('public')->url($path) : null;

        return [
            'product' => ['name' => $this->name, 'slug' => $this->slug],
            'parent' => ['name' => 'MatechGrid Softwares', 'endorsement' => 'By MatechGrid Softwares'],
            'assets' => [
                'logo' => $assetUrl($this->brand_logo_path),
                'icon' => $assetUrl($this->brand_icon_path),
                'favicon' => $assetUrl($this->brand_favicon_path),
                'logo_light' => $assetUrl($this->brand_logo_light_path),
                'logo_dark' => $assetUrl($this->brand_logo_dark_path),
            ],
            'colors' => [
                'primary' => $this->brand_primary_color ?: '#087beb',
                'secondary' => $this->brand_secondary_color ?: '#102b70',
            ],
            'font_family' => $this->brand_font_family ?: 'Open Sans',
        ];
    }
}
