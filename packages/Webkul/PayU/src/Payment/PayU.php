<?php

namespace Webkul\PayU\Payment;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Webkul\Checkout\Facades\Cart;
use Webkul\Payment\Payment\Payment;

class PayU extends Payment
{
    /**
     * Payment method code.
     *
     * @var string
     */
    protected $code = 'payu';

    /**
     * Currencies PayU settles in.
     *
     * The amount is sent rounded to two places, which is only the right thing to do for a
     * currency that has two, so the payment is refused rather than sent for anything else.
     *
     * @var string[]
     */
    protected $supportedCurrencies = ['INR'];

    /**
     * Get the currencies PayU settles in.
     *
     * @return string[]
     */
    public function getSupportedCurrencies()
    {
        return $this->supportedCurrencies;
    }

    /**
     * Check whether PayU settles in the given currency.
     *
     * @param  string  $currency
     * @return bool
     */
    public function isCurrencySupported($currency)
    {
        return in_array(strtoupper($currency), $this->supportedCurrencies);
    }

    /**
     * Get redirect URL for PayU payment.
     *
     * @return string
     */
    public function getRedirectUrl()
    {
        return route('payu.redirect');
    }

    /**
     * Check if payment method is available.
     *
     * @return bool
     */
    public function isAvailable()
    {
        return parent::isAvailable() && $this->hasValidCredentials();
    }

    /**
     * Get payment method title.
     *
     * @return string
     */
    public function getTitle()
    {
        return $this->getConfigData('title') ?? trans('payu::app.title');
    }

    /**
     * Get payment method description.
     *
     * @return string
     */
    public function getDescription()
    {
        return $this->getConfigData('description') ?? trans('payu::app.description');
    }

    /**
     * Get payment method image/logo.
     *
     * @return string|null
     */
    public function getImage()
    {
        $url = $this->getConfigData('image');

        return $url ? Storage::url($url) : bagisto_asset('images/payu.png', 'shop');
    }

    /**
     * Get merchant key from configuration.
     *
     * @return string|null
     */
    public function getMerchantKey()
    {
        return $this->getConfigData('merchant_key');
    }

    /**
     * Get merchant salt from configuration.
     *
     * @return string|null
     */
    public function getMerchantSalt()
    {
        return $this->getConfigData('merchant_salt');
    }

    /**
     * Get the URL PayU answers transaction verification on.
     *
     * @return string
     */
    public function getVerificationUrl()
    {
        return $this->isSandbox()
            ? 'https://test.payu.in/merchant/postservice.php?form=2'
            : 'https://info.payu.in/merchant/postservice.php?form=2';
    }

    /**
     * Ask PayU what it holds for a transaction, so a callback is never believed on its own.
     *
     * An answer that is unreachable, unparseable or slower than ten seconds gives an empty array, which refuses the payment.
     *
     * @return array<string, mixed>
     */
    public function checkPaymentStatus(string $transactionId): array
    {
        $key = (string) $this->getMerchantKey();

        try {
            $response = Http::asForm()->timeout(10)->post($this->getVerificationUrl(), [
                'key' => $key,
                'command' => 'verify_payment',
                'var1' => $transactionId,
                'hash' => hash('sha512', $key.'|verify_payment|'.$transactionId.'|'.$this->getMerchantSalt()),
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            return [];
        }

        if (! $response->successful()) {
            return [];
        }

        $details = $response->json('transaction_details.'.$transactionId);

        return is_array($details) ? $details : [];
    }

    /**
     * Check if sandbox mode is enabled.
     *
     * @return bool
     */
    public function isSandbox()
    {
        return (bool) $this->getConfigData('sandbox');
    }

    /**
     * Get payment gateway URL based on environment.
     *
     * @return string
     */
    public function getPaymentUrl()
    {
        return $this->isSandbox()
            ? 'https://test.payu.in/_payment'
            : 'https://secure.payu.in/_payment';
    }

    /**
     * Generate payment data for PayU gateway.
     *
     * @param  \Webkul\Checkout\Contracts\Cart|null  $cart
     * @return array<string, mixed>
     */
    public function getPaymentData($cart = null)
    {
        if (! $cart) {
            $cart = Cart::getCart();
        }

        $txnid = uniqid('PAYU_');
        $amount = round($cart->base_grand_total, 2);
        $productInfo = 'Order #'.$cart->id;
        $firstname = $cart->customer_first_name;
        $email = $cart->customer_email;

        return [
            'key' => $this->getMerchantKey(),
            'txnid' => $txnid,
            'amount' => $amount,
            'productinfo' => $productInfo,
            'firstname' => $firstname,
            'email' => $email,
            'phone' => $cart->billing_address->phone ?? '',
            'surl' => route('payu.success'),
            'furl' => route('payu.failure'),
            'curl' => route('payu.cancel'),
            'hash' => $this->generateHash($txnid, $amount, $productInfo, $firstname, $email, $cart->id),
            'udf1' => $cart->id,
        ];
    }

    /**
     * Generate hash for PayU payment request.
     *
     * @param  string  $txnid
     * @param  float  $amount
     * @param  string  $productInfo
     * @param  string  $firstname
     * @param  string  $email
     * @param  string  $udf1
     * @return string
     */
    public function generateHash($txnid, $amount, $productInfo, $firstname, $email, $udf1 = '')
    {
        $hashString = $this->getMerchantKey().'|'.$txnid.'|'.$amount.'|'.$productInfo.'|'.$firstname.'|'.$email.'|'.$udf1.'||||||||||'.$this->getMerchantSalt();

        return strtolower(hash('sha512', $hashString));
    }

    /**
     * Verify hash from PayU response.
     *
     * @param  array<string, mixed>  $response
     * @return bool
     */
    public function verifyHash(array $response)
    {
        $status = $response['status'] ?? '';
        $firstname = $response['firstname'] ?? '';
        $amount = $response['amount'] ?? '';
        $txnid = $response['txnid'] ?? '';
        $key = $response['key'] ?? '';
        $productInfo = $response['productinfo'] ?? '';
        $email = $response['email'] ?? '';
        $udf1 = $response['udf1'] ?? '';
        $receivedHash = $response['hash'] ?? '';

        if (! hash_equals((string) $this->getMerchantKey(), (string) $key)) {
            return false;
        }

        $hashString = $this->getMerchantSalt().'|'.$status.'||||||||||'.$udf1.'|'.$email.'|'.$firstname.'|'.$productInfo.'|'.$amount.'|'.$txnid.'|'.$key;

        $calculatedHash = strtolower(hash('sha512', $hashString));

        return hash_equals($calculatedHash, (string) $receivedHash);
    }

    /**
     * Check whether a merchant key and salt are set, the shipped placeholders included, so PayU shows at checkout.
     *
     * @return bool
     */
    public function hasValidCredentials()
    {
        return ! empty($this->getMerchantKey())
            && ! empty($this->getMerchantSalt());
    }

    /**
     * Check whether the store saved its own merchant key and salt, rather than the shipped placeholders.
     */
    public function hasConfiguredCredentials(): bool
    {
        return $this->isConfiguredCredential($this->getMerchantKey())
            && $this->isConfiguredCredential($this->getMerchantSalt());
    }

    /**
     * Whether a credential was really set, rather than left as the shipped placeholder.
     */
    protected function isConfiguredCredential(mixed $value): bool
    {
        return ! in_array((string) $value, ['', 'MERCHANT_KEY', 'MERCHANT_SALT'], true);
    }
}
