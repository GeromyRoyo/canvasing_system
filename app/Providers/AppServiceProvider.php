<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Canvass;
use App\Models\CanvassRequest;
use App\Models\Notification;
use App\Observers\AuditLogObserver;
use Illuminate\Pagination\Paginator;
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
        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('partials.pagination');

        AuditLog::observe(AuditLogObserver::class);

        View::composer('layouts.app', function ($view) {
            $user = auth()->user();

            $view->with(
                'pendingApprovalsCount',
                $user?->isHead() ? Canvass::query()->pending()->count() : 0,
            );

            $view->with(
                'openRequestsCount',
                $user ? CanvassRequest::query()->open()->count() : 0,
            );

            $view->with(
                'unreadNotificationsCount',
                $user ? Notification::query()->where('user_id', $user->id)->whereNull('read_at')->count() : 0,
            );
        });
    }
}
