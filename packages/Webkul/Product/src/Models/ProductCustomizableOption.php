<?php

namespace Webkul\Product\Models;

use Webkul\Core\Eloquent\TranslatableModel;
use Webkul\Product\Contracts\ProductCustomizableOption as ProductCustomizableOptionContract;

class ProductCustomizableOption extends TranslatableModel implements ProductCustomizableOptionContract
{
    /**
     * Set timestamp false.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Add the translateable attribute.
     *
     * @var array
     */
    public $translatedAttributes = ['label'];

    /**
     * Add fillable property to the model.
     *
     * @var list<string>
     */
    protected $fillable = [
        'is_required',
        'max_characters',
        'product_id',
        'sort_order',
        'supported_file_extensions',
        'type',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_required' => 'boolean',
    ];

    /**
     * Get the product that owns the option.
     */
    public function product()
    {
        return $this->belongsTo(ProductProxy::modelClass());
    }

    /**
     * Get the all the customizable option prices for this option.
     */
    public function customizable_option_prices()
    {
        return $this->hasMany(ProductCustomizableOptionPriceProxy::modelClass())
            ->orderBy('sort_order');
    }
}
