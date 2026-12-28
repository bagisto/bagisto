<?php

use Webkul\Theme\Themes;

dataset('payment return routes', [
    'stripe' => ['get', 'stripe.payment.cancel'],
    'paypal standard' => ['get', 'paypal.standard.cancel'],
    'razorpay' => ['get', 'razorpay.payment.cancel'],
    'payu' => ['post', 'payu.cancel'],
    'payglocal' => ['get', 'payglocal.success'],
    'phonepe' => ['get', 'phonepe.cancel'],
]);

// ============================================================================
// Storefront Context
// ============================================================================

it('should resolve the storefront theme, locale and currency when a shopper returns from a payment gateway', function (string $method, string $routeName): void {
    $this->app->instance('themes', new Themes);

    $this->{$method}(route($routeName));

    $channel = core()->getCurrentChannel();

    expect(themes()->current()?->code)->toBe($channel->theme)
        ->and(session('locale'))->toBe($channel->default_locale->code)
        ->and(session('currency'))->toBe($channel->base_currency->code);
})->with('payment return routes');
