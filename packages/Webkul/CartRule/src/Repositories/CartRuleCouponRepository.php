<?php

namespace Webkul\CartRule\Repositories;

use Webkul\CartRule\Contracts\CartRuleCoupon;
use Webkul\Core\Eloquent\Repository;

class CartRuleCouponRepository extends Repository
{
    /**
     * The characters a generated coupon code may draw on, by code format.
     *
     * @var array
     */
    protected $charset = [
        'alphanumeric' => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789',
        'alphabetical' => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
        'numeric' => '0123456789',
    ];

    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return CartRuleCoupon::class;
    }

    /**
     * Creates coupons for cart rule.
     *
     * @param  array<string, mixed>  $data
     */
    public function generateCoupons(array $data, int $cartRuleId): void
    {
        $cartRule = app(CartRuleRepository::class)->findOrFail($cartRuleId);

        for ($i = 0; $i < $data['coupon_qty']; $i++) {
            parent::create([
                'cart_rule_id' => $cartRuleId,
                'code' => $data['code_prefix'].$this->getRandomString($data['code_format'], $data['code_length']).$data['code_suffix'],
                'usage_limit' => $cartRule->uses_per_coupon ?? 0,
                'usage_per_customer' => $cartRule->usage_per_customer ?? 0,
                'is_primary' => 0,
                'expired_at' => $cartRule->ends_till ?: null,
            ]);
        }
    }

    /**
     * A random code of the given length in the given format, drawn from a cryptographically secure source
     * because a generated coupon is redeemed by whoever holds its code.
     */
    public function getRandomString(string $format, int $length): string
    {
        $couponCode = '';

        for ($i = 0; $i < $length; $i++) {
            $couponCode .= $this->charset[$format][random_int(0, strlen($this->charset[$format]) - 1)];
        }

        return $couponCode;
    }
}
