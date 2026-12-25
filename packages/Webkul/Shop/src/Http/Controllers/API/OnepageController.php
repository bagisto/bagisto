<?php

namespace Webkul\Shop\Http\Controllers\API;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Webkul\CartRule\Exceptions\CouponUsageLimitExceededException;
use Webkul\Checkout\Cart as BaseCart;
use Webkul\Checkout\Contracts\Cart as CartContract;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Payment\Facades\Payment;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Exceptions\InsufficientInventoryException;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Transformers\OrderResource;
use Webkul\Shipping\Facades\Shipping;
use Webkul\Shop\Http\Requests\CartAddressRequest;
use Webkul\Shop\Http\Resources\CartResource;

class OnepageController extends APIController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected OrderRepository $orderRepository,
        protected CustomerRepository $customerRepository,
        protected ?CartRepository $cartRepository = null,
    ) {
        $this->cartRepository ??= app(CartRepository::class);
    }

    /**
     * Return cart summary.
     */
    public function summary(): JsonResource
    {
        $cart = Cart::getCart();

        return new CartResource($cart);
    }

    /**
     * Store address.
     */
    public function storeAddress(CartAddressRequest $cartAddressRequest): JsonResource
    {
        $params = $cartAddressRequest->all();

        if (Cart::requiresSignInToCheckout()) {
            return $this->redirectToSignIn();
        }

        if (Cart::hasError()) {
            return new JsonResource([
                'redirect' => true,
                'redirect_url' => route('shop.checkout.cart.index'),
            ]);
        }

        Cart::saveAddresses($params);

        Cart::collectTotals();

        if (Cart::getCart()?->haveStockableItems()) {
            if (! $rates = Shipping::collectRates()) {
                return new JsonResource([
                    'redirect' => true,
                    'redirect_url' => route('shop.checkout.cart.index'),
                ]);
            }

            return new JsonResource([
                'redirect' => false,
                'data' => $rates,
            ]);
        }

        return new JsonResource([
            'redirect' => false,
            'data' => Payment::getSupportedPaymentMethods(),
        ]);
    }

    /**
     * Store shipping method.
     *
     * @return JsonResponse
     */
    public function storeShippingMethod()
    {
        $validatedData = $this->validate(request(), [
            'shipping_method' => 'required',
        ]);

        if (
            Cart::hasError()
            || ! $validatedData['shipping_method']
            || ! Cart::saveShippingMethod($validatedData['shipping_method'])
        ) {
            return response()->json([
                'redirect_url' => route('shop.checkout.cart.index'),
            ], Response::HTTP_FORBIDDEN);
        }

        Cart::collectTotals();

        return response()->json(Payment::getSupportedPaymentMethods());
    }

    /**
     * Store payment method.
     *
     * @return array|JsonResponse
     */
    public function storePaymentMethod()
    {
        $validatedData = $this->validate(request(), [
            'payment' => 'required',
        ]);

        if (
            Cart::hasError()
            || ! $validatedData['payment']
            || ! $this->isPaymentMethodAvailable($validatedData['payment']['method'] ?? null)
            || ! Cart::savePaymentMethod($validatedData['payment'])
        ) {
            return response()->json([
                'redirect_url' => route('shop.checkout.cart.index'),
            ], Response::HTTP_FORBIDDEN);
        }

        Cart::collectTotals();

        $cart = Cart::getCart();

        return [
            'cart' => new CartResource($cart),
        ];
    }

    /**
     * Store the note the customer leaves for the order on the cart, which every payment method
     * places the order from.
     */
    public function storeOrderNote(): JsonResource|JsonResponse
    {
        if (! core()->getConfigData('sales.checkout.shopping_cart.order_note')) {
            abort(Response::HTTP_FORBIDDEN, trans('shop::app.errors.403.title'));
        }

        $validatedData = $this->validate(request(), [
            'order_note' => 'present|nullable|string|max:'.BaseCart::ORDER_NOTE_MAX_LENGTH,
        ]);

        if (
            Cart::hasError()
            || ! Cart::saveOrderNote($validatedData['order_note'])
        ) {
            return response()->json([
                'redirect_url' => route('shop.checkout.cart.index'),
            ], Response::HTTP_FORBIDDEN);
        }

        return new JsonResource([
            'order_note' => Cart::getCart()->order_note,
        ]);
    }

    /**
     * Store order.
     */
    public function storeOrder()
    {
        if (Cart::hasError()) {
            return $this->repeatedSubmissionResponse() ?? new JsonResource([
                'redirect' => true,
                'redirect_url' => route('shop.checkout.cart.index'),
            ]);
        }

        if (Cart::requiresSignInToCheckout()) {
            return $this->redirectToSignIn();
        }

        Cart::collectTotals();

        try {
            $this->validateOrder();
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }

        $cart = Cart::getCart();

        if (
            $cart->is_buy_now
            && ($order = $this->orderPlacedFor($cart))
        ) {
            return $this->orderPlacedResponse($order);
        }

        if ($redirectUrl = Payment::getRedirectUrl($cart)) {
            return new JsonResource([
                'redirect' => true,
                'redirect_url' => $this->withBuyNow($redirectUrl, $cart),
            ]);
        }

        return Cache::lock('checkout.order.'.$cart->id, 30)->block(10, fn (): JsonResource => $this->placeOrderForCart($cart));
    }

    /**
     * Validate order before creation.
     *
     * @return void|\Exception
     */
    public function validateOrder()
    {
        $cart = Cart::getCart();

        $minimumOrderAmount = core()->getConfigData('sales.order_settings.minimum_order.minimum_order_amount') ?: 0;

        if (
            auth()->guard('customer')->check()
            && auth()->guard('customer')->user()->is_suspended
        ) {
            throw new \Exception(trans('shop::app.checkout.cart.suspended-account-message'));
        }

        if (
            auth()->guard('customer')->user()
            && ! auth()->guard('customer')->user()->status
        ) {
            throw new \Exception(trans('shop::app.checkout.cart.inactive-account-message'));
        }

        if (! Cart::haveMinimumOrderAmount()) {
            throw new \Exception(trans('shop::app.checkout.cart.minimum-order-message', ['amount' => core()->currency($minimumOrderAmount)]));
        }

        if (
            $cart->haveStockableItems()
            && ! $cart->shipping_address
        ) {
            throw new \Exception(trans('shop::app.checkout.onepage.address.check-shipping-address'));
        }

        if (! $cart->billing_address) {
            throw new \Exception(trans('shop::app.checkout.onepage.address.check-billing-address'));
        }

        if (
            $cart->haveStockableItems()
            && ! $cart->selected_shipping_rate
        ) {
            throw new \Exception(trans('shop::app.checkout.cart.specify-shipping-method'));
        }

        if (! $cart->payment) {
            throw new \Exception(trans('shop::app.checkout.cart.specify-payment-method'));
        }

        if ($cart->payment->method === 'paypal_smart_button') {
            throw new \Exception(trans('shop::app.checkout.cart.specify-payment-method'));
        }

        if (! $this->isPaymentMethodAvailable($cart->payment->method)) {
            throw new \Exception(trans('shop::app.checkout.cart.specify-payment-method'));
        }
    }

    /**
     * Place the order for a cart paid offline, once, answering a submission that waited on the cart's lock with
     * the order placed meanwhile, and one the stock or a booking can no longer cover with the cart.
     */
    protected function placeOrderForCart(CartContract $cart): JsonResource
    {
        if (($order = $this->orderPlacedFor($cart)) instanceof OrderContract) {
            return $this->orderPlacedResponse($order);
        }

        $data = (new OrderResource($cart))->jsonSerialize();

        try {
            $order = $this->orderRepository->create($data);
        } catch (CouponUsageLimitExceededException) {
            cart()->removeCouponCode();

            Cart::collectTotals();

            return new JsonResource([
                'redirect' => false,
                'message' => trans('shop::app.checkout.coupon.usage-limit-exceeded'),
            ]);
        } catch (InsufficientInventoryException) {
            return new JsonResource([
                'redirect' => true,
                'redirect_url' => route('shop.checkout.cart.index'),
            ]);
        }

        Cart::deActivateCart();

        return $this->orderPlacedResponse($order);
    }

    /**
     * The order already placed for a cart: a buy now cart's order, or a basket's once placing it has
     * deactivated the basket, since an active basket can still carry an abandoned gateway payment's order.
     */
    protected function orderPlacedFor(CartContract $cart): ?OrderContract
    {
        $order = $this->orderRepository->findOneWhere(['cart_id' => $cart->id]);

        if (
            ! $order
            || $cart->is_buy_now
        ) {
            return $order;
        }

        return $this->cartRepository->find($cart->id)?->is_active ? null : $order;
    }

    /**
     * The success page for a submission repeated just after its order was placed, which finds no cart left but
     * the order's id still flashed for that page, and keeps it there.
     */
    protected function repeatedSubmissionResponse(): ?JsonResource
    {
        if (! session()->has('order_id')) {
            return null;
        }

        session()->keep(['order_id']);

        return new JsonResource([
            'redirect' => true,
            'redirect_url' => route('shop.checkout.onepage.success'),
        ]);
    }

    /**
     * Send the shopper to the success page for the order placed.
     */
    protected function orderPlacedResponse(OrderContract $order): JsonResource
    {
        session()->flash('order_id', $order->id);

        return new JsonResource([
            'redirect' => true,
            'redirect_url' => route('shop.checkout.onepage.success'),
        ]);
    }

    /**
     * Carry the buy now cart id onto a gateway redirect url, so the gateway's own redirect leg
     * acts on that isolated cart rather than the shopper's basket.
     */
    protected function withBuyNow(string $url, $cart): string
    {
        if (! $cart->is_buy_now) {
            return $url;
        }

        return $url.(str_contains($url, '?') ? '&' : '?').'buy_now='.urlencode(Cart::buyNowToken($cart->id));
    }

    /**
     * Whether the given payment method is available for the current cart, evaluated server-side
     * against the cart contents so a crafted request cannot bypass the front-end filtering.
     */
    protected function isPaymentMethodAvailable(?string $method): bool
    {
        if (! $method) {
            return false;
        }

        return collect(Payment::getSupportedPaymentMethods()['payment_methods'] ?? [])
            ->contains('method', $method);
    }

    /**
     * Send a guest to sign in, holding on to the checkout they were sent away from — the buy now token
     * included — so signing in brings them back to the same cart.
     */
    protected function redirectToSignIn(): JsonResource
    {
        session()->put('shop.url.intended', route('shop.checkout.onepage.index', request()->only('buy_now')));

        return new JsonResource([
            'redirect' => true,
            'redirect_url' => route('shop.customer.session.index'),
        ]);
    }
}
