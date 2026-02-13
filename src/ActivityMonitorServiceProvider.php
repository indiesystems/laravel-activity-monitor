<?php

namespace IndieSystems\ActivityMonitor;

use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\PasswordReset;
use IndieSystems\ActivityMonitor\Listeners\LogAuthenticationEvents;

class ActivityMonitorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/activity-monitor.php', 'activity-monitor');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/activity-monitor.php' => config_path('activity-monitor.php'),
        ], 'activity-monitor-config');

        $this->publishes([
            __DIR__ . '/../database/migrations/' => database_path('migrations'),
        ], 'activity-monitor-migrations');

        $this->publishes([
            __DIR__ . '/../resources/views/' => resource_path('views/vendor/activity-monitor'),
        ], 'activity-monitor-views');

        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'activity-monitor');

        if (config('activity-monitor.routes.enabled', true)) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        }

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        $this->commands([
            Commands\InstallActivityMonitor::class,
        ]);

        $this->registerAuthListeners();
        $this->registerTokenObserver();

        // Override Spatie's activity model if user hasn't set their own
        if (config('activitylog.activity_model') === \Spatie\Activitylog\Models\Activity::class) {
            config(['activitylog.activity_model' => config('activity-monitor.activity_model')]);
        }
    }

    protected function registerAuthListeners(): void
    {
        if (!config('activity-monitor.auth_logging.enabled', true)) {
            return;
        }

        $events = $this->app['events'];
        $listener = $this->app->make(LogAuthenticationEvents::class);

        $mapping = [
            Login::class => 'handleLogin',
            Logout::class => 'handleLogout',
            Failed::class => 'handleFailed',
            PasswordReset::class => 'handlePasswordReset',
        ];

        foreach ($mapping as $event => $method) {
            $events->listen($event, [$listener, $method]);
        }
    }

    protected function registerTokenObserver(): void
    {
        if (!config('activity-monitor.token_logging.enabled', true)) {
            return;
        }

        if (!class_exists(\Laravel\Sanctum\PersonalAccessToken::class)) {
            return;
        }

        \Laravel\Sanctum\PersonalAccessToken::observe(
            Observers\PersonalAccessTokenObserver::class
        );
    }
}
