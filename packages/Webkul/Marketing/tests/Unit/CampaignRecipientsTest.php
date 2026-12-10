<?php

use Webkul\Core\Models\SubscribersList;
use Webkul\Customer\Models\CustomerGroup;
use Webkul\Marketing\Helpers\Campaign as CampaignHelper;
use Webkul\Marketing\Models\Campaign;

// ============================================================================
// Guest Campaigns
// ============================================================================

it('should send a guest campaign only to the guests still subscribed', function () {
    $campaign = Campaign::factory()->create([
        'customer_group_id' => CustomerGroup::query()->where('code', 'guest')->value('id'),
    ]);

    $subscribed = SubscribersList::factory()->create();

    $unsubscribed = SubscribersList::factory()->create(['is_subscribed' => false]);

    expect(app(CampaignHelper::class)->getEmailAddresses($campaign))
        ->toContain($subscribed->email)
        ->not->toContain($unsubscribed->email);
});
