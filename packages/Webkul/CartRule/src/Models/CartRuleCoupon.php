<?php

namespace Webkul\CartRule\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\CartRule\Contracts\CartRuleCoupon as CartRuleCouponContract;
use Webkul\CartRule\Database\Factories\CartRuleCouponFactory;

class CartRuleCoupon extends Model implements CartRuleCouponContract
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'usage_limit',
        'usage_per_customer',
        'times_used',
        'type',
        'cart_rule_id',
        'expired_at',
        'is_primary',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'usage_limit' => 'integer',
        'usage_per_customer' => 'integer',
        'times_used' => 'integer',
        'is_primary' => 'boolean',
        'expired_at' => 'datetime',
    ];

    /**
     * Set expired at with empty string to null conversion.
     */
    public function setExpiredAtAttribute($value): void
    {
        $this->attributes['expired_at'] = $value !== '' && $value !== null ? $value : null;
    }

    /**
     * Set usage limit with empty string to zero conversion.
     */
    public function setUsageLimitAttribute($value): void
    {
        $this->attributes['usage_limit'] = $value !== '' && $value !== null ? (int) $value : 0;
    }

    /**
     * Set usage per customer with empty string to zero conversion.
     */
    public function setUsagePerCustomerAttribute($value): void
    {
        $this->attributes['usage_per_customer'] = $value !== '' && $value !== null ? (int) $value : 0;
    }

    /**
     * Set times used with empty string to zero conversion.
     */
    public function setTimesUsedAttribute($value): void
    {
        $this->attributes['times_used'] = $value !== '' && $value !== null ? (int) $value : 0;
    }

    /**
     * Get the cart rule that owns the cart rule coupon.
     */
    public function cart_rule(): BelongsTo
    {
        return $this->belongsTo(CartRuleProxy::modelClass());
    }

    /**
     * Get the cart rule that owns the cart rule coupon.
     */
    public function coupon_usage()
    {
        return $this->hasMany(CartRuleCouponUsageProxy::modelClass());
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): Factory
    {
        return CartRuleCouponFactory::new();
    }
}
