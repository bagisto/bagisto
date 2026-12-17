<?php

namespace Webkul\Core\Facades;

use Illuminate\Support\Facades\Facade;
use Webkul\Core\SystemConfig as BaseSystemConfig;

class SystemConfig extends Facade
{
    /**
     * Resolve from the container on every call, so each request and queued job gets its own instance
     * and the values it remembers.
     *
     * @var bool
     */
    protected static $cached = false;

    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return BaseSystemConfig::class;
    }
}
