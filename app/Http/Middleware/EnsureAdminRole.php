<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        abort_unless($user, 403);

        if (str_starts_with((string) $request->route()?->getName(), 'admin.roles') && $user->role !== 'super_admin') {
            abort(403);
        }

        if (in_array($user->role, $roles, true)) {
            return $next($request);
        }

        $routeName = (string) $request->route()?->getName();
        if ($routeName === 'admin.search') {
            abort_unless($user->hasAdminPermission('dashboard.view') || $user->hasAdminPermission('products.manage') || $user->hasAdminPermission('services.manage') || $user->hasAdminPermission('blog.manage') || $user->hasAdminPermission('portfolio.manage') || $user->hasAdminPermission('sales.manage') || $user->hasAdminPermission('clients.manage'), 403);

            return $next($request);
        }
        if ($routeName === 'admin.dashboard' && ! $user->hasAdminPermission('dashboard.view')) {
            foreach ([
                'products.manage' => ['admin.catalog.index', 'products'],
                'services.manage' => ['admin.catalog.index', 'services'],
                'blog.manage' => ['admin.content.index', 'posts'],
                'portfolio.manage' => ['admin.content.index', 'projects'],
                'content.manage' => ['admin.catalog.index', 'products'],
                'branding.manage' => ['admin.product-branding.index'],
                'sales.manage' => ['admin.inquiries'],
                'clients.manage' => ['admin.clients'],
                'settings.manage' => ['admin.settings'],
                'seo.manage' => ['admin.seo'],
                'users.manage' => ['admin.users'],
                'activity.view' => ['admin.activity'],
            ] as $permission => $destination) {
                if ($user->hasAdminPermission($permission)) {
                    return redirect()->route(...$destination);
                }
            }
        }
        $permission = match (true) {
            str_starts_with($routeName, 'admin.settings') => 'settings.manage',
            str_starts_with($routeName, 'admin.seo') => 'seo.manage',
            str_starts_with($routeName, 'admin.users'), str_starts_with($routeName, 'admin.roles') => 'users.manage',
            str_starts_with($routeName, 'admin.activity') => 'activity.view',
            str_starts_with($routeName, 'admin.product-branding') => 'branding.manage',
            str_starts_with($routeName, 'admin.inquiries'), str_starts_with($routeName, 'admin.demos') => 'sales.manage',
            str_starts_with($routeName, 'admin.clients') => 'clients.manage',
            str_starts_with($routeName, 'admin.catalog') && $request->route('kind') === 'products' => 'products.manage',
            str_starts_with($routeName, 'admin.catalog') && $request->route('kind') === 'services' => 'services.manage',
            str_starts_with($routeName, 'admin.product-categories'), str_starts_with($routeName, 'admin.product-images') => 'products.manage',
            str_starts_with($routeName, 'admin.blog-categories') => 'blog.manage',
            str_starts_with($routeName, 'admin.content') && $request->route('kind') === 'posts' => 'blog.manage',
            str_starts_with($routeName, 'admin.content') => 'portfolio.manage',
            str_starts_with($routeName, 'admin.dashboard'), str_starts_with($routeName, 'admin.search') => 'dashboard.view',
            default => null,
        };

        if (! $permission && in_array('content_manager', $roles, true)) {
            $permission = 'content.manage';
        } elseif (! $permission && in_array('sales_manager', $roles, true)) {
            $permission = 'sales.manage';
        }

        abort_unless($permission && $user->hasAdminPermission($permission), 403);

        return $next($request);
    }
}
