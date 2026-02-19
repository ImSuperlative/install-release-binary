<?php

namespace ImSuperlative\ReleaseBinary;

use Illuminate\Support\ServiceProvider;

class ReleaseBinaryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/release-binary.php', 'release-binary');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/release-binary.php' => config_path('release-binary.php'),
            ], 'release-binary-config');
        }
    }
}
