<?php

use Illuminate\Support\Str;
use Webkul\Sales\Generators\InvoiceSequencer;
use Webkul\Sales\Generators\OrderSequencer;
use Webkul\Sales\Models\Invoice;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\SequenceCounter;
use Webkul\Sales\Repositories\SequenceCounterRepository;

/**
 * Read the last number a sequence handed out, or 0 before its first.
 */
function lastSequenceNumber(string $code): int
{
    return (int) SequenceCounter::query()->where('code', $code)->value('last_number');
}

// ============================================================================
// Reserving Numbers
// ============================================================================

it('should start a new sequence at its floor', function (): void {
    $code = 'test-'.Str::lower(Str::random(10));

    expect(app(SequenceCounterRepository::class)->reserve($code, 42))->toBe(42)
        ->and(lastSequenceNumber($code))->toBe(42);
});

it('should hand out the number after the last one while the sequence is ahead of its floor', function (): void {
    $code = 'test-'.Str::lower(Str::random(10));

    app(SequenceCounterRepository::class)->reserve($code, 100);

    expect(app(SequenceCounterRepository::class)->reserve($code, 42))->toBe(101);
});

it('should jump to the floor once the sequence has fallen behind it', function (): void {
    $code = 'test-'.Str::lower(Str::random(10));

    app(SequenceCounterRepository::class)->reserve($code, 10);

    expect(app(SequenceCounterRepository::class)->reserve($code, 42))->toBe(42);
});

// ============================================================================
// Order And Invoice Numbers
// ============================================================================

it('should give each number reserved before anything is saved a number of its own', function (string $sequencer, string $configKey, string $model): void {
    $this->setConfig([
        "{$configKey}_prefix" => 'NO-',
        "{$configKey}_length" => '6',
        "{$configKey}_suffix" => '-X',
    ]);

    $next = max((int) $model::query()->max('id'), lastSequenceNumber($sequencer::COUNTER_CODE)) + 1;

    expect(app($sequencer)->generate())->toBe(sprintf('NO-%06d-X', $next))
        ->and(app($sequencer)->generate())->toBe(sprintf('NO-%06d-X', $next + 1));
})->with([
    'orders' => [OrderSequencer::class, 'sales.order_settings.order_number.order_number', Order::class],
    'invoices' => [InvoiceSequencer::class, 'sales.invoice_settings.invoice_number.invoice_number', Invoice::class],
]);

it('should never hand out an order number below the one after the newest order', function (): void {
    $this->createOrder();

    SequenceCounter::query()->updateOrCreate(['code' => OrderSequencer::COUNTER_CODE], ['last_number' => 0]);

    $this->setConfig([
        'sales.order_settings.order_number.order_number_prefix' => '',
        'sales.order_settings.order_number.order_number_length' => '1',
        'sales.order_settings.order_number.order_number_suffix' => '',
    ]);

    expect(app(OrderSequencer::class)->generate())->toBe((string) ((int) Order::query()->max('id') + 1));
});
