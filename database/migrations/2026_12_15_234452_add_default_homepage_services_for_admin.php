<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::table('services')->exists()) {
            return;
        }

        $timestamp = now();
        $services = [
            ['Custom software development', 'custom-software-development'],
            ['Web and mobile applications', 'web-and-mobile-applications'],
            ['Business automation', 'business-automation'],
            ['API and payment integrations', 'api-and-payment-integrations'],
            ['Database and data solutions', 'database-and-data-solutions'],
            ['Technology consulting', 'technology-consulting'],
        ];

        foreach ($services as $index => [$title, $slug]) {
            DB::table('services')->insert([
                'title' => $title,
                'slug' => $slug,
                'description' => 'Thoughtful technology designed around your goals, people and day-to-day operations.',
                'image' => null,
                'published' => true,
                'homepage_featured' => true,
                'sort_order' => $index + 1,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('services')
            ->whereIn('slug', [
                'custom-software-development',
                'web-and-mobile-applications',
                'business-automation',
                'api-and-payment-integrations',
                'database-and-data-solutions',
                'technology-consulting',
            ])
            ->whereColumn('updated_at', 'created_at')
            ->delete();
    }
};
