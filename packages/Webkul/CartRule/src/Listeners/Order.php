<?php

namespace Webkul\CartRule\Listeners;

use Webkul\CartRule\Contracts\CartRuleCouponUsage;
use Webkul\CartRule\Exceptions\CouponUsageLimitExceededException;
use Webkul\CartRule\Repositories\CartRuleCouponRepository;
use Webkul\CartRule\Repositories\CartRuleCouponUsageRepository;
use Webkul\CartRule\Repositories\CartRuleCustomerRepository;
use Webkul\CartRule\Repositories\CartRuleRepository;

class Order
{
    /**
     * Create a new listener instance.
     */
    public function __construct(
        protected CartRuleRepository $cartRuleRepository,
        protected CartRuleCustomerRepository $cartRuleCustomerRepository,
        protected CartRuleCouponRepository $cartRuleCouponRepository,
        protected CartRuleCouponUsageRepository $cartRuleCouponUsageRepository
    ) {}

    /**
     * Validate and record cart rule and coupon usage inside the order transaction, under row locks, throwing to
     * roll the order back when a concurrent order has used up a limit.
     *
     * @param  \Webkul\Sales\Contracts\Order  $order
     * @return void
     *
     * @throws CouponUsageLimitExceededException
     */
    public function manageCartRule($order)
    {
        if (
            ! $order->discount_amount
            && ! $this->hasFreeShippingRule($order)
        ) {
            return;
        }

        $this->processCartRuleUsage($order);

        $this->processCouponUsage($order);
    }

    /**
     * Whether a cart rule applied to the order makes its shipping free.
     *
     * @param  \Webkul\Sales\Contracts\Order  $order
     */
    protected function hasFreeShippingRule($order): bool
    {
        return $this->cartRuleRepository
            ->getModel()
            ->newQuery()
            ->whereIn('id', array_filter(explode(',', (string) $order->applied_cart_rule_ids)))
            ->where('free_shipping', 1)
            ->exists();
    }

    /**
     * Process and increment cart rule usage with per-customer validation.
     *
     * @param  \Webkul\Sales\Contracts\Order  $order
     *
     * @throws CouponUsageLimitExceededException
     */
    protected function processCartRuleUsage($order): void
    {
        $cartRuleIds = array_unique(array_filter(explode(',', $order->applied_cart_rule_ids)));

        foreach ($cartRuleIds as $ruleId) {
            $rule = $this->cartRuleRepository
                ->getModel()
                ->newQuery()
                ->lockForUpdate()
                ->find($ruleId);

            if (! $rule) {
                continue;
            }

            $rule->increment('times_used');

            if (! $order->customer_id) {
                continue;
            }

            $ruleCustomer = $this->cartRuleCustomerRepository
                ->getModel()
                ->newQuery()
                ->lockForUpdate()
                ->where('customer_id', $order->customer_id)
                ->where('cart_rule_id', $ruleId)
                ->first();

            if ($ruleCustomer) {
                if (
                    $rule->usage_per_customer
                    && $ruleCustomer->times_used >= $rule->usage_per_customer
                ) {
                    throw new CouponUsageLimitExceededException(
                        trans('shop::app.checkout.coupon.usage-limit-exceeded')
                    );
                }

                $ruleCustomer->increment('times_used');
            } else {
                $this->cartRuleCustomerRepository->create([
                    'customer_id' => $order->customer_id,
                    'cart_rule_id' => $ruleId,
                    'times_used' => 1,
                ]);
            }
        }
    }

    /**
     * Process and increment coupon usage with global and per-customer validation. The coupon row stays locked
     * until the order commits, so concurrent orders with the same coupon take turns.
     *
     * @param  \Webkul\Sales\Contracts\Order  $order
     *
     * @throws CouponUsageLimitExceededException
     */
    protected function processCouponUsage($order): void
    {
        if (! $order->coupon_code) {
            return;
        }

        $coupon = $this->cartRuleCouponRepository
            ->getModel()
            ->newQuery()
            ->lockForUpdate()
            ->where('code', $order->coupon_code)
            ->first();

        if (! $coupon) {
            return;
        }

        if (
            $coupon->usage_limit
            && $coupon->times_used >= $coupon->usage_limit
        ) {
            throw new CouponUsageLimitExceededException(
                trans('shop::app.checkout.coupon.usage-limit-exceeded')
            );
        }

        $couponUsage = null;

        if ($order->customer_id && $coupon->usage_per_customer) {
            $couponUsage = $this->lockedCouponUsage($order->customer_id, $coupon->id);

            if (
                $couponUsage instanceof CartRuleCouponUsage
                && $couponUsage->times_used >= $coupon->usage_per_customer
            ) {
                throw new CouponUsageLimitExceededException(
                    trans('shop::app.checkout.coupon.usage-limit-exceeded')
                );
            }
        }

        $coupon->increment('times_used');

        if (! $order->customer_id) {
            return;
        }

        $couponUsage ??= $this->lockedCouponUsage($order->customer_id, $coupon->id);

        if ($couponUsage instanceof CartRuleCouponUsage) {
            $couponUsage->increment('times_used');
        } else {
            $this->cartRuleCouponUsageRepository->create([
                'customer_id' => $order->customer_id,
                'cart_rule_coupon_id' => $coupon->id,
                'times_used' => 1,
            ]);
        }
    }

    /**
     * A customer's usage row for a coupon, read under a lock so it reflects the orders committed while this
     * one waited for the coupon, as a plain read on MySQL can return the older snapshot.
     */
    protected function lockedCouponUsage(int $customerId, int $couponId): ?CartRuleCouponUsage
    {
        return $this->cartRuleCouponUsageRepository
            ->getModel()
            ->newQuery()
            ->lockForUpdate()
            ->where('customer_id', $customerId)
            ->where('cart_rule_coupon_id', $couponId)
            ->first();
    }
}
