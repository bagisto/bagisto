<?php

use Webkul\Core\Models\Channel;

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

// ============================================================================
// Configuration Page
// ============================================================================

it('should display the order note field on the checkout configuration page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.configuration.index', ['sales', 'checkout']))
        ->assertOk()
        ->assertSee('label="'.trans('admin::app.configuration.index.sales.checkout.shopping-cart.order-note').'"', false)
        ->assertSee('name="sales[checkout][shopping_cart][order_note]"', false);
});

// ============================================================================
// Saving
// ============================================================================

it('should save the order note setting per channel and keep it off elsewhere', function (): void {
    $this->loginAsAdmin();

    $channel = Channel::factory()->create();

    postJson(route('admin.configuration.store', ['sales', 'checkout']), [
        'locale' => app()->getLocale(),
        'channel' => $channel->code,
        'sales' => [
            'checkout' => [
                'shopping_cart' => [
                    'order_note' => '1',
                ],
            ],
        ],
    ])
        ->assertRedirect()
        ->assertSessionHas('success', trans('admin::app.configuration.index.save-message'));

    $this->assertDatabaseHas('core_config', [
        'code' => 'sales.checkout.shopping_cart.order_note',
        'channel_code' => $channel->code,
        'value' => '1',
    ]);

    expect(core()->getConfigData('sales.checkout.shopping_cart.order_note', $channel->code))->toBe('1')
        ->and(core()->getConfigData('sales.checkout.shopping_cart.order_note', Channel::factory()->create()->code))->toBeFalsy();
});
