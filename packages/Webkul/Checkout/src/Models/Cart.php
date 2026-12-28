<?php

namespace Webkul\Checkout\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Webkul\Checkout\Contracts\Cart as CartContract;
use Webkul\Checkout\Database\Factories\CartFactory;
use Webkul\Core\Models\ChannelProxy;
use Webkul\Customer\Models\CustomerProxy;

class Cart extends Model implements CartContract
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'cart';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<string>
     */
    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'additional' => 'json',
        'is_guest' => 'boolean',
        'is_active' => 'boolean',
        'is_buy_now' => 'boolean',
    ];

    /**
     * Get the customer record associated with the address.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(CustomerProxy::modelClass());
    }

    /**
     * Get the channel record associated with the address.
     */
    public function channel(): BelongsTo
    {
        return $this->belongsTo(ChannelProxy::modelClass());
    }

    /**
     * To get relevant associated items with the cart instance.
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItemProxy::modelClass())
            ->whereNull('parent_id')
            ->with(['child', 'children']);
    }

    /**
     * To get all the associated items with the cart instance even the parent and child items of configurable products.
     */
    public function all_items(): HasMany
    {
        return $this->hasMany(CartItemProxy::modelClass());
    }

    /**
     * Get the billing address for the cart.
     */
    public function billing_address(): HasOne
    {
        return $this->hasOne(CartAddressProxy::modelClass())->where('address_type', CartAddress::ADDRESS_TYPE_BILLING);
    }

    /**
     * Get the shipping address for the cart.
     */
    public function shipping_address(): HasOne
    {
        return $this->hasOne(CartAddressProxy::modelClass())->where('address_type', CartAddress::ADDRESS_TYPE_SHIPPING);
    }

    /**
     * Get the shipping rates for the cart.
     */
    public function shipping_rates(): HasMany
    {
        return $this->hasMany(CartShippingRateProxy::modelClass());
    }

    /**
     * Get the shipping rates of the shipping method chosen for the cart.
     */
    public function selected_shipping_rate()
    {
        return $this->shipping_rates
            ->where('method', $this->shipping_method);
    }

    /**
     * Get the shipping rate of the shipping method chosen for the cart.
     */
    public function getSelectedShippingRateAttribute()
    {
        return $this->selected_shipping_rate()
            ->first();
    }

    /**
     * Set the order note, storing an empty note as null.
     */
    public function setOrderNoteAttribute($value): void
    {
        $this->attributes['order_note'] = $value === '' ? null : $value;
    }

    /**
     * Get the payment associated with the cart.
     */
    public function payment(): HasOne
    {
        return $this->hasOne(CartPaymentProxy::modelClass());
    }

    /**
     * Checks if cart have stockable items.
     */
    public function haveStockableItems(): bool
    {
        foreach ($this->items as $item) {
            if ($item->product->isStockable()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks if cart has only stockable items.
     */
    public function hasOnlyStockableItems(): bool
    {
        foreach ($this->items as $item) {
            if (! $item->product->isStockable()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Checks if cart has downloadable items.
     */
    public function hasDownloadableItems(): bool
    {
        return $this->items->pluck('type')->contains('downloadable');
    }

    /**
     * Checks if cart has products with a quantity box, such as simple, configurable and virtual ones.
     */
    public function hasProductsWithQuantityBox(): bool
    {
        foreach ($this->items as $item) {
            if ($item->getTypeInstance()->showQuantityBox()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks if cart has items that allow guest checkout.
     */
    public function hasGuestCheckoutItems(): bool
    {
        foreach ($this->items as $item) {
            if (! $item->product->getAttribute('guest_checkout')) {
                return false;
            }
        }

        return true;
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): Factory
    {
        return CartFactory::new();
    }
}
