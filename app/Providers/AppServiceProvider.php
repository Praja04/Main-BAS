<?php

namespace App\Providers;

use App\Models\IMS\ImsNotification;
use App\Services\IMS\DocumentControlService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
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
        View::composer(['layouts.admin.topbar', 'layouts.topbar'], function ($view) {
            $notifications = collect();
            $unreadCount = 0;

            try {
                $user = Auth::user();

                if ($user && Schema::hasTable('ims_notifications')) {
                    $notifications = ImsNotification::forUser($user)->latest()->take(15)->get();
                    $unreadCount = ImsNotification::forUser($user)->where('is_read', false)->count();
                }
            } catch (\Throwable $e) {
                // Ignore if database/table is not ready during bootstrap
            }

            $view->with([
                'imsNotifications' => $notifications,
                'imsUnreadNotifCount' => $unreadCount,
            ]);
        });
    }
}
