<?php

namespace Readymate\BuildSync;

use Illuminate\Support\ServiceProvider;

class BuildSyncServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/build-sync.php', 'build-sync');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'build-sync');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/build-sync.php' => config_path('build-sync.php'),
            ], 'build-sync-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/build-sync'),
            ], 'build-sync-views');
        }

        if (config('build-sync.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }
    }
}
