<?php

namespace Webkul\Core\Providers;

use Elastic\Elasticsearch\Client;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Console\DownCommand;
use Illuminate\Foundation\Console\UpCommand;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\Core\Console\Commands\BagistoVersion;
use Webkul\Core\Console\Commands\ExchangeRateUpdate;
use Webkul\Core\Console\Commands\InvoiceOverdueCron;
use Webkul\Core\Console\Commands\StorageSync;
use Webkul\Core\Console\Commands\TranslationsChecker;
use Webkul\Core\Contracts\DatabaseGrammar;
use Webkul\Core\Enums\SupportedDatabaseEnum;
use Webkul\Core\Exceptions\Handler;
use Webkul\Core\Facades\ElasticSearch;
use Webkul\Core\Filesystem\StorageConfigurator;
use Webkul\Core\Helpers\Database\Grammar\MySqlGrammar;
use Webkul\Core\Helpers\Database\Grammar\PgSqlGrammar;
use Webkul\Core\Helpers\Locales;
use Webkul\Core\Models\CoreConfigProxy;
use Webkul\Core\Models\LocaleProxy;
use Webkul\Core\SystemConfig;
use Webkul\Core\View\Compilers\BladeCompiler;
use Webkul\Theme\ViewRenderEventManager;

class CoreServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        include __DIR__.'/../Http/helpers.php';

        $this->registerCommands();

        $this->registerOverrides();

        $this->registerLocalesHelper();

        $this->registerSystemConfig();

        $this->registerDatabaseGrammar();
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->configureStorage();

        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'core');

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'core');

        $this->refreshLocalesHelperOnLocaleChange();

        $this->refreshSystemConfigOnConfigChange();

        Event::listen('bagisto.shop.layout.body.after', static function (ViewRenderEventManager $viewRenderEventManager): void {
            $viewRenderEventManager->addTemplate('core::blade.tracer.style');
        });

        Event::listen('bagisto.admin.layout.head', static function (ViewRenderEventManager $viewRenderEventManager): void {
            $viewRenderEventManager->addTemplate('core::blade.tracer.style');
        });

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('invoice:cron')->dailyAt('3:00');

            $this->registerExchangeRateSchedule($schedule);
        });

        $this->app->register(EventServiceProvider::class);
        $this->app->register(DynamicMailServiceProvider::class);
    }

    /**
     * Point the application at the disk chosen in Configure -> File Management before storage is used.
     * A console command waits until it resolves storage, so one that never does reads no settings.
     */
    protected function configureStorage(): void
    {
        if ($this->app->runningInConsole()) {
            $this->callAfterResolving('filesystem', fn () => app(StorageConfigurator::class)->configure());

            return;
        }

        app(StorageConfigurator::class)->configure();
    }

    /**
     * Register the exchange rate update schedule from core configuration, skipped while the database is
     * not yet available, as during installation.
     */
    protected function registerExchangeRateSchedule(Schedule $schedule): void
    {
        try {
            if (! core()->getConfigData('general.exchange_rates.schedule.enabled')) {
                return;
            }

            $frequency = core()->getConfigData('general.exchange_rates.schedule.frequency') ?: 'daily';

            $time = core()->getConfigData('general.exchange_rates.schedule.time') ?: '00:00';

            $command = $schedule->command('exchange-rate:update');

            match ($frequency) {
                'weekly' => $command->weeklyOn(1, $time),
                'monthly' => $command->monthlyOn(1, $time),
                default => $command->dailyAt($time),
            };
        } catch (\Exception) {
        }
    }

    /**
     * Register the console commands of this package.
     */
    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                BagistoVersion::class,
                ExchangeRateUpdate::class,
                InvoiceOverdueCron::class,
                StorageSync::class,
                TranslationsChecker::class,
            ]);
        }
    }

    /**
     * Keep one translation locales helper per request. TranslatableModel resolves it on every translated
     * read, and each new instance reloads every locale from the database in its constructor.
     */
    protected function registerLocalesHelper(): void
    {
        $this->app->scopedIf(Locales::class);
    }

    /**
     * Drop the request's locales helper when a locale is saved or deleted, so a translation written later
     * in the same request sees the change. app() is the copy of the application an Octane request runs in.
     */
    protected function refreshLocalesHelperOnLocaleChange(): void
    {
        $model = LocaleProxy::modelClass();

        $forget = fn () => app()->forgetInstance(Locales::class);

        $model::saved($forget);

        $model::deleted($forget);
    }

    /**
     * Keep one system config per request, so a setting read many times in a request (every product,
     * every view) is read from the database once.
     */
    protected function registerSystemConfig(): void
    {
        $this->app->scopedIf(SystemConfig::class);
    }

    /**
     * Drop the request's system config when a setting is saved or deleted, so a read later in the same
     * request sees the change. app() is the copy of the application an Octane request runs in.
     */
    protected function refreshSystemConfigOnConfigChange(): void
    {
        $model = CoreConfigProxy::modelClass();

        $forget = fn () => app()->forgetInstance(SystemConfig::class);

        $model::saved($forget);

        $model::deleted($forget);
    }

    /**
     * Register the overrides.
     */
    protected function registerOverrides(): void
    {
        $this->app->extend(
            UpCommand::class,
            fn (): \Webkul\Core\Console\Commands\UpCommand => new \Webkul\Core\Console\Commands\UpCommand
        );

        $this->app->extend(
            DownCommand::class,
            fn (): \Webkul\Core\Console\Commands\DownCommand => new \Webkul\Core\Console\Commands\DownCommand
        );

        $this->app->bind(
            ExceptionHandler::class,
            Handler::class
        );

        $this->app->bind(
            PreventRequestsDuringMaintenance::class,
            fn ($app): \Webkul\Core\Http\Middleware\PreventRequestsDuringMaintenance => new \Webkul\Core\Http\Middleware\PreventRequestsDuringMaintenance($app)
        );

        $this->app->singleton(
            Client::class,
            fn () => ElasticSearch::getFacadeApplication()->connection()
        );

        $this->app->singleton(
            'blade.compiler',
            fn ($app): BladeCompiler => new BladeCompiler($app['files'], $app['config']['view.compiled'])
        );
    }

    /**
     * Register the database grammar abstraction based on the active driver.
     */
    protected function registerDatabaseGrammar(): void
    {
        $this->app->singleton(
            DatabaseGrammar::class,
            fn ($app): PgSqlGrammar|MySqlGrammar => match ($app['db']->getDriverName()) {
                SupportedDatabaseEnum::PGSQL->value => new PgSqlGrammar,
                SupportedDatabaseEnum::MYSQL->value,
                SupportedDatabaseEnum::MARIADB->value => new MySqlGrammar,
                default => new MySqlGrammar,
            }
        );
    }
}
