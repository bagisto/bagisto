<?php

namespace Webkul\Sales\Repositories;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Webkul\CartRule\Exceptions\CouponUsageLimitExceededException;
use Webkul\Core\Eloquent\Repository;
use Webkul\Product\Repositories\ProductCustomizableOptionRepository;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Contracts\OrderItem as OrderItemContract;
use Webkul\Sales\Exceptions\InsufficientInventoryException;
use Webkul\Sales\Generators\OrderSequencer;
use Webkul\Sales\Models\Order;

class OrderRepository extends Repository
{
    /**
     * Create a new repository instance.
     */
    public function __construct(
        protected OrderItemRepository $orderItemRepository,
        protected ProductCustomizableOptionRepository $productCustomizableOptionRepository,
        protected DownloadableLinkPurchasedRepository $downloadableLinkPurchasedRepository,
        Container $container
    ) {
        parent::__construct($container);
    }

    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return OrderContract::class;
    }

    /**
     * Create an order, retrying a failed attempt with a newly reserved order number, reserved before the
     * transaction so a rollback cannot hand it back. A coupon limit or stock shortage is not retried.
     *
     * @param  array<string, mixed>  $data
     * @return OrderContract
     */
    public function createOrderIfNotThenRetry(array $data, int $attempt = 1, ?int $maxAttempts = null)
    {
        $maxAttempts ??= core()->getConfigData('sales.order_settings.order_creation.max_retry_attempts') ?? 3;

        $incrementId = $this->generateIncrementId();

        DB::beginTransaction();

        try {
            Event::dispatch('checkout.order.save.before', [$data]);

            $data['status'] = Order::STATUS_PENDING;

            $order = $this->model->create(array_merge($data, ['increment_id' => $incrementId]));

            $order->payment()->create($data['payment']);

            if (isset($data['shipping_address'])) {
                $order->addresses()->create($data['shipping_address']);
            }

            $order->addresses()->create($data['billing_address']);

            foreach ($data['items'] as $item) {
                Event::dispatch('checkout.order.orderitem.save.before', $item);

                $orderItem = $this->orderItemRepository->create(array_merge($item, ['order_id' => $order->id]));

                if (! empty($item['children'])) {
                    foreach ($item['children'] as $child) {
                        $this->orderItemRepository->create(array_merge($child, ['order_id' => $order->id, 'parent_id' => $orderItem->id]));
                    }
                }

                $this->orderItemRepository->manageInventory($orderItem);

                $this->orderItemRepository->manageCustomizableOptions($orderItem);

                $this->downloadableLinkPurchasedRepository->saveLinks($orderItem);

                Event::dispatch('checkout.order.orderitem.save.after', $orderItem);
            }

            Event::dispatch('checkout.order.save.after', $order);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            if (
                $e instanceof CouponUsageLimitExceededException
                || $e instanceof InsufficientInventoryException
            ) {
                throw $e;
            }

            Log::error(
                'OrderRepository:createOrderIfNotThenRetry: '.$e->getMessage(),
                ['data' => $data, 'attempt' => $attempt, 'max_attempts' => $maxAttempts]
            );

            if ($attempt < $maxAttempts) {
                return $this->createOrderIfNotThenRetry($data, $attempt + 1, $maxAttempts);
            }

            throw $e;
        }

        return $order;
    }

    /**
     * Create order.
     *
     * @return OrderContract
     */
    public function create(array $data)
    {
        return $this->createOrderIfNotThenRetry($data);
    }

    /**
     * Cancel order, for admins and customers alike, in one transaction holding the order's row, so a second
     * cancel waits and then finds nothing left to cancel.
     *
     * @param  Order|int  $orderOrId
     * @param  bool  $force  When true, customer-facing cancellation policies
     *                       (currently the booking `allow_cancellation` flag)
     *                       are ignored. Intended for admin overrides.
     * @return bool
     */
    public function cancel($orderOrId, bool $force = false)
    {
        $orderId = $this->resolveOrderInstance($orderOrId)->id;

        $canceledOrder = DB::transaction(function () use ($orderId, $force): ?OrderContract {
            $order = $this->findForUpdate($orderId);

            if (! $order->canCancel($force)) {
                return null;
            }

            Event::dispatch('sales.order.cancel.before', $order);

            foreach ($order->items as $item) {
                $this->cancelItem($item, $force);
            }

            $this->updateOrderStatus($order);

            return $order;
        });

        if (! $canceledOrder) {
            return false;
        }

        if ($orderOrId instanceof Order) {
            $orderOrId->refresh();
        }

        Event::dispatch('sales.order.cancel.after', $canceledOrder);

        return true;
    }

    /**
     * Read an order with its row held until the transaction ends, so the invoices, shipments and refunds
     * raised against it take turns and each reads what the one before it left.
     */
    public function findForUpdate(int $orderId): OrderContract
    {
        return $this->getModel()->newQuery()->whereKey($orderId)->lockForUpdate()->firstOrFail();
    }

    /**
     * Generate increment id.
     *
     * @return string
     */
    public function generateIncrementId()
    {
        return app(OrderSequencer::class)->resolveGeneratorClass();
    }

    /**
     * Is order in completed state. An order already marked completed stays completed until all it ordered
     * is refunded.
     *
     * @param  OrderContract  $order
     * @return bool
     */
    public function isInCompletedState($order)
    {
        $totalQtyOrdered = 0;
        $totalQtyInvoiced = 0;
        $totalQtyShipped = 0;
        $totalQtyRefunded = 0;
        $totalQtyCanceled = 0;

        foreach ($order->items()->get() as $item) {
            $totalQtyOrdered += $item->qty_ordered;
            $totalQtyInvoiced += $item->qty_invoiced;

            if (! $item->isStockable()) {
                $totalQtyShipped += $item->qty_invoiced;
            } else {
                $totalQtyShipped += $item->qty_shipped;
            }

            $totalQtyRefunded += $item->qty_refunded;
            $totalQtyCanceled += $item->qty_canceled;
        }

        if ($totalQtyOrdered === $totalQtyCanceled) {
            return false;
        }

        if ($totalQtyOrdered === $totalQtyRefunded + $totalQtyCanceled) {
            return false;
        }

        if ($totalQtyOrdered === $totalQtyInvoiced + $totalQtyCanceled) {
            if ($totalQtyInvoiced === $totalQtyShipped) {
                return $totalQtyOrdered === $totalQtyShipped + $totalQtyCanceled;
            }

            return $totalQtyOrdered === $totalQtyShipped + $totalQtyRefunded;
        }

        return $order->status === Order::STATUS_COMPLETED
            && $totalQtyOrdered != $totalQtyRefunded;
    }

    /**
     * Is order in cancelled state.
     *
     * @param  OrderContract  $order
     * @return bool
     */
    public function isInCanceledState($order)
    {
        $totalQtyOrdered = 0;
        $totalQtyCanceled = 0;

        foreach ($order->items()->get() as $item) {
            $totalQtyOrdered += $item->qty_ordered;
            $totalQtyCanceled += $item->qty_canceled;
        }

        return $totalQtyOrdered === $totalQtyCanceled;
    }

    /**
     * Is order in closed state.
     *
     * @param  mixed  $order
     * @return bool
     */
    public function isInClosedState($order)
    {
        $totalQtyOrdered = 0;
        $totalQtyRefunded = 0;
        $totalQtyCanceled = 0;

        foreach ($order->items()->get() as $item) {
            $totalQtyOrdered += $item->qty_ordered;
            $totalQtyRefunded += $item->qty_refunded;
            $totalQtyCanceled += $item->qty_canceled;
        }

        return $totalQtyOrdered === $totalQtyRefunded + $totalQtyCanceled;
    }

    /**
     * Update order status.
     *
     * @param  OrderContract  $order
     * @param  string  $orderState
     * @return void
     */
    public function updateOrderStatus($order, $orderState = null)
    {
        Event::dispatch('sales.order.update-status.before', $order);

        if (! empty($orderState)) {
            $status = $orderState;
        } else {
            $status = Order::STATUS_PROCESSING;

            if ($this->isInCompletedState($order)) {
                $status = Order::STATUS_COMPLETED;
            }

            if ($this->isInCanceledState($order)) {
                $status = Order::STATUS_CANCELED;
            } elseif ($this->isInClosedState($order)) {
                $status = Order::STATUS_CLOSED;
            }
        }

        $order->status = $status;

        $order->save();

        Event::dispatch('sales.order.update-status.after', $order);
    }

    /**
     * Collect totals.
     *
     * @param  OrderContract  $order
     * @return mixed
     */
    public function collectTotals($order)
    {
        $order->sub_total_invoiced = 0;
        $order->base_sub_total_invoiced = 0;
        $order->shipping_invoiced = 0;
        $order->base_shipping_invoiced = 0;
        $order->tax_amount_invoiced = 0;
        $order->base_tax_amount_invoiced = 0;
        $order->discount_invoiced = 0;
        $order->base_discount_invoiced = 0;

        foreach ($order->invoices as $invoice) {
            $order->sub_total_invoiced += $invoice->sub_total;
            $order->base_sub_total_invoiced += $invoice->base_sub_total;

            $order->shipping_invoiced += $invoice->shipping_amount;
            $order->base_shipping_invoiced += $invoice->base_shipping_amount;

            $order->tax_amount_invoiced += $invoice->tax_amount;
            $order->base_tax_amount_invoiced += $invoice->base_tax_amount;

            $order->discount_invoiced += $invoice->discount_amount;
            $order->base_discount_invoiced += $invoice->base_discount_amount;
        }

        $order->grand_total_invoiced = $order->sub_total_invoiced + $order->shipping_invoiced + $order->tax_amount_invoiced - $order->discount_invoiced;
        $order->base_grand_total_invoiced = $order->base_sub_total_invoiced + $order->base_shipping_invoiced + $order->base_tax_amount_invoiced - $order->base_discount_invoiced;

        $order->sub_total_refunded = 0;
        $order->base_sub_total_refunded = 0;
        $order->shipping_refunded = 0;
        $order->base_shipping_refunded = 0;
        $order->tax_amount_refunded = 0;
        $order->base_tax_amount_refunded = 0;
        $order->discount_refunded = 0;
        $order->base_discount_refunded = 0;
        $order->grand_total_refunded = 0;
        $order->base_grand_total_refunded = 0;

        foreach ($order->refunds as $refund) {
            $order->sub_total_refunded += $refund->sub_total;
            $order->base_sub_total_refunded += $refund->base_sub_total;

            $order->shipping_refunded += $refund->shipping_amount;
            $order->base_shipping_refunded += $refund->base_shipping_amount;

            $order->tax_amount_refunded += $refund->tax_amount;
            $order->base_tax_amount_refunded += $refund->base_tax_amount;

            $order->discount_refunded += $refund->discount_amount;
            $order->base_discount_refunded += $refund->base_discount_amount;

            $order->grand_total_refunded += $refund->adjustment_refund - $refund->adjustment_fee;
            $order->base_grand_total_refunded += $refund->base_adjustment_refund - $refund->base_adjustment_fee;
        }

        $order->grand_total_refunded += $order->sub_total_refunded + $order->shipping_refunded + $order->tax_amount_refunded - $order->discount_refunded;
        $order->base_grand_total_refunded += $order->base_sub_total_refunded + $order->base_shipping_refunded + $order->base_tax_amount_refunded - $order->base_discount_refunded;

        $order->save();

        return $order;
    }

    /**
     * This method will find order if id is given else pass the order as it is.
     *
     * @param  Order|int  $orderOrId
     * @return OrderContract
     */
    protected function resolveOrderInstance($orderOrId)
    {
        return $orderOrId instanceof Order
            ? $orderOrId
            : $this->findOrFail($orderOrId);
    }

    /**
     * Cancel what is left of an order item, a composite item's children included, giving their stock back and
     * expiring its download links.
     */
    protected function cancelItem(OrderItemContract $item, bool $force): void
    {
        if (! $item->canCancel($force)) {
            return;
        }

        $orderItems = [];

        if ($item->getTypeInstance()->isComposite()) {
            foreach ($item->children as $child) {
                $orderItems[] = $child;
            }
        } else {
            $orderItems[] = $item;
        }

        foreach ($orderItems as $orderItem) {
            $this->orderItemRepository->returnQtyToProductInventory($orderItem);

            if ($orderItem->qty_ordered) {
                $orderItem->qty_canceled += $orderItem->qty_to_cancel;
                $orderItem->save();

                if (
                    $orderItem->parent
                    && $orderItem->parent->qty_ordered
                ) {
                    $orderItem->parent->qty_canceled += $orderItem->parent->qty_to_cancel;
                    $orderItem->parent->save();
                }
            } else {
                $orderItem->parent->qty_canceled += $orderItem->parent->qty_to_cancel;
                $orderItem->parent->save();
            }
        }

        $this->downloadableLinkPurchasedRepository->updateStatus($item, 'expired');
    }
}
