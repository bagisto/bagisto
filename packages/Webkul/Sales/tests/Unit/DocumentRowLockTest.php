<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Webkul\Sales\Repositories\RefundRepository;

/**
 * The tables whose rows are read and held while the callback runs.
 */
function tablesHeldDuring(callable $callback): array
{
    $tables = [];

    DB::listen(function ($query) use (&$tables): void {
        if (
            stripos($query->sql, 'for update') !== false
            && preg_match('/from\s+[`"]?'.preg_quote(DB::getTablePrefix(), '/').'(\w+)[`"]?/i', $query->sql, $match)
        ) {
            $tables[] = $match[1];
        }
    });

    $callback();

    return array_values(array_unique($tables));
}

// ============================================================================
// Raising A Document Holds The Order And Its Items
// ============================================================================

it('should hold the order and its items while raising an invoice', function (): void {
    $order = $this->createOrder();

    expect(tablesHeldDuring(fn () => $this->invoiceOrder($order)))->toContain('orders', 'order_items');
});

it('should hold the order and its items while raising a shipment', function (): void {
    $order = $this->createOrder();

    $this->invoiceOrder($order);

    expect(tablesHeldDuring(fn () => $this->shipOrder($order->refresh())))->toContain('orders', 'order_items');
});

it('should hold the order and its items while raising a refund', function (): void {
    Mail::fake();

    $order = $this->createOrder();

    $this->invoiceOrder($order);

    $orderItem = $order->refresh()->items->first();

    $refund = fn () => app(RefundRepository::class)->create([
        'order_id' => $order->id,
        'refund' => [
            'items' => [$orderItem->id => 1],
            'shipping' => 0,
            'adjustment_refund' => 0,
            'adjustment_fee' => 0,
        ],
    ]);

    expect(tablesHeldDuring($refund))->toContain('orders', 'order_items');
});
