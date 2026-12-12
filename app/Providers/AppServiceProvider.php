<?php

namespace App\Providers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');

            if (! $this->app->runningInConsole()) {
                $publicTarget = storage_path('app/public');
                $storageLink  = public_path('storage');

                File::ensureDirectoryExists($publicTarget . '/employee-photos');

                if (! file_exists($storageLink) && ! is_link($storageLink)) {
                    @symlink($publicTarget, $storageLink);
                }
            }
        }
    }
}
