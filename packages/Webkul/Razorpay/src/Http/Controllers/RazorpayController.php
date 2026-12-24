<?php

namespace Webkul\Razorpay\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Razorpay\Payment\RazorpayPayment;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Models\Invoice;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\OrderTransactionRepository;
use Webkul\Sales\Transformers\OrderResource;

class RazorpayController extends Controller
{
    /**
     * Payment captured constant.
     */
    public const PAYMENT_CAPTURED = 'captured';

    /**
     * The Razorpay payment states that count as money taken.
     */
    private const array PAID_STATUSES = ['captured', 'authorized'];

    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected RazorpayPayment $razorpayPayment,
        protected OrderRepository $orderRepository,
        protected OrderTransactionRepository $orderTransactionRepository,
        protected InvoiceRepository $invoiceRepository,
        protected ?CartRepository $cartRepository = null,
    ) {
        $this->cartRepository ??= app(CartRepository::class);
    }

    /**
     * Show the Razorpay checkout for the cart, or send the shopper back when it cannot start.
     */
    public function redirect(): RedirectResponse|View
    {
        if (! $this->razorpayPayment->hasValidCredentials()) {
            session()->flash('error', trans('razorpay::app.response.something-went-wrong'));

            return redirect()->back();
        }

        try {
            $cart = Cart::getCart();

            if (
                $cart
                && Cart::requiresSignInToCheckout()
            ) {
                return redirect()->route('shop.checkout.onepage.index', request()->only('buy_now'));
            }

            $currency = strtoupper($cart->base_currency_code ?? core()->getBaseCurrencyCode());

            if (! $this->razorpayPayment->isCurrencySupported($currency)) {
                session()->flash('error', trans('razorpay::app.response.supported-currency-error', [
                    'currency' => $currency,
                    'supportedCurrencies' => implode(', ', $this->razorpayPayment->getSupportedCurrencies()),
                ]));

                return redirect()->back();
            }

            $razorpayOrder = $this->razorpayPayment->createOrder($cart);

            $payment = $this->razorpayPayment->preparePaymentData($cart, $razorpayOrder);

            $buyNow = $cart->is_buy_now ? Cart::buyNowToken($cart->id) : null;

            return view('razorpay::drop-in-ui', compact('payment', 'buyNow'));
        } catch (\Throwable $e) {
            report($e);

            session()->flash('error', trans('razorpay::app.response.something-went-wrong'));

            return redirect()->back();
        }
    }

    /**
     * Place the order for the payment the shopper's browser brings back from the Razorpay checkout.
     * The cart comes from the Razorpay order rather than the session, which an in-app browser may have lost.
     */
    public function paymentSuccess(Request $request): RedirectResponse
    {
        if (! $this->razorpayPayment->hasValidCredentials()) {
            session()->flash('error', trans('razorpay::app.response.something-went-wrong'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $razorpayOrderId = $request->input('razorpay_order_id');

        if (! $razorpayOrderId) {
            session()->flash('error', trans('razorpay::app.response.something-went-wrong'));

            return redirect()->route('shop.checkout.cart.index');
        }

        if ($request->has('error')) {
            return $this->handlePaymentError($request);
        }

        $razorpayPaymentId = $request->input('razorpay_payment_id');

        $signature = $request->input('razorpay_signature');

        if (! $this->razorpayPayment->verifySignature($razorpayOrderId, $razorpayPaymentId, $signature)) {
            session()->flash('error', trans('razorpay::app.response.something-went-wrong'));

            return redirect()->route('shop.checkout.cart.index');
        }

        try {
            $order = $this->placeOrder($razorpayOrderId, $razorpayPaymentId, $signature);
        } catch (\Throwable $e) {
            report($e);

            $order = null;
        }

        if (! $order instanceof OrderContract) {
            session()->flash('error', trans('razorpay::app.response.something-went-wrong'));

            return redirect()->route('shop.checkout.cart.index');
        }

        session()->flash('order_id', $order->id);

        return redirect()->route('shop.checkout.onepage.success');
    }

    /**
     * Payment fail.
     */
    public function paymentFail(): RedirectResponse
    {
        session()->flash('error', trans('razorpay::app.response.payment.cancelled'));

        return redirect()->route('shop.checkout.cart.index');
    }

    /**
     * Place the order for a Razorpay order.paid webhook, so a payment is settled even when the shopper's
     * browser never comes back to the store.
     */
    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();

        if (! $this->razorpayPayment->verifyWebhookSignature($payload, $request->header('X-Razorpay-Signature'))) {
            return response()->json(['status' => 'invalid_signature'], 400);
        }

        $event = json_decode($payload, true);

        $razorpayOrderId = data_get($event, 'payload.order.entity.id');

        $razorpayPaymentId = data_get($event, 'payload.payment.entity.id');

        if (
            data_get($event, 'event') !== 'order.paid'
            || ! is_string($razorpayOrderId)
            || ! is_string($razorpayPaymentId)
        ) {
            return response()->json(['status' => 'ignored']);
        }

        try {
            $status = $this->placeOrder($razorpayOrderId, $razorpayPaymentId) instanceof OrderContract ? 'order_placed' : 'order_not_placed';
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['status' => 'error'], 500);
        }

        return response()->json(['status' => $status]);
    }

    /**
     * Whether the request's Razorpay payment settles the cart.
     *
     * @deprecated Use paymentSettlesCart().
     */
    protected function paymentCoversCart(Request $request, $cart): bool
    {
        return $this->paymentSettlesCart($request->input('razorpay_payment_id'), $request->input('razorpay_order_id'), $cart);
    }

    /**
     * Whether Razorpay holds a payment, no order has used yet, for a Razorpay order made for this cart's current amount.
     * The payment may exceed that amount by a convenience fee Razorpay charges the shopper on top.
     */
    protected function paymentSettlesCart(?string $paymentId, ?string $razorpayOrderId, $cart): bool
    {
        if (
            ! $paymentId
            || $this->orderTransactionRepository->findWhere(['transaction_id' => $paymentId])->isNotEmpty()
        ) {
            return false;
        }

        $payment = $this->razorpayPayment->fetchPayment($paymentId);

        if (
            ! $payment
            || $payment['order_id'] !== $razorpayOrderId
            || ! in_array($payment['status'], self::PAID_STATUSES, true)
        ) {
            return false;
        }

        $currency = strtoupper($cart->base_currency_code ?? core()->getBaseCurrencyCode());

        if (strtoupper((string) $payment['currency']) !== $currency) {
            return false;
        }

        return $this->razorpayOrderMatchesCart($payment['order_id'], $cart, $currency)
            && $payment['amount'] >= $this->razorpayPayment->getAmountInSubunits($cart);
    }

    /**
     * Whether the Razorpay order was created for this cart, in its currency and for its current amount.
     */
    protected function razorpayOrderMatchesCart(string $razorpayOrderId, $cart, string $currency): bool
    {
        $razorpayOrder = $this->razorpayPayment->fetchOrder($razorpayOrderId);

        return $razorpayOrder !== null
            && (string) $razorpayOrder['cart_id'] === (string) $cart->id
            && strtoupper((string) $razorpayOrder['currency']) === $currency
            && $razorpayOrder['amount'] === $this->razorpayPayment->getAmountInSubunits($cart);
    }

    /**
     * Send the shopper back to the cart with the store's own error, never text from the request, which anyone
     * could put in a link to show their words as the store's message.
     */
    protected function handlePaymentError(Request $request): RedirectResponse
    {
        session()->flash('error', trans('razorpay::app.response.something-went-wrong'));

        return redirect()->route('shop.checkout.cart.index');
    }

    /**
     * Place the order for the request's payment on the given cart, and take the shopper to the success page.
     *
     * @deprecated Use placeOrder().
     */
    protected function handlePaymentSuccess(Request $request, $cart): RedirectResponse
    {
        try {
            $order = $this->storeOrder(
                $cart,
                (string) $request->input('razorpay_order_id'),
                (string) $request->input('razorpay_payment_id'),
                $request->input('razorpay_signature')
            );

            session()->flash('order_id', $order->id);

            return redirect()->route('shop.checkout.onepage.success');
        } catch (\Throwable $e) {
            report($e);

            session()->flash('error', trans('razorpay::app.response.something-went-wrong'));

            return redirect()->route('shop.checkout.cart.index');
        }
    }

    /**
     * Place the order a Razorpay payment pays for, once, whichever of the shopper's browser and the webhook
     * reports it first. Returns the order the payment already placed, or null when it cannot settle the cart.
     */
    protected function placeOrder(string $razorpayOrderId, string $razorpayPaymentId, ?string $signature = null): ?OrderContract
    {
        $cartId = (int) ($this->razorpayPayment->fetchOrder($razorpayOrderId)['cart_id'] ?? 0);

        if (! $cartId) {
            return null;
        }

        return Cache::lock('razorpay.order.'.$cartId, 30)->block(10, function () use ($cartId, $razorpayOrderId, $razorpayPaymentId, $signature) {
            if ($transaction = $this->orderTransactionRepository->findOneWhere(['transaction_id' => $razorpayPaymentId])) {
                $order = $this->orderRepository->find($transaction->order_id);

                return (int) $order?->cart_id === $cartId ? $order : null;
            }

            if ($this->orderRepository->findOneWhere(['cart_id' => $cartId])) {
                return null;
            }

            $cart = $this->cartRepository->find($cartId);

            if (
                ! $cart
                || (
                    ! $cart->is_active
                    && ! $cart->is_buy_now
                )
            ) {
                return null;
            }

            Cart::setCart($cart);

            core()->setCurrentCurrency($cart->cart_currency_code);

            Cart::collectTotals();

            $cart = Cart::getCart();

            if (
                ! $cart
                || Cart::hasError()
                || ! $this->paymentSettlesCart($razorpayPaymentId, $razorpayOrderId, $cart)
            ) {
                return null;
            }

            return $this->storeOrder($cart, $razorpayOrderId, $razorpayPaymentId, $signature);
        });
    }

    /**
     * Create the paid order for the cart, with its invoice and the Razorpay transaction, and close the cart.
     */
    protected function storeOrder($cart, string $razorpayOrderId, string $razorpayPaymentId, ?string $signature = null): OrderContract
    {
        $orderData = (new OrderResource($cart))->jsonSerialize();

        $orderData['payment']['additional'] = [
            'status' => Invoice::STATUS_PAID,
            'razorpay_order_id' => $razorpayOrderId,
            'razorpay_payment_id' => $razorpayPaymentId,
        ];

        $order = $this->orderRepository->create($orderData);

        $this->orderRepository->update(['status' => Order::STATUS_PROCESSING], $order->id);

        $invoice = $this->invoiceRepository->create($this->prepareInvoiceData($order->id));

        $this->orderTransactionRepository->create([
            'transaction_id' => $razorpayPaymentId,
            'status' => self::PAYMENT_CAPTURED,
            'type' => $order->payment->method,
            'payment_method' => $order->payment->method,
            'order_id' => $order->id,
            'invoice_id' => $invoice->id,
            'amount' => $orderData['base_grand_total'] ?? 0,
            'data' => json_encode([
                'razorpay_order_id' => $razorpayOrderId,
                'razorpay_payment_id' => $razorpayPaymentId,
                'razorpay_signature' => $signature,
            ]),
        ]);

        Cart::deActivateCart();

        return $order;
    }

    /**
     * Prepares invoice data.
     */
    protected function prepareInvoiceData(?int $orderId = null): array
    {
        try {
            $order = $orderId
                ? $this->orderRepository->findOrFail($orderId)
                : $this->orderRepository->orderBy('created_at', 'desc')->first();

            if (! $order) {
                return [];
            }

            $invoiceItems = [];

            foreach ($order->items as $item) {
                if ($item->qty_to_invoice > 0) {
                    $invoiceItems[$item->id] = $item->qty_to_invoice;
                }
            }

            if ($invoiceItems === []) {
                return [];
            }

            return [
                'order_id' => $order->id,
                'invoice' => [
                    'items' => $invoiceItems,
                ],
            ];
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }
}
