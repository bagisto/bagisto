<?php

namespace Webkul\Paypal\Payment;

use Illuminate\Support\Facades\Storage;
use Webkul\Payment\Payment\Payment;

abstract class Paypal extends Payment
{
    /**
     * Get the PayPal web URL.
     *
     * @param  array  $params
     * @return string
     */
    public function getPaypalUrl($params = [])
    {
        return sprintf('https://www.%spaypal.com/cgi-bin/webscr%s',
            $this->getConfigData('sandbox') ? 'sandbox.' : '',
            $params ? '?'.http_build_query($params) : ''
        );
    }

    /**
     * Check whether line items are enabled.
     *
     * @return bool
     */
    public function getIsLineItemsEnabled()
    {
        return true;
    }

    /**
     * Format a currency value as PayPal's API requires.
     *
     * @param  float|int  $number
     */
    public function formatCurrencyValue($number): float
    {
        $decimal = core()->getCurrentCurrency()->decimal ?? 2;

        return round((float) $number, $decimal);
    }

    /**
     * Strip everything but the digits from a phone number, as PayPal's API requires.
     *
     * @param  mixed  $phone
     */
    public function formatPhone($phone): string
    {
        return preg_replace('/[^0-9]/', '', (string) $phone);
    }

    /**
     * Returns payment method image.
     *
     * @return string
     */
    public function getImage()
    {
        $url = $this->getConfigData('image');

        return $url ? Storage::url($url) : bagisto_asset('images/paypal.png', 'shop');
    }

    /**
     * Add the order item fields.
     *
     * @param  array  $fields
     * @param  int  $i
     * @return void
     */
    protected function addLineItemsFields(&$fields, $i = 1)
    {
        $cartItems = $this->getCartItems();

        foreach ($cartItems as $item) {
            foreach ($this->itemFieldsFormat as $modelField => $paypalField) {
                $fields[sprintf($paypalField, $i)] = $item->{$modelField};
            }

            $i++;
        }
    }

    /**
     * Add the billing address fields.
     *
     * @param  array  $fields
     * @return void
     */
    protected function addAddressFields(&$fields)
    {
        $cart = $this->getCart();

        $billingAddress = $cart->billing_address;

        $fields = array_merge($fields, [
            'city' => $billingAddress->city,
            'country' => $billingAddress->country,
            'email' => $billingAddress->email,
            'first_name' => $billingAddress->first_name,
            'last_name' => $billingAddress->last_name,
            'zip' => $billingAddress->postcode,
            'state' => $billingAddress->state,
            'address1' => $billingAddress->address,
            'address_override' => 1,
        ]);
    }
}
