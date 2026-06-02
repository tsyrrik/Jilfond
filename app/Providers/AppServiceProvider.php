<?php

namespace App\Providers;

use App\Services\Notifications\NotificationChannelManager;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(NotificationChannelManager::class, static function (Application $app): NotificationChannelManager {
            $channels = config('notifications.channels', []);

            if (! is_array($channels)) {
                $channels = [];
            }

            /** @var array<string, class-string> $channels */
            return new NotificationChannelManager($app, $channels);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
