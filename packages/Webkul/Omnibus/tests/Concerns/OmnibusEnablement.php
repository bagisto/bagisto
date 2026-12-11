<?php

namespace Webkul\Omnibus\Tests\Concerns;

use Illuminate\Support\Facades\Cache;
use Webkul\Core\Models\CoreConfig;

trait OmnibusEnablement
{
    /**
     * Toggle the Omnibus is_enabled setting for the current channel.
     *
     * Writes an explicit '1' or '0' to the core_config row for the current
     * channel — the same row the admin settings page creates — so the test's
     * desired state wins over whatever fallback lives in config or env.
     * Saves through the model so the request's system config drops what it
     * has read, and flushes the Prettus repository cache so
     * CoreConfigRepository picks the new value up.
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
