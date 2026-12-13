<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('blog_categories', function (Blueprint $table) { $table->id(); $table->string('name'); $table->string('slug')->unique(); $table->timestamps(); });
        Schema::create('posts', function (Blueprint $table) {
            $table->id(); $table->foreignId('blog_category_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title'); $table->string('slug')->unique(); $table->string('excerpt',500)->nullable(); $table->longText('body'); $table->string('image')->nullable();
            $table->boolean('featured')->default(false); $table->string('status')->default('draft')->index(); $table->timestamp('published_at')->nullable();
            $table->string('seo_title')->nullable(); $table->string('seo_description',320)->nullable(); $table->timestamps(); $table->index(['status','published_at']);
        });
        Schema::table('projects', function (Blueprint $table) { $table->longText('problem')->nullable(); $table->longText('solution')->nullable(); $table->string('seo_title')->nullable(); $table->string('seo_description',320)->nullable(); });
        Schema::create('project_images', function (Blueprint $table) { $table->id(); $table->foreignId('project_id')->constrained()->cascadeOnDelete(); $table->string('path'); $table->unsignedInteger('sort_order')->default(0); $table->timestamps(); });
        Schema::table('testimonials', function (Blueprint $table) { $table->string('company')->nullable(); $table->string('image')->nullable(); });
        Schema::table('inquiries', function (Blueprint $table) { $table->string('demo_status')->nullable()->index(); $table->dateTime('rescheduled_at')->nullable(); });
        Schema::create('page_seo', function (Blueprint $table) { $table->id(); $table->string('page_key')->unique(); $table->string('title')->nullable(); $table->string('description',320)->nullable(); $table->string('og_image')->nullable(); $table->string('canonical_url')->nullable(); $table->string('robots')->default('index,follow'); $table->timestamps(); });
        Schema::create('activity_logs', function (Blueprint $table) { $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $table->string('action'); $table->string('subject_type')->nullable(); $table->unsignedBigInteger('subject_id')->nullable(); $table->json('details')->nullable(); $table->string('ip_address',45)->nullable(); $table->timestamps(); $table->index(['subject_type','subject_id']); });
    }
    public function down(): void
    {
        Schema::dropIfExists('activity_logs'); Schema::dropIfExists('page_seo');
        Schema::table('inquiries', function (Blueprint $table) { $table->dropColumn(['demo_status','rescheduled_at']); });
        Schema::table('testimonials', function (Blueprint $table) { $table->dropColumn(['company','image']); });
        Schema::dropIfExists('project_images'); Schema::table('projects', function (Blueprint $table) { $table->dropColumn(['problem','solution','seo_title','seo_description']); });
        Schema::dropIfExists('posts'); Schema::dropIfExists('blog_categories');
    }
};
