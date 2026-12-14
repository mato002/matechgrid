<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdminRole extends Model
{
    protected $table = 'admin_roles';

    protected $fillable = ['key', 'name', 'permissions', 'is_system'];

    protected function casts(): array
    {
        return ['permissions' => 'array', 'is_system' => 'boolean'];
    }

    public const PERMISSIONS = [
        'dashboard.view' => 'View admin dashboard',
        'content.manage' => 'Manage products, services and website content',
        'products.manage' => 'Manage software products and categories',
        'services.manage' => 'Manage services',
        'blog.manage' => 'Manage insights and blog categories',
        'portfolio.manage' => 'Manage portfolio, FAQs, testimonials and industries',
        'branding.manage' => 'Manage product branding',
        'sales.manage' => 'Manage inquiries and demo requests',
        'clients.manage' => 'Manage clients and system feedback',
        'settings.manage' => 'Manage website settings',
        'seo.manage' => 'Manage SEO settings',
        'users.manage' => 'Manage administrator accounts and roles',
        'activity.view' => 'View activity log',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role', 'key');
    }

    public function allows(string $permission): bool
    {
        $permissions = $this->permissions ?? [];
        $contentPermissions = ['products.manage', 'services.manage', 'blog.manage', 'portfolio.manage'];

        return in_array($permission, $permissions, true)
            || (in_array('content.manage', $permissions, true) && in_array($permission, $contentPermissions, true));
    }
}
