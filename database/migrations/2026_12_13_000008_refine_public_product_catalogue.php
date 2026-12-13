<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $productFeatures = [
        'property-management-system' => ['Tenant and lease records', 'Maintenance request tracking', 'Property portfolio reporting'],
        'utilityflow-water-and-electricity-management' => ['Meter reading workflows', 'Utility billing and payments', 'Service account history'],
        'loan-and-microfinance-management-system' => ['Loan application records', 'Repayment schedule tracking', 'Portfolio reporting'],
        'isp-and-hotspot-billing-system' => ['Subscriber and plan management', 'Usage and billing records', 'Service operations'],
        'inventory-management-system' => ['Stock and supplier records', 'Inventory movement tracking', 'Stock level reporting'],
        'pos-and-retail-management-system' => ['Sales and checkout workflows', 'Product and stock management', 'Daily sales reporting'],
        'erp-solutions' => ['Business operations modules', 'Connected team workflows', 'Management reporting'],
        'e-commerce-and-marketplace-solutions' => ['Product catalogue management', 'Online order workflows', 'Storefront operations'],
        'school-management-system' => ['Student and staff records', 'Attendance and communication', 'School administration'],
        'courier-and-logistics-management-system' => ['Consignment and dispatch records', 'Delivery tracking and status', 'Logistics operations'],
    ];

    private array $featuredProducts = [
        'property-management-system',
        'loan-and-microfinance-management-system',
        'isp-and-hotspot-billing-system',
    ];

    public function up(): void
    {
        $now = now();
        $utilitiesId = DB::table('product_categories')->where('slug', 'utilities')->value('id');

        if (! $utilitiesId) {
            $utilitiesId = DB::table('product_categories')->insertGetId([
                'name' => 'Utilities',
                'slug' => 'utilities',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('products')->where('slug', 'utilityflow-water-and-electricity-management')
            ->update(['product_category_id' => $utilitiesId, 'updated_at' => $now]);

        $slugs = array_keys($this->productFeatures);
        DB::table('products')->whereIn('slug', $slugs)->update(['featured' => false, 'updated_at' => $now]);
        DB::table('products')->whereIn('slug', $this->featuredProducts)->update(['featured' => true, 'updated_at' => $now]);

        $genericFeatures = ['Configurable workflows', 'Role-based access options', 'Reporting suited to your operations'];

        foreach ($this->productFeatures as $slug => $features) {
            $productId = DB::table('products')->where('slug', $slug)->value('id');

            if (! $productId) {
                continue;
            }

            $rows = DB::table('product_features')
                ->where('product_id', $productId)
                ->whereIn('feature', $genericFeatures)
                ->orderBy('sort_order')
                ->get();

            foreach ($rows as $index => $row) {
                if (isset($features[$index])) {
                    DB::table('product_features')->where('id', $row->id)->update([
                        'feature' => $features[$index],
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $now = now();
        $propertyCategoryId = DB::table('product_categories')->where('slug', 'property-management')->value('id');

        if ($propertyCategoryId) {
            DB::table('products')->where('slug', 'utilityflow-water-and-electricity-management')
                ->update(['product_category_id' => $propertyCategoryId, 'updated_at' => $now]);
        }

        DB::table('products')->whereIn('slug', array_keys($this->productFeatures))
            ->update(['featured' => true, 'updated_at' => $now]);

        foreach ($this->productFeatures as $slug => $features) {
            $productId = DB::table('products')->where('slug', $slug)->value('id');

            if (! $productId) {
                continue;
            }

            foreach ($features as $index => $feature) {
                DB::table('product_features')->where('product_id', $productId)->where('feature', $feature)->update([
                    'feature' => ['Configurable workflows', 'Role-based access options', 'Reporting suited to your operations'][$index],
                    'updated_at' => $now,
                ]);
            }
        }

        DB::table('product_categories')->where('slug', 'utilities')
            ->whereNotIn('id', DB::table('products')->select('product_category_id'))
            ->delete();
    }
};
