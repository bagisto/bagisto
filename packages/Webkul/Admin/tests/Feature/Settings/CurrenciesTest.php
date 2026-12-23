<?php

use Illuminate\Support\Facades\Event;
use Webkul\Core\Models\Currency;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\get;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

/**
 * A three letter currency code no currency holds yet.
 */
function uniqueCurrencyCode(): string
{
    do {
        $code = strtoupper(fake()->lexify('???'));
    } while (Currency::query()->where('code', $code)->exists());

    return $code;
}

// ============================================================================
// Index
// ============================================================================

it('should return the currencies index page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.settings.currencies.index'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.settings.currencies.index.title'))
        ->assertSeeText(trans('admin::app.settings.currencies.index.create-btn'));
});

it('should deny guest access to the currencies index page', function (): void {
    get(route('admin.settings.currencies.index'))
        ->assertRedirect(route('admin.session.create'));
});

// ============================================================================
// Store
// ============================================================================

it('should store a newly created currency', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.settings.currencies.store'), $data = [
        'code' => uniqueCurrencyCode(),
        'name' => fake()->name(),
        'symbol' => fake()->randomElement(['€', '£', '¥', 'A$', 'CHF', 'C$', '¥', 'R$']),
        'decimal' => random_int(1, 4),
        'group_separator' => ',',
        'decimal_separator' => '.',
        'currency_position' => fake()->randomElement(['left', 'left_with_space', 'right', 'right_with_space']),
    ])
        ->assertOk()
        ->assertSeeText(trans('admin::app.settings.currencies.index.create-success'));

    $this->assertDatabaseHas('currencies', [
        'code' => $data['code'],
        'name' => $data['name'],
        'symbol' => $data['symbol'],
        'decimal' => $data['decimal'],
        'currency_position' => $data['currency_position'],
    ]);
});

it('should fail validation when the code belongs to another currency on store', function (): void {
    $currency = Currency::factory()->create();

    $this->loginAsAdmin();

    postJson(route('admin.settings.currencies.store'), [
        'code' => $currency->code,
        'name' => fake()->name(),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('code');
});

it('should fail validation when required fields are missing on store', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.settings.currencies.store'))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('code')
        ->assertJsonValidationErrorFor('name');
});

// ============================================================================
// Edit
// ============================================================================

it('should return currency details for edit', function (): void {
    $currency = Currency::factory()->create();

    $this->loginAsAdmin();

    get(route('admin.settings.currencies.edit', $currency->id))
        ->assertOk()
        ->assertJsonFragment($currency->toArray());
});

// ============================================================================
// Update
// ============================================================================

it('should update an existing currency', function (): void {
    $currency = Currency::factory()->create();

    $this->loginAsAdmin();

    putJson(route('admin.settings.currencies.update'), [
        'id' => $currency->id,
        'name' => $name = fake()->name(),
    ])
        ->assertOk()
        ->assertSeeText(trans('admin::app.settings.currencies.index.update-success'));

    $this->assertDatabaseHas('currencies', [
        'id' => $currency->id,
        'name' => $name,
    ]);
});

it('should fail validation when required fields are missing on update', function (): void {
    $currency = Currency::factory()->create();

    $this->loginAsAdmin();

    putJson(route('admin.settings.currencies.update'), [
        'id' => $currency->id,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('name');
});

// ============================================================================
// Delete
// ============================================================================

it('should delete a currency', function (): void {
    $currency = Currency::factory()->create();

    $this->loginAsAdmin();

    deleteJson(route('admin.settings.currencies.delete', $currency->id))
        ->assertOk()
        ->assertSeeText(trans('admin::app.settings.currencies.index.delete-success'));

    $this->assertDatabaseMissing('currencies', ['id' => $currency->id]);
});

// ============================================================================
// Events
// ============================================================================

it('should announce a currency creation exactly once from the controller', function (): void {
    Event::fake();

    $this->loginAsAdmin();

    postJson(route('admin.settings.currencies.store'), $data = [
        'code' => uniqueCurrencyCode(),
        'name' => fake()->name(),
        'symbol' => 'kr',
        'decimal' => 2,
        'group_separator' => ',',
        'decimal_separator' => '.',
        'currency_position' => 'left',
    ])->assertOk();

    Event::assertDispatchedTimes('core.currency.create.before', 1);

    Event::assertDispatchedTimes('core.currency.create.after', 1);

    Event::assertDispatched('core.currency.create.after', fn ($event, $payload): bool => $payload instanceof Currency
        && $payload->code === $data['code']);
});

it('should announce a currency update exactly once, carrying the id then the model', function (): void {
    $currency = Currency::factory()->create();

    Event::fake();

    $this->loginAsAdmin();

    putJson(route('admin.settings.currencies.update'), [
        'id' => $currency->id,
        'name' => $name = fake()->name(),
    ])->assertOk();

    Event::assertDispatchedTimes('core.currency.update.before', 1);

    Event::assertDispatchedTimes('core.currency.update.after', 1);

    Event::assertDispatched('core.currency.update.before', fn ($event, $payload): bool => $payload == $currency->id);

    Event::assertDispatched('core.currency.update.after', fn ($event, $payload): bool => $payload instanceof Currency
        && $payload->name === $name);
});

it('should announce a currency deletion exactly once from the repository', function (): void {
    $currency = Currency::factory()->create();

    Event::fake();

    $this->loginAsAdmin();

    deleteJson(route('admin.settings.currencies.delete', $currency->id))->assertOk();

    Event::assertDispatchedTimes('core.currency.delete.before', 1);

    Event::assertDispatchedTimes('core.currency.delete.after', 1);

    Event::assertDispatched('core.currency.delete.after', fn ($event, $payload): bool => $payload == $currency->id);
});
