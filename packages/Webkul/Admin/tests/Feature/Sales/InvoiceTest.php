<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\Sales\Models\Invoice;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderTransaction;
use Webkul\Shop\Mail\Order\InvoicedNotification;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

/**
 * The markup an invoice is printed from, rendered the way the controller renders it.
 */
function invoiceMarkup(Invoice $invoice): string
{
    return view('shop::customers.account.orders.pdf', [
        'invoice' => $invoice,
        'orderCurrencyCode' => $invoice->order->order_currency_code,
    ])->render();
}

// ============================================================================
// Index
// ============================================================================

it('should return the invoices index page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.sales.invoices.index'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.sales.invoices.index.title'));
});

it('should deny guest access to the invoices index page', function (): void {
    get(route('admin.sales.invoices.index'))
        ->assertRedirect(route('admin.session.create'));
});

it('should label a refunded invoice in the invoices grid', function (): void {
    $invoice = $this->invoiceOrder($this->createOrder());

    $invoice->update(['state' => Invoice::STATUS_REFUNDED]);

    $this->loginAsAdmin();

    $records = collect(
        getJson(route('admin.sales.invoices.index', [
            'filters' => ['increment_id' => [$invoice->increment_id]],
        ]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()->json('records')
    );

    expect($records->firstWhere('id', $invoice->id)['state'])
        ->toContain(trans('admin::app.sales.invoices.index.datagrid.refunded'));
});

// ============================================================================
// Store
// ============================================================================

it('should invoice the ordered quantity, record it on the item and move the order to processing', function (): void {
    $order = $this->createOrder(items: [['product' => $this->createSimpleProduct(), 'qty_ordered' => 2, 'price' => 100]]);

    $item = $order->items->first();

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.store', $order->id), [
        'invoice' => ['items' => [$item->id => 2]],
    ])
        ->assertRedirect(route('admin.sales.orders.view', $order->id))
        ->assertSessionHas('success', trans('admin::app.sales.invoices.create.create-success'));

    $invoice = Invoice::query()->where('order_id', $order->id)->firstOrFail();

    expect($invoice)
        ->state->toBe(Invoice::STATUS_PAID)
        ->total_qty->toBe(2)
        ->and((float) $invoice->sub_total)->toBePrice(200)
        ->and((float) $invoice->grand_total)->toBePrice(200);

    $this->assertDatabaseHas('invoice_items', [
        'invoice_id' => $invoice->id,
        'order_item_id' => $item->id,
        'qty' => 2,
    ]);

    $this->assertDatabaseHas('order_items', [
        'id' => $item->id,
        'qty_invoiced' => 2,
    ]);

    $order->refresh();

    expect($order->status)->toBe(Order::STATUS_PROCESSING)
        ->and((float) $order->grand_total_invoiced)->toBePrice(200)
        ->and((float) $order->total_due)->toBePrice(0);
});

it('should keep the unit price including tax of the order item, whatever quantity is invoiced', function (int $qty): void {
    $order = $this->createOrder(items: [[
        'product' => $this->createSimpleProduct(),
        'qty_ordered' => 4,
        'price' => 100,
        'price_incl_tax' => 110,
        'base_price_incl_tax' => 110,
        'tax_percent' => 10,
        'tax_amount' => 40,
        'base_tax_amount' => 40,
    ]]);

    $invoice = $this->invoiceOrder($order, [$order->items->first()->id => $qty]);

    $invoiceItem = $invoice->items()->firstOrFail();

    expect((float) $invoiceItem->price_incl_tax)->toBePrice(110)
        ->and((float) $invoiceItem->base_price_incl_tax)->toBePrice(110)
        ->and((float) $invoiceItem->total_incl_tax)->toBePrice(110 * $qty);
})->with([1, 3, 4]);

it('should record a payment transaction when the admin asks for one with the invoice', function (): void {
    $order = $this->createOrder(['payment_method' => 'cashondelivery']);

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.store', $order->id), [
        'invoice' => ['items' => [$order->items->first()->id => 1]],
        'can_create_transaction' => '1',
    ])->assertRedirect(route('admin.sales.orders.view', $order->id));

    $this->assertDatabaseHas('order_transactions', [
        'order_id' => $order->id,
        'invoice_id' => Invoice::query()->where('order_id', $order->id)->value('id'),
    ]);
});

it('should record no payment transaction when the admin does not ask for one', function (): void {
    $order = $this->createOrder(['payment_method' => 'cashondelivery']);

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.store', $order->id), [
        'invoice' => ['items' => [$order->items->first()->id => 1]],
    ])->assertRedirect(route('admin.sales.orders.view', $order->id));

    $this->assertDatabaseMissing('order_transactions', ['order_id' => $order->id]);
});

