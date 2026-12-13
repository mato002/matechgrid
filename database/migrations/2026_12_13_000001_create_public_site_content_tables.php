<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('slug')->unique(); $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id(); $table->foreignId('product_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name'); $table->string('slug')->unique(); $table->string('short_description', 500);
            $table->longText('description')->nullable(); $table->string('availability')->default('Customizable');
            $table->string('image')->nullable(); $table->json('features')->nullable(); $table->boolean('featured')->default(false);
            $table->boolean('published')->default(false); $table->string('seo_title')->nullable(); $table->string('seo_description', 320)->nullable(); $table->timestamps();
            $table->index(['published', 'featured']);
        });
        Schema::create('services', function (Blueprint $table) {
            $table->id(); $table->string('title'); $table->string('slug')->unique(); $table->string('description', 500);
            $table->longText('details')->nullable(); $table->string('image')->nullable(); $table->string('seo_title')->nullable(); $table->string('seo_description', 320)->nullable(); $table->boolean('published')->default(true); $table->timestamps();
        });
        Schema::create('projects', function (Blueprint $table) {
            $table->id(); $table->string('title'); $table->string('slug')->unique(); $table->string('category')->nullable();
            $table->string('client_name')->nullable(); $table->longText('description'); $table->string('image')->nullable();
            $table->json('technologies')->nullable(); $table->string('url')->nullable(); $table->boolean('featured')->default(false);
            $table->boolean('published')->default(false); $table->timestamps();
        });
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id(); $table->string('type')->default('general')->index(); $table->string('name'); $table->string('email')->index();
            $table->string('phone')->nullable(); $table->string('company')->nullable(); $table->string('category')->nullable();
            $table->string('subject')->nullable(); $table->string('product_or_service')->nullable(); $table->text('message');
            $table->string('budget')->nullable(); $table->string('timeline')->nullable(); $table->date('preferred_date')->nullable();
            $table->string('contact_method')->nullable(); $table->string('status')->default('New')->index(); $table->text('internal_notes')->nullable();
            $table->date('follow_up_at')->nullable(); $table->timestamps();
        });
        Schema::create('faqs', function (Blueprint $table) {
            $table->id(); $table->string('question'); $table->text('answer'); $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('published')->default(true); $table->timestamps();
        });
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('role')->nullable(); $table->text('quote');
            $table->boolean('approved')->default(false); $table->boolean('published')->default(false); $table->timestamps();
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->id(); $table->string('key')->unique(); $table->text('value')->nullable(); $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings'); Schema::dropIfExists('testimonials'); Schema::dropIfExists('faqs');
        Schema::dropIfExists('inquiries'); Schema::dropIfExists('projects'); Schema::dropIfExists('services');
        Schema::dropIfExists('products'); Schema::dropIfExists('product_categories');
    }
};
