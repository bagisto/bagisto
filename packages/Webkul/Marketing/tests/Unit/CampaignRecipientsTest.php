<?php

use Illuminate\Support\Facades\Mail;
use Webkul\Core\Models\SubscribersList;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Models\CustomerGroup;
use Webkul\Marketing\Helpers\Campaign as CampaignHelper;
use Webkul\Marketing\Mail\NewsletterMail;
use Webkul\Marketing\Models\Campaign;
use Webkul\Marketing\Models\Event;
use Webkul\Marketing\Models\Template;

/**
 * An active campaign for the customer group with the given code, due today.
 */
function campaignDueTodayFor(string $groupCode, string $content = '<p>Our spring sale starts today.</p>'): Campaign
{
    return Campaign::factory()->create([
        'customer_group_id' => CustomerGroup::query()->where('code', $groupCode)->value('id'),
        'marketing_template_id' => Template::factory()->create(['status' => 'active', 'content' => $content])->id,
        'marketing_event_id' => Event::factory()->create(['date' => now()->format('Y-m-d')])->id,
    ]);
}

// ============================================================================
// Guest Campaigns
// ============================================================================

it('should send a guest campaign only to the guests still subscribed', function (): void {
    $campaign = campaignDueTodayFor('guest');

    $subscribed = SubscribersList::factory()->create();

    $unsubscribed = SubscribersList::factory()->create(['is_subscribed' => false]);

    expect(app(CampaignHelper::class)->getEmailAddresses($campaign))
        ->toContain($subscribed->email)
        ->not->toContain($unsubscribed->email);
});

// ============================================================================
// Unsubscribe Link
// ============================================================================

it('should give a customer subscribed through their account a link that unsubscribes them', function (): void {
    Mail::fake();

    campaignDueTodayFor('general');

    $customer = Customer::factory()->create([
        'customer_group_id' => CustomerGroup::query()->where('code', 'general')->value('id'),
        'subscribed_to_news_letter' => true,
    ]);

    app(CampaignHelper::class)->process();

    $subscriber = SubscribersList::query()->where('email', $customer->email)->sole();

    expect($subscriber->customer_id)->toBe($customer->id);

    Mail::assertQueued(NewsletterMail::class, fn (NewsletterMail $mail): bool => $mail->email === $customer->email
        && $mail->unsubscribeUrl === route('shop.subscription.destroy', $subscriber->token));
});

it('should put the unsubscribe link inside the body of the campaign email and in its headers', function (): void {
    $mail = new NewsletterMail(
        'reader@example.com',
        campaignDueTodayFor('guest', '<html><body><p>Our spring sale starts today.</p></body></html>'),
        $url = 'https://example.com/subscription/token-of-the-reader',
    );

    expect($mail->render())->toContain('href="'.$url.'"')
        ->and(strpos($mail->render(), $url))->toBeLessThan(strpos($mail->render(), '</body>'))
        ->and($mail->headers()->text['List-Unsubscribe'])->toBe('<'.$url.'>');
});
