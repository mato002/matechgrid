<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminProductBrandingController extends Controller
{
    private const FONTS = ['Open Sans', 'Inter', 'Manrope', 'Lato', 'Nunito Sans'];

    public function index(Request $request): View
    {
        $products = Product::query()
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%'.$request->string('q')->toString().'%'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.product-branding-index', compact('products'));
    }

    public function edit(Product $product): View
    {
        return view('admin.product-branding', [
            'product' => $product,
            'fonts' => self::FONTS,
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'brand_primary_color' => ['nullable', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'brand_secondary_color' => ['nullable', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'brand_font_family' => ['nullable', Rule::in(self::FONTS)],
            'brand_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1048576'],
            'brand_logo_light' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1048576'],
            'brand_logo_dark' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1048576'],
            'brand_icon' => ['nullable', 'image', 'mimes:png,webp', 'dimensions:ratio=1', 'max:1048576'],
            'brand_favicon' => ['nullable', 'image', 'mimes:png,webp', 'dimensions:ratio=1', 'max:1048576'],
            'remove_brand_logo' => ['nullable', 'boolean'],
            'remove_brand_logo_light' => ['nullable', 'boolean'],
            'remove_brand_logo_dark' => ['nullable', 'boolean'],
            'remove_brand_icon' => ['nullable', 'boolean'],
            'remove_brand_favicon' => ['nullable', 'boolean'],
        ]);

        $product->brand_primary_color = $data['brand_primary_color'] ?? null;
        $product->brand_secondary_color = $data['brand_secondary_color'] ?? null;
        $product->brand_font_family = $data['brand_font_family'] ?? null;

        $assets = [
            'brand_logo' => 'brand_logo_path',
            'brand_logo_light' => 'brand_logo_light_path',
            'brand_logo_dark' => 'brand_logo_dark_path',
            'brand_icon' => 'brand_icon_path',
            'brand_favicon' => 'brand_favicon_path',
        ];
        $oldFiles = [];

        foreach ($assets as $input => $column) {
            if ($request->hasFile($input)) {
                if ($product->{$column}) {
                    $oldFiles[] = $product->{$column};
                }
                $product->{$column} = $request->file($input)->store('products/'.$product->id.'/branding', 'public');
            } elseif ($request->boolean('remove_'.$input) && $product->{$column}) {
                $oldFiles[] = $product->{$column};
                $product->{$column} = null;
            }
        }

        $product->save();

        if ($oldFiles !== []) {
            Storage::disk('public')->delete($oldFiles);
        }

        ActivityLog::record('product.branding_updated', $product);

        return redirect()->route('admin.product-branding.edit', $product)->with('success', 'Product branding saved.');
    }
}