it('should complete an order of non-stockable items as soon as it is invoiced', function (): void {
    $order = $this->createOrder(items: [['product' => $this->createVirtualProduct(), 'qty_ordered' => 1]]);

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.store', $order->id), [
        'invoice' => ['items' => [$order->items->first()->id => 1]],
    ])
        ->assertRedirect(route('admin.sales.orders.view', $order->id));

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => Order::STATUS_COMPLETED,
    ]);
});

it('should accumulate partial invoices on the order item', function (): void {
    $order = $this->createOrder(items: [['product' => $this->createSimpleProduct(), 'qty_ordered' => 3]]);

    $item = $order->items->first();

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.store', $order->id), [
        'invoice' => ['items' => [$item->id => 1]],
    ])->assertRedirect();

    postJson(route('admin.sales.invoices.store', $order->id), [
        'invoice' => ['items' => [$item->id => 2]],
    ])->assertRedirect();

    expect(Invoice::query()->where('order_id', $order->id)->count())->toBe(2);

    $this->assertDatabaseHas('order_items', [
        'id' => $item->id,
        'qty_invoiced' => 3,
    ]);
});

it('should take the shipping discount off the first of several partial invoices only', function (): void {
    $order = $this->createOrder([
        'sub_total' => 300,
        'base_sub_total' => 300,
        'shipping_amount' => 20,
        'base_shipping_amount' => 20,
        'shipping_discount_amount' => 10,
        'base_shipping_discount_amount' => 10,
        'discount_amount' => 10,
        'base_discount_amount' => 10,
        'grand_total' => 310,
        'base_grand_total' => 310,
    ], [['product' => $this->createSimpleProduct(), 'qty_ordered' => 3, 'price' => 100]]);

    $itemId = $order->items->first()->id;

    [$first, $second, $third] = collect(range(1, 3))
        ->map(fn () => $this->invoiceOrder($order->fresh(), [$itemId => 1])->fresh())
        ->all();

    expect($first->base_discount_amount)->toBePrice(10)
        ->and($first->base_grand_total)->toBePrice(110)
        ->and($second->base_discount_amount)->toBePrice(0)
        ->and($second->base_grand_total)->toBePrice(100)
        ->and($third->base_discount_amount)->toBePrice(0)
        ->and($third->base_grand_total)->toBePrice(100)
        ->and($order->refresh()->base_grand_total_invoiced)->toBePrice(310);
});

it('should refuse an invoice for more than the quantity left to invoice', function (): void {
    $order = $this->createOrder(items: [['product' => $this->createSimpleProduct(), 'qty_ordered' => 2]]);

    $this->loginAsAdmin();

    post(route('admin.sales.invoices.store', $order->id), [
        'invoice' => ['items' => [$order->items->first()->id => 3]],
    ])
        ->assertRedirect()
        ->assertSessionHas('error', trans('admin::app.sales.invoices.create.invalid-qty'));

    $this->assertDatabaseMissing('invoices', ['order_id' => $order->id]);
});

it('should refuse an invoice with no quantity at all', function (): void {
    $order = $this->createOrder();

    $this->loginAsAdmin();

    post(route('admin.sales.invoices.store', $order->id), [
        'invoice' => ['items' => [$order->items->first()->id => 0]],
    ])
        ->assertRedirect()
        ->assertSessionHas('error', trans('admin::app.sales.invoices.create.product-error'));

    $this->assertDatabaseMissing('invoices', ['order_id' => $order->id]);
});

it('should refuse to invoice an order with nothing left to invoice', function (): void {
    $order = $this->createOrder();

    $this->invoiceOrder($order);

    $this->loginAsAdmin();

    post(route('admin.sales.invoices.store', $order->id), [
        'invoice' => ['items' => [$order->items->first()->id => 1]],
    ])
        ->assertRedirect()
        ->assertSessionHas('error', trans('admin::app.sales.invoices.create.creation-error'));

    expect(Invoice::query()->where('order_id', $order->id)->count())->toBe(1);
});

it('should store an invoice and send email notification', function (): void {
    Mail::fake();

    $this->setConfig('emails.general.notifications.emails.general.notifications.new_invoice', 1);

    $order = $this->createOrder();

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.store', $order->id), [
        'invoice' => ['items' => [$order->items->first()->id => 1]],
    ])
        ->assertRedirect();

    $this->assertDatabaseHas('invoices', ['order_id' => $order->id]);

    Mail::assertQueued(InvoicedNotification::class, fn (InvoicedNotification $mail) => $mail->hasTo($order->customer_email));
});

