<?php

namespace App\Providers;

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
        $this->ensurePublicStorageLink();
    }

    /**
     * Uploaded media lives in storage/app/public and must be reachable at /storage.
     */
    private function ensurePublicStorageLink(): void
    {
        $link = public_path('storage');
        $target = storage_path('app/public');

        if (file_exists($link) || ! is_dir($target)) {
            return;
        }

        try {
            $this->app->make('files')->link($target, $link);
        } catch (\Throwable) {
            // Symlink creation can fail without elevated permissions; run `php artisan storage:link`.
        }
    }
}
