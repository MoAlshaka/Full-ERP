<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Tenant\DashboardController as TenantDashboard;
use App\Modules\Security\Controllers\UserController as TenantUser;
use App\Modules\Security\Controllers\RoleController as TenantRole;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

Route::group(
    [
        'prefix' => LaravelLocalization::setLocale(),
        'middleware' => [ 'localeSessionRedirect', 'localizationRedirect', 'localeViewPath' ]
    ], function () {
    
    // System Administrator Routes
    Route::group(['prefix' => 'admin', 'as' => 'admin.'], function () {
        Route::get('login', [App\Http\Controllers\Admin\AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
        Route::post('login', [App\Http\Controllers\Admin\AuthController::class, 'login'])->name('login.submit')->middleware('guest');
        
        Route::middleware(['auth:admin'])->group(function() {
            Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');
            Route::post('/logout', [App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('logout');

            // Tenants Management
            Route::resource('tenants', \App\Http\Controllers\Admin\TenantController::class);
            Route::post('tenants/{tenant}/toggle-status', [\App\Http\Controllers\Admin\TenantController::class, 'toggleStatus'])->name('tenants.toggle-status');
        });
    });

    // Tenant Routes
    Route::group(['prefix' => 'tenant', 'as' => 'tenant.'], function () {
        Route::get('login', [App\Http\Controllers\Tenant\AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
        Route::post('login', [App\Http\Controllers\Tenant\AuthController::class, 'login'])->name('login.submit')->middleware('guest');
        
        Route::middleware(['auth', 'tenant'])->group(function() {
            Route::get('/dashboard', [TenantDashboard::class, 'index'])->name('dashboard');
            Route::resource('users', TenantUser::class);
            Route::resource('roles', TenantRole::class);
            Route::post('/logout', [App\Http\Controllers\Tenant\AuthController::class, 'logout'])->name('logout');
        });
    });

    Route::get('/', function () {
        if (auth('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }
        if (auth()->check()) {
            return redirect()->route('tenant.dashboard');
        }
        return redirect()->route('tenant.login');
    });
});
