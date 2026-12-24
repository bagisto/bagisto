<?php

namespace Webkul\Customer\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Webkul\Core\Models\ChannelProxy;
use Webkul\Customer\Contracts\Wishlist as WishlistContract;
use Webkul\Customer\Database\Factories\CustomerWishlistFactory;
use Webkul\Product\Models\ProductProxy;

class Wishlist extends Model implements WishlistContract
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'wishlist_items';

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'additional' => 'array',
        'shared' => 'boolean',
    ];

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
     * The product that belong to the wishlist.
     *
     * @return BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(ProductProxy::modelClass());
    }

    /**
     * The Channel that belong to the wishlist.
     *
     * @return HasOne
     */
    public function channel()
    {
        return $this->hasOne(ChannelProxy::modelClass(), 'id', 'channel_id');
    }

    /**
     * The Customer that belong to the wishlist.
     *
     * @return BelongsTo
     */
    public function customer()
    {
        return $this->belongsTo(CustomerProxy::modelClass(), 'customer_id');
    }

    /**
     * Create a new factory instance for the model.
     *
     * @return CustomerWishlistFactory
     */
    protected static function newFactory()
    {
        return CustomerWishlistFactory::new();
    }
}
