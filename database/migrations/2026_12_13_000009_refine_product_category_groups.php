<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $categoryAssignments = [
        'isp-and-hotspot-billing-system' => ['telecommunications', 'Telecommunications'],
        'erp-solutions' => ['business-systems', 'Business Systems'],
        'e-commerce-and-marketplace-solutions' => ['digital-commerce', 'Digital Commerce'],
    ];

    public function up(): void
    {
        $now = now();
        $categoryIds = [];

        foreach ($this->categoryAssignments as [$slug, $name]) {
            $id = DB::table('product_categories')->where('slug', $slug)->value('id');

            if (! $id) {
                $id = DB::table('product_categories')->insertGetId([
                    'name' => $name,
                    'slug' => $slug,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $categoryIds[$slug] = $id;
        }

        foreach ($this->categoryAssignments as $productSlug => [$categorySlug]) {
            DB::table('products')->where('slug', $productSlug)
                ->update(['product_category_id' => $categoryIds[$categorySlug], 'updated_at' => $now]);
        }

        $seededProducts = [
            'property-management-system',
            'utilityflow-water-and-electricity-management',
            'loan-and-microfinance-management-system',
            'isp-and-hotspot-billing-system',
            'inventory-management-system',
            'pos-and-retail-management-system',
            'erp-solutions',
            'e-commerce-and-marketplace-solutions',
            'school-management-system',
            'courier-and-logistics-management-system',
        ];
        $featuredProducts = [
            'property-management-system',
            'utilityflow-water-and-electricity-management',
            'isp-and-hotspot-billing-system',
        ];

        DB::table('products')->whereIn('slug', $seededProducts)->update(['featured' => false, 'updated_at' => $now]);
        DB::table('products')->whereIn('slug', $featuredProducts)->update(['featured' => true, 'updated_at' => $now]);
    }

    public function down(): void
    {
        $now = now();
        $retailCategoryId = DB::table('product_categories')->where('slug', 'retail-and-operations')->value('id');

        if ($retailCategoryId) {
            DB::table('products')->whereIn('slug', array_keys($this->categoryAssignments))
                ->update(['product_category_id' => $retailCategoryId, 'updated_at' => $now]);
        }

        DB::table('products')->whereIn('slug', [
            'property-management-system',
            'utilityflow-water-and-electricity-management',
            'loan-and-microfinance-management-system',
            'isp-and-hotspot-billing-system',
            'inventory-management-system',
            'pos-and-retail-management-system',
            'erp-solutions',
            'e-commerce-and-marketplace-solutions',
            'school-management-system',
            'courier-and-logistics-management-system',
        ])->update(['featured' => true, 'updated_at' => $now]);

        foreach ($this->categoryAssignments as [$slug]) {
            DB::table('product_categories')->where('slug', $slug)
                ->whereNotIn('id', DB::table('products')->select('product_category_id'))
                ->delete();
        }
    }
};
