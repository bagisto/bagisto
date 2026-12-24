<?php

namespace Webkul\Sales\Repositories;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Webkul\Core\Eloquent\Repository;
use Webkul\Sales\Contracts\OrderItem;
use Webkul\Sales\Exceptions\InsufficientInventoryException;

class OrderItemRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return OrderItem::class;
    }

    /**
     * Collect totals.
     */
    public function collectTotals(OrderItem $orderItem): OrderItem
    {
        $qtyShipped = 0;
        $qtyInvoiced = 0;
        $qtyRefunded = 0;
        $totalInvoiced = 0;
        $baseTotalInvoiced = 0;
        $taxInvoiced = 0;
        $baseTaxInvoiced = 0;
        $totalRefunded = 0;
        $baseTotalRefunded = 0;
        $taxRefunded = 0;
        $baseTaxRefunded = 0;

        foreach ($orderItem->invoice_items as $invoiceItem) {
            $qtyInvoiced += $invoiceItem->qty;

            $totalInvoiced += $invoiceItem->total;
            $baseTotalInvoiced += $invoiceItem->base_total;

            $taxInvoiced += $invoiceItem->tax_amount;
            $baseTaxInvoiced += $invoiceItem->base_tax_amount;
        }

        foreach ($orderItem->shipment_items as $shipmentItem) {
            $qtyShipped += $shipmentItem->qty;
        }

        foreach ($orderItem->refund_items as $refundItem) {
            $qtyRefunded += $refundItem->qty;

            $totalRefunded += $refundItem->total;
            $baseTotalRefunded += $refundItem->base_total;

            $taxRefunded += $refundItem->tax_amount;
            $baseTaxRefunded += $refundItem->base_tax_amount;
        }

        $orderItem->qty_shipped = $qtyShipped;
        $orderItem->qty_invoiced = $qtyInvoiced;
        $orderItem->qty_refunded = $qtyRefunded;

        $orderItem->total_invoiced = $totalInvoiced;
        $orderItem->base_total_invoiced = $baseTotalInvoiced;

        $orderItem->tax_amount_invoiced = $taxInvoiced;
        $orderItem->base_tax_amount_invoiced = $baseTaxInvoiced;

        $orderItem->amount_refunded = $totalRefunded;
        $orderItem->base_amount_refunded = $baseTotalRefunded;

        $orderItem->tax_amount_refunded = $taxRefunded;
        $orderItem->base_tax_amount_refunded = $baseTaxRefunded;

        $orderItem->save();

        return $orderItem;
    }

    /**
     * Manage inventory.
     */
    public function manageInventory(OrderItem $orderItem): void
    {
        $orderItems = [];

        if ($orderItem->getTypeInstance()->isComposite()) {
            foreach ($orderItem->children as $child) {
                if (! $child->product->manage_stock) {
                    continue;
                }

                $orderItems[] = $child;
            }
        } else {
            if ($orderItem->product->manage_stock) {
                $orderItems[] = $orderItem;
            }
        }

        foreach ($orderItems as $item) {
            if (! $item->product) {
                continue;
            }

            if ($item->product->inventories->count()) {
                $channel = $orderItem->order->channel;

                $available = $item->product->inventories()
                    ->whereIn('inventory_source_id', $channel->inventory_sources->where('status', 1)->pluck('id'))
                    ->lockForUpdate()
                    ->pluck('qty')
                    ->sum();

                $orderedInventory = $item->product->ordered_inventories()
                    ->where('channel_id', $channel->id)
                    ->lockForUpdate()
                    ->first();

                if (! empty($item->qty_ordered)) {
                    $qty = $item->qty_ordered;
                } else {
                    $qty = $item?->parent?->qty_ordered ?? 1;
                }

                if (
                    $available - ($orderedInventory->qty ?? 0) < $qty
                    && ! core()->getConfigData('catalog.inventory.stock_options.back_orders')
                ) {
                    throw new InsufficientInventoryException(
                        trans('shop::app.checkout.cart.inventory-warning')
                    );
                }

                if ($orderedInventory) {
                    $orderedInventory->increment('qty', $qty);
                } else {
                    $item->product->ordered_inventories()->create([
                        'qty' => $qty,
                        'product_id' => $item->product_id,
                        'channel_id' => $orderItem->order->channel->id,
                    ]);
                }
            }
        }
    }

    /**
     * Release what an order item reserved, and return the units shipped without an invoice when the product is
     * stock managed, in one transaction that changes the stock rows before the ordered row, as placing an order does.
     */
    public function returnQtyToProductInventory(OrderItem $orderItem): void
    {
        if (! $orderItem->product) {
            return;
        }

        DB::transaction(function () use ($orderItem): void {
            if (
                $orderItem->product->manage_stock
                && $orderItem->getTypeInstance()->isStockable()
            ) {
                $shipmentItems = $orderItem?->parent->shipment_items ?? $orderItem->shipment_items;

                $invoicedQty = $orderItem->qty_invoiced;

                foreach ($shipmentItems as $shipmentItem) {
                    if ($orderItem->parent) {
                        $shippedQty = $orderItem->qty_ordered
                            ? ($orderItem->qty_ordered / $orderItem->parent->qty_ordered) * $shipmentItem->qty
                            : $shipmentItem->qty;
                    } else {
                        $shippedQty = $shipmentItem->qty;
                    }

                    $qtyToReturn = max(0, $shippedQty - $invoicedQty);

                    $invoicedQty = max(0, $invoicedQty - $shippedQty);

                    if (! $qtyToReturn) {
                        continue;
                    }

                    $orderItem->product->inventories()
                        ->where('inventory_source_id', $shipmentItem->shipment->inventory_source_id)
                        ->first()
                        ->increment('qty', $qtyToReturn);
                }
            }

            $this->updateProductOrderedInventories($orderItem);
        });
    }

    /**
     * Update product ordered quantity, reading the ordered row under a lock so a concurrent change to it is
     * not overwritten.
     */
    public function updateProductOrderedInventories(OrderItem $orderItem): void
    {
        $orderedInventory = $orderItem->product->ordered_inventories()
            ->where('channel_id', $orderItem->order->channel->id)
            ->lockForUpdate()
            ->first();

        if (! $orderedInventory) {
            return;
        }

        $qtyShipped = ! empty($orderItem->qty_shipped)
            ? $orderItem->qty_shipped
            : ($orderItem->parent?->qty_shipped ?? 0);

        $qtyOrdered = ! empty($orderItem->qty_ordered)
            ? $orderItem->qty_ordered
            : ($orderItem->parent?->qty_ordered ?? 0);

        $qty = ($orderedInventory->qty + $qtyShipped) - $qtyOrdered;

        if ($qty < 0) {
            $qty = 0;
        }

        $orderedInventory->update(['qty' => $qty]);
    }

    /**
     * Manage customizable options, moving only files the customer uploaded, as a file option's label comes from
     * the request when the product was added to the cart and cannot be trusted to name one.
     */
    public function manageCustomizableOptions(OrderItem $orderItem): void
    {
        if (
            ! $orderItem->product->getTypeInstance()->isCustomizable()
            || (
                $orderItem->product->getTypeInstance()->isCustomizable()
                && empty($orderItem->additional['formatted_customizable_options'])
            )
        ) {
            return;
        }

        $additional = $orderItem->additional;

        $additional['formatted_customizable_options'] = collect($orderItem->additional['formatted_customizable_options'])
            ->map(function ($option) use ($orderItem) {
                if ($option['type'] === 'file') {
                    $oldPath = $option['prices'][0]['label'] ?? '';

                    if (! $this->isCustomerUploadedFilePath($oldPath)) {
                        return $option;
                    }

                    $newPath = 'orders/'.$orderItem->order_id.'/'.File::basename($oldPath);

                    Storage::move($oldPath, $newPath);

                    $option['prices'][0]['label'] = $newPath;
                }

                return $option;
            })
            ->toArray();

        $orderItem->additional = $orderItem->product->getTypeInstance()->getAdditionalOptions($additional);

        $orderItem->save();
    }

    /**
     * Run a step that depends on what an order item has left, holding the item's row so concurrent steps on it
     * take turns and each reads what the one before it left.
     */
    public function withItemLock(int $orderItemId, Closure $callback): mixed
    {
        return DB::transaction(function () use ($orderItemId, $callback) {
            $this->findForUpdate($orderItemId);

            return $callback();
        });
    }

    /**
     * Read an order item with its row held until the transaction ends, so what it has left to invoice, ship
     * or refund is the latest committed value rather than one read before a concurrent step finished.
     */
    public function findForUpdate(int $orderItemId): ?OrderItem
    {
        return $this->getModel()->newQuery()->whereKey($orderItemId)->lockForUpdate()->first();
    }

    /**
     * Whether a path names a file the customer uploaded for a customizable option, which lives under "carts/"
     * on the default disk; any other path, a traversal included, is refused so it cannot be relocated.
     */
    protected function isCustomerUploadedFilePath(mixed $path): bool
    {
        if (
            ! is_string($path)
            || $path === ''
        ) {
            return false;
        }

        if (preg_match('#(^|/)\.\.(/|$)#', $path)) {
            return false;
        }

        if (! str_starts_with($path, 'carts/')) {
            return false;
        }

        return Storage::exists($path);
    }
}
