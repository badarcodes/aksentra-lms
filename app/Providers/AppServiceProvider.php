<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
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
        Gate::before(function (User $user, string $ability): ?bool {
            if ($user->isSuperAdmin()) {
                return true;
            }

            if ($user->hasPermission($ability)) {
                return true;
            }

            return null;
        });

        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User && Schema::hasTable('activity_logs')) {
                ActivityLog::record(
                    action: 'login',
                    module: 'Auth',
                    description: 'Pengguna masuk ke sistem AKSENTRA ('.$event->user->email.')',
                    userId: $event->user->id,
                );
            }
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->user instanceof User && Schema::hasTable('activity_logs')) {
                ActivityLog::record(
                    action: 'logout',
                    module: 'Auth',
                    description: 'Pengguna keluar dari sistem AKSENTRA ('.$event->user->email.')',
                    userId: $event->user->id,
                );
            }
        });
    }
}
