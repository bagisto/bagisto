<?php

use Illuminate\Support\Facades\Http;
use Webkul\Core\Models\Currency;
use Webkul\Core\Models\CurrencyExchangeRate;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

// ============================================================================
// Index
// ============================================================================

it('should return the exchange rate index page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.settings.exchange_rates.index'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.settings.exchange-rates.index.title'))
        ->assertSeeText(trans('admin::app.settings.exchange-rates.index.create-btn'))
        ->assertSeeText(trans('admin::app.settings.exchange-rates.index.update-rates'));
});

it('should deny guest access to the exchange rate index page', function (): void {
    get(route('admin.settings.exchange_rates.index'))
        ->assertRedirect(route('admin.session.create'));
});

it('should list a rate against the base currency without the zeros its column pads it with', function (float $rate, string $displayedRate): void {
    $currency = Currency::factory()->create();

    $exchangeRate = CurrencyExchangeRate::factory()->create([
        'target_currency' => $currency->id,
        'rate' => $rate,
    ]);

    $this->loginAsAdmin();

    getJson(route('admin.settings.exchange_rates.index', [
        'filters' => ['currency_exchange_id' => [$exchangeRate->id]],
    ]), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->assertJsonCount(1, 'records')
        ->assertJsonPath('records.0.currency_rate', '1 '.core()->getBaseCurrencyCode().' = '.$displayedRate.' '.$currency->code);
})->with([
    'decimal rate' => [90.56, '90.56'],
    'whole rate' => [100, '100'],
    'small rate' => [0.000125, '0.000125'],
]);

it('should filter the exchange rates by a decimal rate', function (): void {
    $exchangeRate = CurrencyExchangeRate::factory()->create([
        'target_currency' => Currency::factory()->create()->id,
        'rate' => 90.56,
    ]);

    CurrencyExchangeRate::factory()->create([
        'target_currency' => Currency::factory()->create()->id,
        'rate' => 90,
    ]);

    $this->loginAsAdmin();

    getJson(route('admin.settings.exchange_rates.index', [
        'filters' => ['currency_rate' => ['90.56']],
    ]), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->assertJsonCount(1, 'records')
        ->assertJsonPath('records.0.currency_exchange_id', $exchangeRate->id);
});

// ============================================================================
// Store
// ============================================================================

it('should store a newly created exchange rate', function (): void {
    $currency = Currency::factory()->create([
        'code' => 'EUR',
        'name' => 'Euro',
    ]);

    $this->loginAsAdmin();

    postJson(route('admin.settings.exchange_rates.store'), [
        'rate' => $rate = random_int(1, 100),
        'target_currency' => $currency->id,
    ])
        ->assertOk()
        ->assertSeeText(trans('admin::app.settings.exchange-rates.index.create-success'));

    $this->assertDatabaseHas('currency_exchange_rates', [
        'rate' => $rate,
        'target_currency' => $currency->id,
    ]);
});

it('should fail validation when required fields are missing on store', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.settings.exchange_rates.store'))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('target_currency')
        ->assertJsonValidationErrorFor('rate');
});

// ============================================================================
// Edit
// ============================================================================

it('should return exchange rate data for edit', function (): void {
    $exchangeRate = CurrencyExchangeRate::factory()->create([
        'target_currency' => Currency::factory()->create()->id,
    ]);

    $this->loginAsAdmin();

    get(route('admin.settings.exchange_rates.edit', $exchangeRate->id))
        ->assertOk()
        ->assertJsonPath('data.exchangeRate.id', $exchangeRate->id)
        ->assertJsonPath('data.exchangeRate.target_currency', $exchangeRate->target_currency);
});

// ============================================================================
// Update
// ============================================================================

it('should update an existing exchange rate', function (): void {
    $exchangeRate = CurrencyExchangeRate::factory()->create([
        'target_currency' => Currency::factory()->create()->id,
    ]);

    $this->loginAsAdmin();

    putJson(route('admin.settings.exchange_rates.update'), [
        'id' => $exchangeRate->id,
        'rate' => $rate = random_int(1, 100),
        'target_currency' => $exchangeRate->target_currency,
    ])
        ->assertOk()
        ->assertJsonPath('message', trans('admin::app.settings.exchange-rates.index.update-success'));

    $this->assertDatabaseHas('currency_exchange_rates', [
        'id' => $exchangeRate->id,
        'rate' => $rate,
    ]);
});

it('should fail validation when required fields are missing on update', function (): void {
    $exchangeRate = CurrencyExchangeRate::factory()->create([
        'target_currency' => Currency::factory()->create()->id,
    ]);

    $this->loginAsAdmin();

    putJson(route('admin.settings.exchange_rates.update'), [
        'id' => $exchangeRate->id,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('target_currency')
        ->assertJsonValidationErrorFor('rate');
});

// ============================================================================
// Update Rates
// ============================================================================

it('should update rates from the configured exchange rate service', function (): void {
    $currency = Currency::factory()->create([
        'code' => 'EUR',
        'name' => 'Euro',
    ]);

    Http::fake([
        '*' => Http::response([
            'result' => 'success',
            'conversion_rates' => [
                'EUR' => 0.85,
            ],
        ]),
    ]);

    $this->loginAsAdmin();

    get(route('admin.settings.exchange_rates.update_rates'))
        ->assertRedirect(route('admin.settings.exchange_rates.index'))
        ->assertSessionHas('success', trans('admin::app.settings.exchange-rates.index.update-success'));

    $this->assertDatabaseHas('currency_exchange_rates', [
        'target_currency' => $currency->id,
        'rate' => 0.85,
    ]);
});

it('should request the rates from Fixer over HTTPS', function (): void {
    $currency = Currency::factory()->create([
        'code' => 'EUR',
        'name' => 'Euro',
    ]);

    $this->setConfig('general.exchange_rates.settings.default_service', 'fixer');

    config(['services.exchange_api.fixer.key' => 'test-key']);

    Http::fake(fn ($request) => Http::response([
        'success' => true,
        'rates' => [
            $request['symbols'] => 0.85,
        ],
    ]));

    $this->loginAsAdmin();

    get(route('admin.settings.exchange_rates.update_rates'))
        ->assertSessionHas('success', trans('admin::app.settings.exchange-rates.index.update-success'));

    Http::assertSent(fn ($request): bool => str_starts_with($request->url(), 'https://data.fixer.io/api/'));

    Http::assertNotSent(fn ($request): bool => str_starts_with($request->url(), 'http://'));

    $this->assertDatabaseHas('currency_exchange_rates', [
        'target_currency' => $currency->id,
        'rate' => 0.85,
    ]);
});

it('should flash a generic message instead of the raw error when the exchange rate service fails', function (): void {
    Http::fake([
        '*' => Http::response([
            'result' => 'error',
            'error-type' => 'invalid-key',
        ]),
    ]);

    $this->loginAsAdmin();

    get(route('admin.settings.exchange_rates.update_rates'))
        ->assertRedirect(route('admin.settings.exchange_rates.index'))
        ->assertSessionMissing('success')
        ->assertSessionHas('error', trans('admin::app.settings.exchange-rates.index.update-rates-error'));

    expect(session('error'))->not->toContain('invalid-key');
});

// ============================================================================
// Delete
// ============================================================================

it('should delete an exchange rate', function (): void {
    $exchangeRate = CurrencyExchangeRate::factory()->create([
        'target_currency' => Currency::factory()->create()->id,
    ]);

    $this->loginAsAdmin();

    deleteJson(route('admin.settings.exchange_rates.delete', $exchangeRate->id))
        ->assertOk()
        ->assertSeeText(trans('admin::app.settings.exchange-rates.index.delete-success'));

    $this->assertDatabaseMissing('currency_exchange_rates', ['id' => $exchangeRate->id]);
});
