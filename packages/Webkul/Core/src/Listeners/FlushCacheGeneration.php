<?php

namespace Webkul\Core\Listeners;

use Webkul\Core\Helpers\CacheGeneration;

class FlushCacheGeneration
{
    /**
     * Forget the repository cache generations this process remembers when a queue job or an Octane
     * request starts, so it reads what other processes have written since, as a new request does.
     */
    public function handle(): void
    {
        CacheGeneration::flush();
    }
}
