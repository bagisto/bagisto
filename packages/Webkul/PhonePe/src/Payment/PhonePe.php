<?php

namespace Webkul\PhonePe\Payment;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\Payment\Payment\Payment;

class PhonePe extends Payment
{
    /**
     * Payment method code.
     *
     * @var string
     */
    protected $code = 'phonepe';

    /**
     * Currencies PhonePe settles in, all with two decimal places.
     * The amount is sent in paise, so a zero-decimal currency would be charged a hundred times over.
     *
     * @var string[]
     */
    protected $supportedCurrencies = ['INR'];

    /**
     * Get the currencies PhonePe settles in.
     *
     * @return string[]
     */
    public function getSupportedCurrencies(): array
    {
        return $this->supportedCurrencies;
    }

    /**
     * Check whether PhonePe settles in the given currency.
     */
    public function isCurrencySupported(string $currency): bool
    {
        return in_array(strtoupper($currency), $this->supportedCurrencies);
    }

    /**
     * Get redirect URL for PhonePe payment.
     */
    public function getRedirectUrl(): string
    {
        return route('phonepe.redirect');
    }

    /**
     * Is available.
     */
    public function isAvailable(): bool
    {
        return parent::isAvailable()
            && $this->hasValidCredentials();
    }

    /**
     * Get payment method image.
     */
    public function getImage(): string
    {
        $url = $this->getConfigData('image');

        return $url ? Storage::url($url) : bagisto_asset('images/phonepe.png', 'shop');
    }

    /**
     * Get merchant Id from configuration.
     */
    public function getMerchantId(): ?string
    {
        return $this->getConfigData('merchant_id');
    }

    /**
     * Get merchant key from configuration.
     */
    public function getClientSecret(): ?string
    {
        return $this->getConfigData('client_secret');
    }

    /**
     * Get merchant key from configuration.
     */
    public function getClientId(): ?string
    {
        return $this->getConfigData('client_id');
    }

    /**
     * Check if sandbox mode is enabled.
     */
    public function isSandbox(): bool
    {
        return (bool) $this->getConfigData('sandbox');
    }

    /**
     * Get payment gateway URL based on environment.
     */
    public function getPaymentUrl(): string
    {
        return $this->isSandbox()
            ? 'https://api-preprod.phonepe.com/apis/pg-sandbox'
            : 'https://api.phonepe.com/apis/pg';
    }

    /**
     * Generate unique merchant order ID.
     */
    public function generateMerchantOrderId(int $cartId): string
    {
        return 'PHONE_PE_'.$cartId.'_'.Str::upper(Str::random(8));
    }

    /**
     * Generate access token for PhonePe API.
     */
    public function getAccessToken(): string
    {
        return Cache::remember('phonepe_access_token', 3500, function () {
            $response = Http::asForm()->post(
                $this->getPaymentUrl().'/v1/oauth/token', [
                    'client_id' => $this->getClientId(),
                    'client_secret' => $this->getClientSecret(),
                    'client_version' => 1,
                    'grant_type' => 'client_credentials',
                ]
            );

            return $response->json('access_token') ?? '';
        });
    }

    /**
     * Initiate payment with PhonePe API.
     */
    public function initiatePayment($cart): mixed
    {
        try {
            $payload = $this->getPaymentData($cart);

            $response = Http::withHeaders($this->getHeader())->post(
                $this->getPaymentUrl().'/checkout/v2/pay',
                $payload
            );

            return $response->json('redirectUrl') ?? null;
        } catch (\Exception $e) {
            logger()->error('PhonePe Payment Initiation Failed: '.$e->getMessage());

            return null;
        }

    }

    /**
     * Check payment status for a given merchant order ID.
     *
     * @return array<string, mixed>
     */
    public function checkPaymentStatus(string $merchantOrderId): array
    {
        $response = Http::withHeaders($this->getHeader())->get(
            $this->getPaymentUrl().'/checkout/v2/order/'.$merchantOrderId.'/status'
        );

        $data = $response->json() ?? [];
        $data['token'] = $this->getAccessToken();

        return [
            'data' => $data,
            'raw' => $response->json(),
        ];
    }

    /**
     * Validate merchant credentials.
     */
    public function hasValidCredentials(): bool
    {
        return ! empty($this->getMerchantId())
            && ! empty($this->getClientSecret())
            && ! empty($this->getClientId());
    }

    /**
     * Generate payment data payload for PhonePe API.
     *
     * @return array<string, array<string, mixed>|int|string>
     */
    private function getPaymentData($cart): array
    {
        $merchantOrderId = $this->generateMerchantOrderId($cart->id);

        return [
            'merchantOrderId' => $merchantOrderId,
            'amount' => (int) round($cart->base_grand_total * 100),
            'expireAfter' => 1200,

            'paymentFlow' => [
                'type' => 'PG_CHECKOUT',
                'message' => 'Payment message used for collect requests',
                'merchantUrls' => [
                    'redirectUrl' => route('phonepe.callback', ['merchantOrderId' => $merchantOrderId]),
                ],
            ],

            'metaInfo' => [
                'udf1' => $cart->id,
                'udf2' => $cart->customer_email ?? null,
            ],
        ];
    }

    /**
     * Get headers for PhonePe API requests.
     *
     * @return array<string, string>
     */
    private function getHeader(): array
    {
        return [
            'Authorization' => 'O-Bearer '.$this->getAccessToken(),
            'Content-Type' => 'application/json',
        ];
    }
}
