<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Implicitly grant "System Owner" all permissions
        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            return $user->is_owner ? true : null;
        });

        // View Composer for Navbar
        \Illuminate\Support\Facades\View::composer('tenant.layouts.navbar', function ($view) {
            if (\Illuminate\Support\Facades\Auth::check()) {
                $user = \Illuminate\Support\Facades\Auth::user();
                
                // 1. Low Stock Alerts (Dynamic)
                if (\Illuminate\Support\Facades\Schema::hasTable('products')) {
                    $productService = app(\App\Services\ProductService::class);
                    $lowStockCount = $productService->getLowStockProducts()->count();
                    $view->with('navLowStockCount', $lowStockCount);
                }

                // 2. Real Database Notifications
                $unreadNotificationsCount = $user->unreadNotifications()->count();
                $recentNotifications = $user->notifications()->take(10)->get(); // Get last 10 (read & unread)
                $view->with('unreadNotificationsCount', $unreadNotificationsCount);
                $view->with('recentNotifications', $recentNotifications);
            }
        });
    }
}
