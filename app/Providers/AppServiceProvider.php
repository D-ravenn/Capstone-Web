<?php

namespace App\Providers;

use App\Models\AppNotification;
use App\Models\InventoryItem;
use App\Models\MortalityRecord;
use App\Services\SidebarBadgeService;
use App\Support\BreadcrumbTrail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        RateLimiter::for('login', function (Request $request) {
            // Route-level throttle complements per-email/IP lockouts in LoginSecurityService.
            return Limit::perMinute(20)->by((string) $request->ip());
        });

        Password::defaults(fn () => Password::min(8)
            ->mixedCase()
            ->numbers()
            ->symbols());

        Paginator::defaultView('vendor.pagination.riamel');
        Paginator::defaultSimpleView('vendor.pagination.riamel');

        Route::bind('notification', fn (string $value) => AppNotification::findOrFail($value));
        Route::bind('inventory', fn (string $value) => InventoryItem::findOrFail($value));
        Route::bind('mortality', fn (string $value) => MortalityRecord::findOrFail($value));

        View::composer(['layouts.admin', 'layouts.landing', 'layouts.app'], function ($view) {
            try {
                $view->with('farmLogoUrl', \App\Models\FarmSetting::logoUrl());
                $view->with('farmDisplayName', \App\Models\FarmSetting::getValue('farm_name', 'Riamel Poultry Farm'));
            } catch (\Throwable) {
                $view->with('farmLogoUrl', asset(\App\Models\FarmSetting::defaultLogoAsset()));
                $view->with('farmDisplayName', 'Riamel Poultry Farm');
            }
        });

        View::composer('layouts.admin', function ($view) {
            $view->with('breadcrumbs', BreadcrumbTrail::build());

            $user = Auth::user();
            $view->with(
                'navBadges',
                $user ? app(SidebarBadgeService::class)->unreadCountsFor($user) : []
            );
        });
    }
}
