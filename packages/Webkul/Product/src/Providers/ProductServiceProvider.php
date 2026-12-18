<?php

namespace Webkul\Product\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Webkul\Product\Console\Commands\Indexer;
use Webkul\Product\Console\Commands\PruneSearchImages;
use Webkul\Product\Models\ProductProxy;
use Webkul\Product\Observers\ProductObserver;

class ProductServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        include __DIR__.'/../Http/helpers.php';

        $this->registerConfig();

        $this->registerCommands();

        $this->registerSearchBindings();
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'product');

        ProductProxy::observe(ProductObserver::class);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('indexer:index --type=price')->dailyAt('00:01');

            $schedule->command('search-images:prune')->dailyAt('00:05');
        });

        $this->app->register(EventServiceProvider::class);
    }

    /**
     * Register configuration.
     */
    protected function registerConfig(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/product_types.php', 'product_types');
    }

    /**
     * Register the console commands of this package.
     */
    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([Indexer::class, PruneSearchImages::class]);
        }
    }

    /**
     * Register search engine bindings through their own provider, while registering rather than
     * booting, so an extension registered later can still replace them.
     */
    protected function registerSearchBindings(): void
    {
        $this->app->register(SearchEngineServiceProvider::class);
    }
}
