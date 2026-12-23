<?php

namespace Webkul\Product\DataTypes;

class CartItemValidationResult
{
    /**
     * Whether the item leaves the cart invalid while staying in it.
     */
    private bool $cartIsInvalid = false;

    /**
     * Whether the item can no longer be bought, so the cart removes it.
     */
    private bool $itemIsInactive = false;

    /**
     * Check whether the cart is invalid.
     */
    public function isCartInvalid(): bool
    {
        return $this->cartIsInvalid;
    }

    /**
     * Check whether the item is inactive.
     */
    public function isItemInactive(): bool
    {
        return $this->itemIsInactive;
    }

    /**
     * Mark the item as inactive.
     */
    public function itemIsInactive(): void
    {
        $this->itemIsInactive = true;
    }

    /**
     * Mark the cart as invalid.
     */
    public function cartIsInvalid(): void
    {
        $this->cartIsInvalid = true;
    }
}
