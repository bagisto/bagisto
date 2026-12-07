<!-- SEO Meta Content -->
@push('meta')
    <meta
        name="description"
        content="@lang('shop::app.checkout.onepage.index.checkout')"
    />

    <meta
        name="keywords"
        content="@lang('shop::app.checkout.onepage.index.checkout')"
    />
@endPush

<x-shop::layouts
    :has-header="false"
    :has-feature="false"
    :has-footer="false"
>
    <!-- Page Title -->
    <x-slot:title>
        @lang('shop::app.checkout.onepage.index.checkout')
    </x-slot>

    {!! view_render_event('bagisto.shop.checkout.onepage.header.before') !!}

    <!-- Page Header -->
    <div class="flex-wrap">
        <div class="flex w-full justify-between border border-b border-l-0 border-r-0 border-t-0 px-15 py-4 max-lg:px-8 max-sm:px-4">
            <div class="flex items-center gap-x-14 max-1180:gap-x-9">
                <a
                    href="{{ route('shop.home.index') }}"
                    class="flex min-h-7.5"
                    aria-label="@lang('shop::app.checkout.onepage.index.home')"
                >
                    <img
                        src="{{ core()->getCurrentChannel()->logo_url ?? bagisto_asset('images/logo.svg') }}"
                        alt="{{ core()->getCurrentChannel()->logo_alt ?: config('app.name') }}"
                        width="131"
                        height="29"
                    >
                </a>
            </div>

            @guest('customer')
                @include('shop::checkout.login')
            @endguest
        </div>
    </div>

    {!! view_render_event('bagisto.shop.checkout.onepage.header.after') !!}

    <!-- Page Content -->
    <div class="container px-15 wrap-anywhere max-lg:px-8 max-sm:px-4">

        {!! view_render_event('bagisto.shop.checkout.onepage.breadcrumbs.before') !!}

        <!-- Breadcrumbs -->
        @if ((core()->getConfigData('general.general.breadcrumbs.shop')))
            <x-shop::breadcrumbs name="checkout" />
        @endif

        {!! view_render_event('bagisto.shop.checkout.onepage.breadcrumbs.after') !!}

        <!-- Checkout Vue Component -->
        <v-checkout>
            <!-- Shimmer Effect -->
            <x-shop::shimmer.checkout.onepage />
        </v-checkout>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-checkout-template"
        >
            <template v-if="! cart">
                <!-- Shimmer Effect -->
                <x-shop::shimmer.checkout.onepage />
            </template>

            <template v-else>
                <div class="grid grid-cols-[1fr_auto] gap-8 max-lg:grid-cols-[1fr] max-md:gap-5">
                    <!-- Included Checkout Summary Blade File For Mobile view -->
                    <div class="hidden max-md:block">
                        @include('shop::checkout.onepage.summary')
                    </div>

                    <div
                        class="overflow-y-auto max-md:grid max-md:gap-4"
                        id="steps-container"
                    >
                        <!-- Included Addresses Blade File -->
                        <template v-if="['address', 'shipping', 'payment', 'review'].includes(currentStep)">
                            @include('shop::checkout.onepage.address')
                        </template>

                        <!-- Included Shipping Methods Blade File -->
                        <template v-if="cart.have_stockable_items && ['shipping', 'payment', 'review'].includes(currentStep)">
                            @include('shop::checkout.onepage.shipping')
                        </template>

                        <!-- Included Payment Methods Blade File -->
                        <template v-if="['payment', 'review'].includes(currentStep)">
                            @include('shop::checkout.onepage.payment')
                        </template>
                    </div>

                    <!-- Included Checkout Summary Blade File For Desktop view -->
                    <div class="sticky top-8 block h-max w-110.5 max-w-full max-lg:w-auto max-lg:max-w-110.5 ltr:pl-8 max-lg:ltr:pl-0 rtl:pr-8 max-lg:rtl:pr-0">
                        <div class="block max-md:hidden">
                            @include('shop::checkout.onepage.summary')
                        </div>

                        <!-- Included Order Note Blade File -->
                        @if (core()->getConfigData('sales.checkout.shopping_cart.order_note'))
                            <template v-if="canPlaceOrder">
                                @include('shop::checkout.onepage.order-note')
                            </template>
                        @endif

                        <div
                            class="flex justify-end"
                            v-if="canPlaceOrder"
                        >
                            <template v-if="(selectedPaymentMethod || cart.payment_method) == 'paypal_smart_button'">
                                {!! view_render_event('bagisto.shop.checkout.onepage.summary.paypal_smart_button.before') !!}

                                <!-- Paypal Smart Button Vue Component -->
                                <v-paypal-smart-button></v-paypal-smart-button>

                                {!! view_render_event('bagisto.shop.checkout.onepage.summary.paypal_smart_button.after') !!}
                            </template>

                            <template v-else>
                                <x-shop::button
                                    type="button"
                                    class="primary-button w-max rounded-2xl bg-navyBlue px-11 py-3 max-md:mb-4 max-md:w-full max-md:max-w-full max-md:rounded-lg max-sm:py-1.5"
                                    :title="trans('shop::app.checkout.onepage.summary.place-order')"
                                    ::disabled="isPlacingOrder"
                                    ::loading="isPlacingOrder"
                                    @click="placeOrder"
                                />
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </script>

        <script type="module">
            app.component('v-checkout', {
                template: '#v-checkout-template',

                data() {
                    return {
                        cart: null,

                        displayTax: {
                            prices: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_prices') }}",

                            subtotal: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_subtotal') }}",
                            
                            shipping: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_shipping_amount') }}",
                        },

                        isPlacingOrder: false,

                        currentStep: 'address',

                        shippingMethods: null,

                        paymentMethods: null,

                        selectedPaymentMethod: null,

                        canPlaceOrder: false,

                        orderNote: null,

                        savedOrderNote: null,

                        orderNoteRequest: null,
                    }
                },

                provide() {
                    return {
                        beforePlaceOrder: () => this.settleOrderNote(),
                    };
                },

                created() {
                    const buyNow = new URLSearchParams(window.location.search).get('buy_now');

                    if (buyNow) {
                        this.$axios.interceptors.request.use((config) => {
                            config.params = { ...(config.params || {}), buy_now: buyNow };

                            return config;
                        });
                    }
                },

                mounted() {
                    this.getCart();
                },

                methods: {
                    /**
                     * Load the cart, taking the order note from it the first time it loads.
                     */
                    getCart() {
                        this.$axios.get("{{ route('shop.checkout.onepage.summary') }}")
                            .then(response => {
                                this.cart = response.data.data;

                                if (this.orderNote === null) {
                                    this.orderNote = this.cart.order_note ?? '';

                                    this.savedOrderNote = this.orderNote;
                                }

                                this.scrollToCurrentStep();
                            })
                            .catch(error => {});
                    },

                    /**
                     * Move the checkout on to the given step.
                     */
                    stepForward(step) {
                        this.currentStep = step;

                        if (step == 'review') {
                            this.canPlaceOrder = true;

                            return;
                        }

                        this.canPlaceOrder = false;

                        if (this.currentStep == 'shipping') {
                            this.shippingMethods = null;
                        } else if (this.currentStep == 'payment') {
                            this.paymentMethods = null;
                        }
                    },

                    /**
                     * Keep the methods the processed step returned and reload the cart.
                     */
                    stepProcessed(data) {
                        if (this.currentStep == 'shipping') {
                            this.shippingMethods = data;
                        } else if (this.currentStep == 'payment') {
                            this.paymentMethods = data;
                        }

                        this.getCart();
                    },

                    /**
                     * Scroll the steps into view.
                     */
                    scrollToCurrentStep() {
                        let container = document.getElementById('steps-container');

                        if (! container) {
                            return;
                        }

                        container.scrollIntoView({
                            behavior: 'smooth',
                            block: 'end'
                        });
                    },

                    /**
                     * Remember the payment method the customer selected.
                     */
                    setSelectedPaymentMethod(method) {
                        this.selectedPaymentMethod = method;
                    },

                    /**
                     * Save the order note to the cart once it changes, queued behind any earlier save so
                     * the last note written is the one kept.
                     */
                    saveOrderNote() {
                        if (this.orderNote === this.savedOrderNote) {
                            return this.orderNoteRequest;
                        }

                        const orderNote = this.orderNote;

                        this.savedOrderNote = orderNote;

                        this.orderNoteRequest = Promise.resolve(this.orderNoteRequest)
                            .then(() => this.$axios.post("{{ route('shop.checkout.onepage.order_note.store') }}", {
                                order_note: orderNote,
                            }))
                            .catch(error => {
                                this.savedOrderNote = null;

                                if (error.response?.data?.redirect_url) {
                                    window.location.href = error.response.data.redirect_url;

                                    return;
                                }

                                this.$emitter.emit('add-flash', { type: 'error', message: error.response?.data?.message ?? error.message });
                            });

                        return this.orderNoteRequest;
                    },

                    /**
                     * Settle the order note before an order is placed, resending one that changed or failed to save. Also
                     * provided as beforePlaceOrder to a payment component that places its own order, like PayPal's.
                     */
                    settleOrderNote() {
                        return Promise.resolve(this.orderNoteRequest)
                            .then(() => this.saveOrderNote());
                    },

                    /**
                     * Place the order once the order note is settled. The PayPal smart button places its own
                     * order, settling the note through the injected beforePlaceOrder.
                     */
                    placeOrder() {
                        if ((this.selectedPaymentMethod || this.cart.payment_method) == 'paypal_smart_button') {
                            return;
                        }

                        this.isPlacingOrder = true;

                        this.settleOrderNote()
                            .then(() => this.$axios.post('{{ route('shop.checkout.onepage.orders.store') }}'))
                            .then(response => {
                                if (response.data.data.redirect) {
                                    window.location.href = response.data.data.redirect_url;
                                } else {
                                    window.location.href = '{{ route('shop.checkout.onepage.success') }}';
                                }

                                this.isPlacingOrder = false;
                            })
                            .catch(error => {
                                this.isPlacingOrder = false;

                                this.$emitter.emit('add-flash', { type: 'error', message: error.response?.data?.message ?? error.message });
                            });
                    }
                },
            });
        </script>

        <script type="module">
            window.addEventListener('pageshow', (event) => {
                if (
                    event.persisted
                    || performance.getEntriesByType('navigation')[0]?.type === 'back_forward'
                ) {
                    window.location.reload();
                }
            });
        </script>
    @endPushOnce
</x-shop::layouts>
