<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Services\SidebarBadgeService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        /*
         * Notifikasi pada header aplikasi.
         */
        View::composer('layouts.app', function ($view) {
            $unreadCount = ActivityLog::where(
                'is_read',
                false
            )->count();

            $recentLogs = ActivityLog::with('user')
                ->latest()
                ->take(8)
                ->get();

            $view->with([
                'unreadNotificationCount' => $unreadCount,
                'recentActivityLogs' => $recentLogs,
            ]);
        });

        /*
         * Badge angka pada seluruh menu sidebar.
         */
        View::composer('layouts.sidebar', function ($view) {
            $badges = app(SidebarBadgeService::class)->counts();

            $view->with(
                'sidebarBadges',
                $badges
            );
        });
    }
}