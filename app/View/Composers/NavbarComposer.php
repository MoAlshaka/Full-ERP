<?php

namespace App\View\Composers;

use App\Services\ProductService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class NavbarComposer
{
    public function __construct(
        protected ProductService $productService
    ) {}

    public function compose(View $view): void
    {
        if (!Auth::check()) {
            return;
        }

        $user = Auth::user();
        $tenantId = TenantContext::optional();

        if ($tenantId && Schema::hasTable('products')) {
            $lowStockCount = Cache::remember(
                "tenant.{$tenantId}.low_stock_count",
                now()->addMinutes(10),
                fn () => $this->productService->getLowStockProducts()->count()
            );
            $view->with('navLowStockCount', $lowStockCount);
        }

        $view->with('unreadNotificationsCount', $user->unreadNotifications()->count());
        $view->with('recentNotifications', $user->notifications()->latest()->take(10)->get());
    }
}
