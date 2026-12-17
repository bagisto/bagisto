<?php

namespace Webkul\Omnibus\Tests\Concerns;

use Illuminate\Support\Facades\Cache;
use Webkul\Core\Models\CoreConfig;

trait OmnibusEnablement
{
    /**
     * Write the Omnibus is_enabled setting for the current channel through the model, so the request's system
     * config drops what it has read, and flush the repository cache so the new value is picked up.
     */
    protected function setOmnibusEnabled(bool $enabled): void
    {
        $channelCode = core()->getCurrentChannel()->code;

        CoreConfig::query()
            ->where('code', 'catalog.products.omnibus.is_enabled')
            ->where('channel_code', $channelCode)
            ->delete();

        CoreConfig::query()->create([
            'code' => 'catalog.products.omnibus.is_enabled',
            'value' => $enabled ? '1' : '0',
            'channel_code' => $channelCode,
        ]);

        Cache::flush();
    }
}
