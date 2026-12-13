<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('brand_logo_path')->nullable();
            $table->string('brand_icon_path')->nullable();
            $table->string('brand_favicon_path')->nullable();
            $table->string('brand_logo_light_path')->nullable();
            $table->string('brand_logo_dark_path')->nullable();
            $table->char('brand_primary_color', 7)->nullable();
            $table->char('brand_secondary_color', 7)->nullable();
            $table->string('brand_font_family', 80)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn([
                'brand_logo_path',
                'brand_icon_path',
                'brand_favicon_path',
                'brand_logo_light_path',
                'brand_logo_dark_path',
                'brand_primary_color',
                'brand_secondary_color',
                'brand_font_family',
            ]);
        });
    }
};