it('should mark only the invoice it mails as emailed, leaving every other invoice as it was', function (): void {
    Mail::fake();

    $this->setConfig('emails.general.notifications.emails.general.notifications.new_invoice', 0);

    $earlier = $this->invoiceOrder($this->createOrder());

    $this->setConfig('emails.general.notifications.emails.general.notifications.new_invoice', 1);

    $order = $this->createOrder();

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.store', $order->id), [
        'invoice' => ['items' => [$order->items->first()->id => 1]],
    ])
        ->assertRedirect();

    $invoice = Invoice::query()->where('order_id', $order->id)->firstOrFail();

    expect((bool) $invoice->email_sent)->toBeTrue()
        ->and((bool) $earlier->fresh()->email_sent)->toBeFalse();
});

it('should fail validation when invoice items are missing on store', function (): void {
    $order = $this->createOrder();

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.store', $order->id))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('invoice.items');
});

it('should fail validation when invoice item quantity is not numeric', function (): void {
    $order = $this->createOrder();

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.store', $order->id), [
        'invoice' => ['items' => [$order->items->first()->id => 'invalid']],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('invoice.items.'.$order->items->first()->id);
});

// ============================================================================
// View
// ============================================================================

it('should return the invoice view page', function (): void {
    $order = $this->createOrder();

    $invoice = $this->invoiceOrder($order);

    $this->loginAsAdmin();

    get(route('admin.sales.invoices.view', $invoice->id))
        ->assertOk()
        ->assertSeeText(trans('admin::app.sales.invoices.view.title', ['invoice_id' => $invoice->increment_id]))
        ->assertSeeText($order->customer_email);
});

it('should show the invoice status in the admin language', function (): void {
    $invoice = $this->invoiceOrder($this->createOrder());

    $invoice->update(['state' => Invoice::STATUS_PENDING_PAYMENT]);

    $this->loginAsAdmin();

    app()->setLocale('fr');

    $content = get(route('admin.sales.invoices.view', $invoice->id))->assertOk()->getContent();

    expect(Str::betweenFirst($content, '<!-- Invoice Status -->', '</p>'))
        ->toContain(trans('admin::app.sales.invoices.view.pending-payment'))
        ->not->toContain('Pending Payment');
});

// ============================================================================
// Print
// ============================================================================

it('should download the invoice as a pdf', function (): void {
    $invoice = $this->invoiceOrder($this->createOrder());

    $this->loginAsAdmin();

    get(route('admin.sales.invoices.print', $invoice->id))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertDownload('invoice-'.$invoice->created_at->format('d-m-Y').'.pdf');
});

it('should show the saved logo on the invoice, whatever size it was saved at', function (): void {
    $logo = UploadedFile::fake()->image('logo.png', 3000, 2000)->get();

    Storage::disk(config('filesystems.default'))->put('configurations/logo.png', $logo);

    $this->setConfig('sales.invoice_settings.pdf_print_outs.logo', 'configurations/logo.png');

    expect(invoiceMarkup($this->invoiceOrder($this->createOrder())))
        ->toContain(base64_encode($logo));
});

it('should fall back to the default logo when the store has saved none', function (): void {
    expect(invoiceMarkup($this->invoiceOrder($this->createOrder())))
        ->toContain('data:image/png;base64,iVBORw0KGgo');
});

it('should fall back to the default logo when the saved one is no longer on disk', function (): void {
    $this->setConfig('sales.invoice_settings.pdf_print_outs.logo', 'configurations/deleted.png');

    expect(invoiceMarkup($this->invoiceOrder($this->createOrder())))
        ->toContain('data:image/png;base64,iVBORw0KGgo');
});

// ============================================================================
// Duplicate Email
// ============================================================================

it('should send a duplicate invoice to the given email address', function (): void {
    Event::fake();

    $invoice = $this->invoiceOrder($this->createOrder());

    $this->loginAsAdmin();

    post(route('admin.sales.invoices.send_duplicate_email', $invoice->id), [
        'email' => $email = fake()->safeEmail(),
    ])
        ->assertRedirect(route('admin.sales.invoices.view', $invoice->id))
        ->assertSessionHas('success', trans('admin::app.sales.invoices.view.invoice-sent'));

    Event::assertDispatched(
        'sales.invoice.send_duplicate_email',
        fn ($event, array $payload): bool => $payload['invoice']->is($invoice) && $payload['duplicate_invoice_email'] === $email
    );
});

it('should fail validation when the duplicate invoice email is invalid', function (): void {
    $invoice = $this->invoiceOrder($this->createOrder());

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.send_duplicate_email', $invoice->id), [
        'email' => 'not-an-email',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('email');
});

