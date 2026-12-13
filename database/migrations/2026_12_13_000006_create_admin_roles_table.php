<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_roles', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->json('permissions');
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        $all = ['dashboard.view', 'content.manage', 'branding.manage', 'sales.manage', 'settings.manage', 'seo.manage', 'users.manage', 'activity.view'];
        $roles = [
            ['key' => 'super_admin', 'name' => 'Super Admin', 'permissions' => $all],
            ['key' => 'content_manager', 'name' => 'Content Manager', 'permissions' => ['dashboard.view', 'content.manage', 'branding.manage']],
            ['key' => 'sales_manager', 'name' => 'Sales Manager', 'permissions' => ['dashboard.view', 'sales.manage']],
        ];

        foreach ($roles as $role) {
            DB::table('admin_roles')->insert([
                'key' => $role['key'],
                'name' => $role['name'],
                'permissions' => json_encode($role['permissions']),
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_roles');
    }
};
