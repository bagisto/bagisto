<?php

namespace Webkul\Sales\Repositories;

use Webkul\Core\Eloquent\Repository;
use Webkul\Sales\Contracts\OrderItem;
use Webkul\Sales\Contracts\RefundItem;

class RefundItemRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return RefundItem::class;
    }

    /**
     * Return a refund's shipped units to stock and release the reservation of its unshipped ones, which
     * earlier refunds take first, under a lock on the ordered row so concurrent refunds cannot collide.
     *
     * @param  OrderItem  $orderItem
     * @param  int  $quantity
     * @return void
     */
    public function returnQtyToProductInventory($orderItem, $quantity)
    {
        if (! $product = $orderItem->product) {
            return;
        }

        if (! $product->manage_stock) {
            return;
        }

        $qtyOrdered = $orderItem->qty_ordered ?: ($orderItem->parent?->qty_ordered ?? 0);

        $nonShippedQty = max(0, $qtyOrdered - $orderItem->qty_shipped - $orderItem->qty_refunded);

        if (
            $orderItem->qty_shipped
            && $quantity > $nonShippedQty
        ) {
            if (($totalShippedQtyToRefund = $quantity - $nonShippedQty) > 0) {
                $shipmentItems = $orderItem->parent ? $orderItem->parent->shipment_items : $orderItem->shipment_items;

                foreach ($shipmentItems as $shipmentItem) {
                    if (! $totalShippedQtyToRefund) {
                        break;
                    }

                    if (! $shipmentItem->shipment->inventory_source_id) {
                        continue;
                    }

                    if ($orderItem->parent) {
                        $shippedQty = $orderItem->qty_ordered
                            ? ($orderItem->qty_ordered / $orderItem->parent->qty_ordered) * $shipmentItem->qty
                            : $shipmentItem->qty;
                    } else {
                        $shippedQty = $shipmentItem->qty;
                    }

                    $shippedQtyToRefund = $totalShippedQtyToRefund > $shippedQty ? $shippedQty : $totalShippedQtyToRefund;

                    $totalShippedQtyToRefund = $totalShippedQtyToRefund > $shippedQty ? $totalShippedQtyToRefund - $shippedQty : 0;

                    $product->inventories()
                        ->where('inventory_source_id', $shipmentItem->shipment->inventory_source_id)
                        ->first()
                        ->increment('qty', $shippedQtyToRefund);
                }

                $quantity = $nonShippedQty;
            }
        } elseif (
            ! $orderItem->getTypeInstance()->isStockable()
            && $orderItem->getTypeInstance()->showQuantityBox()
        ) {
            $orderItem->product->inventories()
                ->whereIn('inventory_source_id', $orderItem->order->channel->inventory_sources()->pluck('id'))
                ->orderBy('qty', 'desc')
                ->first()
                ?->increment('qty', $quantity);
        }

        if ($quantity) {
            $orderedInventory = $product->ordered_inventories()
                ->where('channel_id', $orderItem->order->channel->id)
                ->lockForUpdate()
                ->first();

            if (! $orderedInventory) {
                return;
            }

            if (($qty = $orderedInventory->qty - $quantity) < 0) {
                $qty = 0;
            }

            $orderedInventory->update(['qty' => $qty]);
        }
    }
}
