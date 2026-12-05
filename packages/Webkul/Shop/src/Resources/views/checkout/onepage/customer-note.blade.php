{!! view_render_event('bagisto.shop.checkout.onepage.customer_note.before') !!}

<!-- Order Note -->
<div class="mb-8 max-md:mb-4">
    <x-shop::form.control-group.label for="customer_note">
        @lang('shop::app.checkout.onepage.customer-note.title')
    </x-shop::form.control-group.label>

    <textarea
        id="customer_note"
        name="customer_note"
        rows="3"
        maxlength="{{ \Webkul\Checkout\Cart::CUSTOMER_NOTE_MAX_LENGTH }}"
        placeholder="{{ trans('shop::app.checkout.onepage.customer-note.placeholder') }}"
        class="w-full rounded-lg border px-5 py-3 text-base font-normal text-gray-600 transition-all hover:border-gray-400 focus:border-gray-400 max-sm:text-sm"
        v-model="customerNote"
        @change="saveCustomerNote"
    ></textarea>
</div>

{!! view_render_event('bagisto.shop.checkout.onepage.customer_note.after') !!}
