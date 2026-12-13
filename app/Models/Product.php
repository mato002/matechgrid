<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    protected $fillable = [
        'product_category_id', 'name', 'slug', 'short_description', 'description', 'availability', 'image',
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
