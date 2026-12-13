<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::create('industries',function(Blueprint $table){$table->id();$table->string('name');$table->string('slug')->unique();$table->text('description');$table->text('challenges')->nullable();$table->text('solutions')->nullable();$table->string('seo_title')->nullable();$table->string('seo_description',320)->nullable();$table->boolean('published')->default(true);$table->timestamps();}); } public function down(): void { Schema::dropIfExists('industries'); } };
