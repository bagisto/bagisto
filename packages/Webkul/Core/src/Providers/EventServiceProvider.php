<?php

namespace Webkul\Core\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Queue\Events\JobProcessing;
use Laravel\Octane\Events\RequestReceived;
use Laravel\Octane\Events\TaskReceived;
use Laravel\Octane\Events\TickReceived;
use Webkul\Core\Listeners\CleanCacheRepository;
use Webkul\Core\Listeners\FlushCacheGeneration;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event handler mappings for the application.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        'Prettus\Repository\Events\RepositoryEntityCreated' => [
            CleanCacheRepository::class,
        ],

        'Prettus\Repository\Events\RepositoryEntityUpdated' => [
            CleanCacheRepository::class,
        ],

        'Prettus\Repository\Events\RepositoryEntityDeleted' => [
            CleanCacheRepository::class,
        ],

        JobProcessing::class => [
            FlushCacheGeneration::class,
        ],

        RequestReceived::class => [
            FlushCacheGeneration::class,
        ],

        TaskReceived::class => [
            FlushCacheGeneration::class,
        ],

        TickReceived::class => [
            FlushCacheGeneration::class,
        ],
    ];
}
