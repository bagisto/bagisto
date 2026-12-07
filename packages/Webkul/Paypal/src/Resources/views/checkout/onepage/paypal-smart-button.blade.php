@if (
    request()->routeIs('shop.checkout.onepage.index')
    && (bool) core()->getConfigData('sales.payment_methods.paypal_smart_button.active')
)
    @php
        $clientId = core()->getConfigData('sales.payment_methods.paypal_smart_button.client_id');

        $acceptedCurrency = core()->getConfigData('sales.payment_methods.paypal_smart_button.accepted_currencies');

        $currentCurrency = core()->getCurrentCurrencyCode();

        $acceptedCurrenciesArray = array_map('trim', explode(',', $acceptedCurrency));

        $currencyToUse = in_array($currentCurrency, $acceptedCurrenciesArray)
            ? $currentCurrency
            : $acceptedCurrenciesArray[0];
    @endphp

    @pushOnce('scripts')
        <script
            src="https://www.paypal.com/sdk/js?client-id={{ $clientId }}&currency={{ $currencyToUse }}"
            data-partner-attribution-id="Bagisto_Cart"
        >
        </script>

        <script
            type="text/x-template"
            id="v-paypal-smart-button-template"
        >
            <div class="w-full paypal-button-container"></div>
        </script>

        <script type="module">
            app.component('v-paypal-smart-button', {
                template: '#v-paypal-smart-button-template',

                inject: {
                    beforePlaceOrder: {
                        default: () => () => Promise.resolve(),
                    },
                },

                mounted() {
                    this.register();
                },

                methods: {
                    /**
                     * Render the PayPal buttons, or flash an error when the PayPal script did not load.
                     */
                    register() {
                        if (typeof paypal == 'undefined') {
                            this.$emitter.emit('add-flash', { type: 'error', message: '@lang('paypal::app.errors.invalid-configs')' });

                            return;
                        }

                        paypal.Buttons(this.getOptions()).render('.paypal-button-container');
                    },

                    /**
                     * Build the PayPal button options, which create the PayPal order and capture it once approved.
                     */
                    getOptions() {
                        let options = {
                            style: {
                                layout: 'vertical',
                                shape: 'rect',
                            },

                            authorizationFailed: false,

                            enableStandardCardFields: false,

                            alertBox: (message) => {
                                this.$emitter.emit('add-flash', { type: 'error', message: message });
                            },

                            createOrder: (data, actions) => {
                                return this.$axios.get("{{ route('paypal.smart_button.create_order') }}")
                                    .then(response => response.data.result)
                                    .then(order => order.id)
                                    .catch(error => {
                                        if (error.response.data.error === 'invalid_client') {
                                            options.authorizationFailed = true;

                                            options.alertBox('@lang('paypal::app.errors.invalid-configs')');
                                        } else if (error.response.data.message) {
                                            options.authorizationFailed = true;

                                            options.alertBox(error.response.data.message);
                                        }

                                        return error;
                                    });
                            },

                            onApprove: (data, actions) => {
                                return this.beforePlaceOrder()
                                    .then(() => this.$axios.post("{{ route('paypal.smart_button.capture_order') }}", {
                                        _token: "{{ csrf_token() }}",
                                        orderData: data
                                    }))
                                    .then(response => {
                                        if (response.data.success) {
                                            if (response.data.redirect_url) {
                                                window.location.href = response.data.redirect_url;
                                            } else {
                                                window.location.href = "{{ route('shop.checkout.onepage.success') }}";
                                            }
                                        }
                                    })
                                    .catch(error => window.location.href = "{{ route('shop.checkout.cart.index') }}");
                            },

                            onError: (error) => {
                                if (! options.authorizationFailed) {
                                    options.alertBox('@lang('paypal::app.errors.something-went-wrong')');
                                }
                            },
                        };

                        return options;
                    },
                },
            });
        </script>
    @endPushOnce
@endif
