{!! view_render_event('bagisto.shop.checkout.onepage.order_note.before') !!}

<!-- Order Note -->
<div class="mb-8 max-md:mb-4">
    <x-shop::form.control-group.label for="order_note">
        @lang('shop::app.checkout.onepage.order-note.title')
    </x-shop::form.control-group.label>

    <textarea
        id="order_note"
        name="order_note"
        rows="3"
        maxlength="{{ \Webkul\Checkout\Cart::ORDER_NOTE_MAX_LENGTH }}"
        placeholder="{{ trans('shop::app.checkout.onepage.order-note.placeholder') }}"
        class="w-full rounded-lg border px-5 py-3 text-base font-normal text-gray-600 transition-all hover:border-gray-400 focus:border-gray-400 max-sm:text-sm"
        v-model="orderNote"
        @change="saveOrderNote"
    ></textarea>
</div>

{!! view_render_event('bagisto.shop.checkout.onepage.order_note.after') !!}
