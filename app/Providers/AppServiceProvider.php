<?php

namespace App\Providers;

use Fruitcake\LaravelDebugbar\Facades\Debugbar;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services. Debugbar is a development dependency, so the debug IP
     * allowlist only applies where it is installed.
     */
    public function register(): void
    {
        $allowedIPs = array_map(trim(...), explode(',', config('app.debug_allowed_ips', '')));

        $allowedIPs = array_filter($allowedIPs);

        if (
            $allowedIPs === []
            || ! class_exists(Debugbar::class)
        ) {
            return;
        }

        if (in_array(Request::ip(), $allowedIPs)) {
            Debugbar::enable();
        } else {
            Debugbar::disable();
        }
    }

    /**
     * Bootstrap any application services. Each parallel test database is seeded on a temporary
     * disk, so the seeders' theme images never land among the store's own files.
     */
    public function boot(): void
    {
        ParallelTesting::setUpTestDatabase(function (string $database, int $token): void {
            $disk = Storage::getDefaultDriver();

            Storage::fake($disk, config("filesystems.disks.{$disk}", []));

            Artisan::call('db:seed');
        });
    }
}
