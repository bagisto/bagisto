<?php

namespace Webkul\PhonePe\Http\Controllers;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\PhonePe\Payment\PhonePe;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\OrderTransactionRepository;
use Webkul\Sales\Transformers\OrderResource;

class PhonePeController extends Controller
{
    /**
     * Payment success status constant.
     */
    public const PAYMENT_SUCCESS = 'success';

    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected OrderRepository $orderRepository,
        protected InvoiceRepository $invoiceRepository,
        protected OrderTransactionRepository $orderTransactionRepository,
        protected CartRepository $cartRepository,
        protected PhonePe $phonePe
    ) {}

    /**
     * Redirect to PhonePe payment gateway.
     */
    public function redirect(): RedirectResponse
    {
        if (! $this->phonePe->hasValidCredentials()) {
            session()->flash('error', trans('phonepe::app.response.provide-credentials'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $cart = Cart::getCart();

        if (! $cart) {
            session()->flash('error', trans('phonepe::app.response.cart-not-found'));

            return redirect()->route('shop.checkout.cart.index');
        }

        if (Cart::requiresSignInToCheckout()) {
            return redirect()->route('shop.checkout.onepage.index', request()->only('buy_now'));
        }

        $currency = strtoupper($cart->base_currency_code ?? core()->getBaseCurrencyCode());

        if (! $this->phonePe->isCurrencySupported($currency)) {
            session()->flash('error', trans('phonepe::app.response.supported-currency-error', [
                'currency' => $currency,
                'supportedCurrencies' => implode(', ', $this->phonePe->getSupportedCurrencies()),
            ]));

            return redirect()->route('shop.checkout.cart.index');
        }

        $paymentUrl = $this->phonePe->initiatePayment($cart);

        if (! $paymentUrl) {
            session()->flash('error', trans('phonepe::app.response.phonepe-payment-failed'));

            return redirect()->route('shop.checkout.cart.index');
        }

        return redirect()->away($paymentUrl);
    }

    /**
     * Handle payment callback from PhonePe.
     */
    public function callback()
    {
        $merchantOrderId = request()->input('merchantOrderId');

        if (! $merchantOrderId) {
            session()->flash('error', trans('phonepe::app.response.phonepe-payment-reference-missing'));

            return redirect()->route('shop.checkout.cart.index');
        }

        try {
            $response = $this->phonePe->checkPaymentStatus($merchantOrderId);

            $state = strtoupper($response['data']['state'] ?? '');

            if ($state === 'PENDING') {
                session()->flash('info', trans('phonepe::app.response.phonepe-payment-pending'));

                session()->put('phonepe.pending_order_id', $merchantOrderId);

                return redirect()->route('phonepe.cancel', ['merchantOrderId' => $merchantOrderId]);
            }

            if ($state === 'FAILED') {
                session()->flash('warning', trans('phonepe::app.response.phonepe-payment-failed'));

                return redirect()->route('phonepe.cancel', ['merchantOrderId' => $merchantOrderId]);
            }

            $cartId = $response['data']['metaInfo']['udf1'] ?? null;

            if (! $cartId) {
                session()->flash('info', trans('phonepe::app.response.cart-not-found'));

                return redirect()->route('phonepe.cancel', ['merchantOrderId' => $merchantOrderId]);
            }

            $cart = $this->cartRepository->find($cartId);

            if (! $cart) {
                session()->flash('info', trans('phonepe::app.response.cart-not-found'));

                return redirect()->route('phonepe.cancel', ['merchantOrderId' => $merchantOrderId]);
            }

            return $this->withOrderLock($cartId, function () use ($cart, $cartId, $merchantOrderId, $response, $state) {
                $order = $this->orderRepository->findOneWhere(['cart_id' => $cartId]);

                if (! $order) {
                    Cart::setCart($cart);

                    Cart::collectTotals();

                    $cart = Cart::getCart();

                    if (! $cart) {
                        session()->flash('info', trans('phonepe::app.response.cart-not-found'));

                        return redirect()->route('phonepe.cancel', ['merchantOrderId' => $merchantOrderId]);
                    }

                    if (
                        Cart::hasError()
                        || ! $this->paidAmountCoversCart($response, $cart)
                    ) {
                        session()->flash('warning', trans('phonepe::app.response.phonepe-payment-failed'));

                        return redirect()->route('phonepe.cancel', ['merchantOrderId' => $merchantOrderId]);
                    }

                    $data = (new OrderResource($cart))->jsonSerialize();

                    $data['payment']['additional'] = [
                        'phonePe_merchant_order_id' => $merchantOrderId,
                        'phonePe_token' => $response['data']['token'] ?? '',
                        'phonePe_status' => $state,
                    ];

                    $order = $this->orderRepository->create($data);

                    $this->orderRepository->update(['status' => 'processing'], $order->id);

                    if ($order->canInvoice()) {
                        $invoice = $this->invoiceRepository->create($this->prepareInvoiceData($order));

                        $this->orderTransactionRepository->create([
                            'transaction_id' => $response['data']['paymentDetails'][0]['transactionId'] ?? '',
                            'status' => self::PAYMENT_SUCCESS,
                            'type' => $order->payment->method,
                            'payment_method' => $order->payment->method,
                            'order_id' => $order->id,
                            'invoice_id' => $invoice->id,
                            'amount' => $order->base_grand_total,
                            'data' => json_encode($response['raw']),
                        ]);
                    }

                    Cart::deActivateCart();
                }

                session()->flash('order_id', $order->id);

                session()->flash('success', trans('phonepe::app.response.payment-success'));

                return redirect()->route('shop.checkout.onepage.success');
            });
        } catch (\Exception $e) {
            report($e);

            session()->flash('error', trans('phonepe::app.response.order-creation-failed'));

            return redirect()->route('shop.checkout.cart.index');
        }
    }

    /**
     * Handle payment cancellation.
     *
     * @return RedirectResponse
     */
    public function cancel()
    {
        return redirect()->route('shop.checkout.cart.index');
    }

    /**
     * Handle incoming webhook notifications from PhonePe, whose raw payload is logged so a payment
     * event can be traced afterwards.
     *
     * @return JsonResponse
     */
    public function webhook()
    {
        $payload = request()->all();

        try {
            $merchantOrderId = $payload['payload']['merchantOrderId'] ?? null;

            $state = strtoupper($payload['payload']['state'] ?? '');

            if (
                ! $merchantOrderId
                || ! in_array($state, ['CHECKOUT_ORDER_COMPLETED', 'COMPLETED', 'SUCCESS'], true)
            ) {
                return response()->json(['status' => 'skipped'], 200);
            }

            $response = $this->phonePe->checkPaymentStatus($merchantOrderId);

            $verifiedState = strtoupper($response['data']['state'] ?? '');

            if (! in_array($verifiedState, ['COMPLETED', 'SUCCESS'], true)) {
                return response()->json(['status' => 'payment_not_confirmed'], 200);
            }

            $cartId = $response['data']['metaInfo']['udf1'] ?? null;

            if (! $cartId) {
                return response()->json(['status' => 'cart_not_found'], 200);
            }

            return $this->withOrderLock($cartId, function () use ($cartId, $merchantOrderId, $response, $verifiedState) {
                $cart = $this->cartRepository->find($cartId);

                if (
                    ! $cart
                    || (
                        ! $cart->is_active
                        && ! $cart->is_buy_now
                    )
                ) {
                    return response()->json(['status' => 'cart_inactive'], 200);
                }

                $existingOrder = $this->orderRepository->findOneWhere(['cart_id' => $cartId]);

                if ($existingOrder) {
                    return response()->json(['status' => 'order_already_exists', 'order_id' => $existingOrder->id], 200);
                }

                Cart::setCart($cart);

                Cart::collectTotals();

                $cart = Cart::getCart();

                if (! $cart) {
                    return response()->json(['status' => 'cart_inactive'], 200);
                }

                if (! $this->paidAmountCoversCart($response, $cart)) {
                    return response()->json(['status' => 'amount_mismatch'], 200);
                }

                $data = (new OrderResource($cart))->jsonSerialize();

                $data['payment']['additional'] = [
                    'phonePe_merchant_order_id' => $merchantOrderId,
                    'phonePe_token' => $response['data']['token'] ?? '',
                    'phonePe_status' => $verifiedState,
                    'phonePe_source' => 'webhook',
                ];

                $order = $this->orderRepository->create($data);

                $this->orderRepository->update(['status' => 'processing'], $order->id);

                if ($order->canInvoice()) {
                    $invoice = $this->invoiceRepository->create($this->prepareInvoiceData($order));

                    $this->orderTransactionRepository->create([
                        'transaction_id' => $response['data']['paymentDetails'][0]['transactionId'] ?? '',
                        'status' => self::PAYMENT_SUCCESS,
                        'type' => $order->payment->method,
                        'payment_method' => $order->payment->method,
                        'order_id' => $order->id,
                        'invoice_id' => $invoice->id,
                        'amount' => $order->base_grand_total,
                        'data' => json_encode($response['raw']),
                    ]);
                }

                Cart::deActivateCart();

                return response()->json(['status' => 'order_created', 'order_id' => $order->id], 200);
            });
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'status' => 'error',
            ], 500);
        }
    }

    /**
     * Run a step that may place the order for a cart under that cart's lock, which the shopper's return and
     * PhonePe's webhook both take, so only one of them places it.
     */
    protected function withOrderLock(int|string $cartId, Closure $callback): mixed
    {
        return Cache::lock('phonepe.order.'.$cartId, 30)->block(10, $callback);
    }

    /**
     * Whether the amount PhonePe reports as paid still covers the cart being ordered.
     *
     * @param  object  $cart
     * @param  array<string, mixed>  $response
     */
    protected function paidAmountCoversCart(array $response, $cart): bool
    {
        $paid = $response['data']['amount'] ?? null;

        if ($paid === null) {
            return false;
        }

        $currency = $response['data']['currency'] ?? $cart->base_currency_code;

        return (int) $paid === (int) round($cart->base_grand_total * 100)
            && strtoupper((string) $currency) === strtoupper((string) $cart->base_currency_code);
    }

    /**
     * Prepare invoice data.
     *
     * @param  object  $order
     * @return array
     */
    protected function prepareInvoiceData($order)
    {
        $invoiceData = ['order_id' => $order->id];

        foreach ($order->items as $item) {
            $invoiceData['invoice']['items'][$item->id] = $item->qty_to_invoice;
        }

        return $invoiceData;
    }
}