// ============================================================================
// Mass Update
// ============================================================================

it('should deny a low-privilege admin from mass updating invoice state', function (): void {
    $invoice = $this->invoiceOrder($this->createOrder(), state: Invoice::STATUS_PENDING);

    $this->loginAsAdminWithPermissions(['dashboard']);

    postJson(route('admin.sales.invoices.mass_update.state'), [
        'indices' => [$invoice->id],
        'value' => Invoice::STATUS_PAID,
    ])
        ->assertUnauthorized();

    $this->assertDatabaseHas('invoices', [
        'id' => $invoice->id,
        'state' => Invoice::STATUS_PENDING,
    ]);
});

it('should allow an authorized admin to mass update invoice state', function (): void {
    $invoice = $this->invoiceOrder($this->createOrder(), state: Invoice::STATUS_PENDING);

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.mass_update.state'), [
        'indices' => [$invoice->id],
        'value' => Invoice::STATUS_PAID,
    ])
        ->assertOk()
        ->assertJsonPath('message', trans('admin::app.sales.invoices.index.datagrid.mass-update-success'));

    $this->assertDatabaseHas('invoices', [
        'id' => $invoice->id,
        'state' => Invoice::STATUS_PAID,
    ]);
});

it('should refuse to move an invoice paid through its transactions back to pending', function (): void {
    $invoice = $this->invoiceOrder($this->createOrder(), state: Invoice::STATUS_PAID);

    OrderTransaction::query()->create([
        'transaction_id' => Str::random(40),
        'type' => 'moneytransfer',
        'payment_method' => 'moneytransfer',
        'invoice_id' => $invoice->id,
        'order_id' => $invoice->order_id,
        'amount' => $invoice->base_grand_total,
        'status' => 'paid',
    ]);

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.mass_update.state'), [
        'indices' => [$invoice->id],
        'value' => Invoice::STATUS_PENDING,
    ])
        ->assertUnprocessable()
        ->assertJsonPath('message', trans('admin::app.sales.invoices.index.datagrid.mass-update-settled', [
            'invoices' => '#'.$invoice->increment_id,
        ]));

    $this->assertDatabaseHas('invoices', [
        'id' => $invoice->id,
        'state' => Invoice::STATUS_PAID,
    ]);
});

it('should refuse to move an invoice whose transaction was recorded in the order currency', function (): void {
    $invoice = $this->invoiceOrder($this->createOrder(), state: Invoice::STATUS_PAID);

    $invoice->update(['grand_total' => $invoice->base_grand_total / 80]);

    OrderTransaction::query()->create([
        'transaction_id' => Str::random(40),
        'type' => 'moneytransfer',
        'payment_method' => 'moneytransfer',
        'invoice_id' => $invoice->id,
        'order_id' => $invoice->order_id,
        'amount' => $invoice->grand_total,
        'status' => 'paid',
    ]);

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.mass_update.state'), [
        'indices' => [$invoice->id],
        'value' => Invoice::STATUS_PENDING,
    ])
        ->assertUnprocessable();

    $this->assertDatabaseHas('invoices', [
        'id' => $invoice->id,
        'state' => Invoice::STATUS_PAID,
    ]);
});

it('should refuse to change the status of a refunded invoice', function (): void {
    $invoice = $this->invoiceOrder($this->createOrder(), state: Invoice::STATUS_REFUNDED);

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.mass_update.state'), [
        'indices' => [$invoice->id],
        'value' => Invoice::STATUS_PAID,
    ])
        ->assertUnprocessable();

    $this->assertDatabaseHas('invoices', [
        'id' => $invoice->id,
        'state' => Invoice::STATUS_REFUNDED,
    ]);
});

it('should let an invoice marked paid by hand go back to pending', function (): void {
    $invoice = $this->invoiceOrder($this->createOrder(), state: Invoice::STATUS_PAID);

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.mass_update.state'), [
        'indices' => [$invoice->id],
        'value' => Invoice::STATUS_PENDING,
    ])
        ->assertOk();

    $this->assertDatabaseHas('invoices', [
        'id' => $invoice->id,
        'state' => Invoice::STATUS_PENDING,
    ]);
});

it('should fail validation when mass updating invoice state to an invalid value', function (): void {
    $invoice = $this->invoiceOrder($this->createOrder(), state: Invoice::STATUS_PENDING);

    $this->loginAsAdmin();

    postJson(route('admin.sales.invoices.mass_update.state'), [
        'indices' => [$invoice->id],
        'value' => 'hacked',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('value');

    $this->assertDatabaseHas('invoices', [
        'id' => $invoice->id,
        'state' => Invoice::STATUS_PENDING,
    ]);
});
