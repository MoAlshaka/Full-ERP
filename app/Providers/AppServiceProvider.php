<?php

namespace App\Providers;

use App\Services\CrmService;
use App\Services\DashboardService;
use App\Services\DocumentNumberService;
use App\Services\ExpenseService;
use App\Services\HrService;
use App\Services\MoneyTransferService;
use App\Services\QuotationService;
use App\Services\ReportService;
use App\Services\StockTransferService;
use App\View\Composers\NavbarComposer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(DocumentNumberService::class);
        $this->app->singleton(ReportService::class);
        $this->app->singleton(DashboardService::class);
        $this->app->singleton(CrmService::class);
        $this->app->singleton(HrService::class);
        $this->app->singleton(QuotationService::class);
        $this->app->singleton(ExpenseService::class);
        $this->app->singleton(MoneyTransferService::class);
        $this->app->singleton(StockTransferService::class);
        $this->app->singleton(\App\Services\AccountResolver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(function ($user, $ability) {
            return $user->is_owner ? true : null;
        });

        View::composer('tenant.layouts.navbar', NavbarComposer::class);
    }
}
