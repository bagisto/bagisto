# UPGRADE Guide

> [!NOTE]
> We aim to keep modules working across every release, but 100% compatibility with every module cannot be guaranteed. If something breaks after an upgrade, check the section below for each version between the one you ran and the one you upgraded to.

- [Upgrading To v2.5.3 From v2.5.2](#upgrading-to-v253-from-v252)
- [Upgrading To v2.5.2 From v2.5.1](#upgrading-to-v252-from-v251)
  - [Before You Start](#before-you-start)
  - [The Upgrade Itself](#the-upgrade-itself)
- [Upgrading To v2.5.1 From v2.5.0](#upgrading-to-v251-from-v250)
  - [Before You Start](#before-you-start-1)
  - [The Upgrade Itself](#the-upgrade-itself-1)
- [Upgrading To v2.5.0 From v2.4](#upgrading-to-v250-from-v24)
  - [Before You Start](#before-you-start-2)
  - [The Upgrade Itself](#the-upgrade-itself-2)

## Upgrading To v2.5.3 From v2.5.2

> [!IMPORTANT]
> **Upcoming release.** v2.5.3 is not out yet — this section covers changes already merged into the `2.5` branch and is still being added to.

### Low Impact Changes

- [Storage And Search Settings Are Applied On First Use](#storage-and-search-settings-are-applied-on-first-use)
- [Tax IDs Are Checked More Strictly](#tax-ids-are-checked-more-strictly)
- [Storefront Paths That Are No Slug Answer 404](#storefront-paths-that-are-no-slug-answer-404)
- [Overridden Checkout And Category Views Miss The New Options](#overridden-checkout-and-category-views-miss-the-new-options)
- [A Deleted Product's Media Is Removed Once The Deletion Commits](#a-deleted-products-media-is-removed-once-the-deletion-commits)
- [A Package Can Add Its Own Search Engine](#a-package-can-add-its-own-search-engine)
- [CMS Pages On Different Channels Can Share A URL Key](#cms-pages-on-different-channels-can-share-a-url-key)
- [Razorpay Orders Are Placed From A Webhook As Well](#razorpay-orders-are-placed-from-a-webhook-as-well)
- [The Product Import Refuses A Bundle Option Quantity Below 1](#the-product-import-refuses-a-bundle-option-quantity-below-1)
- [The Exchange Rate Grid Shows Each Rate Against The Base Currency](#the-exchange-rate-grid-shows-each-rate-against-the-base-currency)
- [The Stock Threshold Report Returns Products, Not Inventory Rows](#the-stock-threshold-report-returns-products-not-inventory-rows)
- [Order And Invoice Numbers Are Reserved From A Counter](#order-and-invoice-numbers-are-reserved-from-a-counter)
- [Wishlist Changes Take Turns For Each Customer](#wishlist-changes-take-turns-for-each-customer)
- [Placing An Order Takes Turns For Each Cart](#placing-an-order-takes-turns-for-each-cart)
- [Stock Changes And Order Cancellation Take Turns](#stock-changes-and-order-cancellation-take-turns)
- [Bookings And Return Requests Take Turns](#bookings-and-return-requests-take-turns)
- [Cart Requests Take Turns And Subscribers And Compare Items Are Unique](#cart-requests-take-turns-and-subscribers-and-compare-items-are-unique)
- [Admin Orders And Return Requests Take Turns](#admin-orders-and-return-requests-take-turns)
- [Order Statuses Are Shown In The Admin's Language](#order-statuses-are-shown-in-the-admins-language)
- [Campaign Emails Carry An Unsubscribe Link](#campaign-emails-carry-an-unsubscribe-link)
- [Invoice Statuses Are Translated And Settled Invoices Keep Theirs](#invoice-statuses-are-translated-and-settled-invoices-keep-theirs)
- [Paying An Invoice Works Out The Order Status](#paying-an-invoice-works-out-the-order-status)
- [Reorder Follows Its Settings](#reorder-follows-its-settings)

> [!NOTE]
> We strive to document every potential breaking change. However, as some of these alterations occur in lesser-known sections of Bagisto, only a fraction of them may impact your application.

---

### Storage And Search Settings Are Applied On First Use

**Impact Probability: Low**

The disk chosen at Configuration → File Management and the settings recorded at Configuration → Search Engines → Elasticsearch were read from the database and applied to `filesystems.*` and `elasticsearch.*` while the application booted. Every artisan command paid for that, `php artisan list` and the `package:discover` run after `composer install` included, and on a host with no database each one waited for the connection to time out. They are now applied when they are first needed:

- **Storage.** A web request, Octane's included, still applies the chosen disk while booting. An artisan command, the scheduler and a queue worker apply it the first time they resolve the `Storage` manager.
- **Elasticsearch.** The recorded settings are applied the first time a request, command or queued job resolves the `Webkul\Core\Facades\ElasticSearch` client or the `product.search.connection.elastic`, `product.search.engine.elastic` or `product.search.indexer.elastic` binding, once in each request or job. A request that never searches reads none of them.

What this changes for custom code:

- **In console code, take the default disk from `Storage`, not from config.** In a command, a scheduled callback or a queued job, `config('filesystems.default')` and `config('filesystems.disks.s3.*')` hold the `.env` values until something has used `Storage`, so with S3 or R2 chosen in the admin, code that picks a disk from config can write to the local disk instead. `Storage::getDefaultDriver()` and `Storage::disk()` called without a name apply the chosen disk first. Web requests are unchanged.
- **Reach Elasticsearch through Bagisto's services, not through config.** `config('elasticsearch.*')`, the index prefix included, holds the `.env` values until one of the services above has been resolved, in web requests too. Name an index with `ElasticSearchEngine::formatIndexName()`, which applies the recorded settings before it reads the prefix, and resolve one of the services before reading anything else, or call `app(\Webkul\Product\Services\Search\SearchEngineConfigurator::class)->configure()`, which still applies the recorded settings every time it is called.
- **The search engine bindings are registered by `Webkul\Product\Providers\SearchEngineServiceProvider`**, which `ProductServiceProvider` registers in place of binding them itself. They keep their names and are still in place before any provider boots, so an extension that replaces one from its own service provider is unaffected. `SearchEngineConfigurator` is now bound, scoped to the request or queued job, unless something has bound it already.

---

### Tax IDs Are Checked More Strictly

**Impact Probability: Low**

The Tax ID field, labelled Vat ID before, is checked at checkout, in the customer's address book and on the admin's customer addresses. Four changes make the check stricter:

- **An Indian GSTIN needs `Z` as its 14th character and anything but `0` as its 13th,** as every issued GSTIN has. A letter in the 13th place and a digit in the 15th, both refused before, are now accepted.
- **A French number's two-character key can mix a letter and a digit, but no longer uses `I` or `O`,** which are never issued.
- **The whole number has to match its country's pattern.** A pattern with alternatives, as China's, Spain's, the United Kingdom's, Indonesia's, Ireland's, Japan's, Russia's, Ukraine's, Vietnam's and Northern Ireland's have, matched when only the start or the end of the number fitted, so `RU1234567890XYZ` passed.
- **An `&` or `Ñ` is kept rather than stripped,** as a Mexican RFC can contain one, so another country's number that carries one, such as `DE123&456789`, is refused where the character used to be dropped and the rest accepted.

The check also accepts more:

- **A number whose first two letters are another country's code,** such as the Mexican RFC `SAHM800101AB1`, is now checked against the address's country as well.
- **A Mexican RFC with `&` or `Ñ`,** such as `M&O800101AB1`.
- **A Norwegian number ending in `MVA`,** such as `NO 995 525 828 MVA`.
- **A Swiss number ending in `MWST`, `TVA`, `IVA` or `TPV`,** such as `CHE-107.787.577 MWST`.

A saved address is checked again whenever it is edited or chosen at checkout, where the error shows under the saved addresses, so a customer whose Tax ID was stored under the old rules has to correct it before that address can be used to place an order.

---

### Storefront Paths That Are No Slug Answer 404

**Impact Probability: Low**

A storefront path that is not a category or product slug, such as `/promo.html` or `/wp-login.php`, showed the home page and now answers 404, as does a path under `/api/` or `/booking-slots/` that no route matches. The root, `/`, still shows the home page.

These routes take only a numeric id, so a non-numeric one answers 404 where it raised a 500:

- `/api/categories/attributes/{attribute_id}/options`
- `/api/product/{id}/reviews`, `/api/product/{id}/review` and `/api/product/{id}/reviews/{review_id}/translate`
- `/booking-slots/{id}`

A link or campaign URL pointing at such a path, which used to land on the home page, has to point at the page itself, or be redirected by the web server. A URL rewrite does not help, as these paths are answered before rewrites are looked up.

---

### Overridden Checkout And Category Views Miss The New Options

**Impact Probability: Low**

A theme or package that overrides one of these views keeps working, but does not show what this release adds to it:

- **`shop::checkout.onepage.index`** misses the order note field, switched on at Configuration → Sales → Checkout → Shopping Cart → Order Note and off by default. To offer it, compare the override with the shipped view: the `shop::checkout.onepage.order-note` include, the `orderNote`, `savedOrderNote` and `orderNoteRequest` data, the lines in `getCart()` that load the saved note, the `saveOrderNote()` and `settleOrderNote()` methods, the `provide()` block and the `placeOrder()` that waits for `settleOrderNote()`. The PayPal Smart Button keeps working without them.
- **`shop::categories.view`** misses the description position and collapsible description set at Configuration → Catalog → Products → Category View Page. The shipped view renders the description through the new `shop::categories.description`, included above or below the products.
- **`admin::sales.orders.view`, `admin::emails.orders.created` and `shop::customers.account.orders.view`** miss the order note, which they show only when the customer left one.

---

### A Deleted Product's Media Is Removed Once The Deletion Commits

**Impact Probability: Low**

`Webkul\Product\Observers\ProductObserver` removes a deleted product's `products/{id}` directory, and now waits for the surrounding database transaction to commit, so a deletion that is rolled back keeps the product's files. Outside a transaction it still runs at once. Code that deletes a product inside a transaction and checks the disk before committing, a test among them, finds the files still there.

---

### A Package Can Add Its Own Search Engine

**Impact Probability: Low**

Search engines were listed by `Webkul\Product\Enums\SearchEngineEnum`, so a package could not add one, such as Algolia, without replacing that enum. They are now registered under the `search_engines` config key, which the Product package fills with `database` and `elastic`, and everything that lists, chooses, connects to or configures an engine reads it: the engine options at Configuration → Search Engines, the search engine manager, the connection test, System Health and System Information.

A package registers its engine from its service provider:

```php
$this->mergeConfigFrom(dirname(__DIR__).'/Config/search-engines.php', 'search_engines');
```

```php
return [
    'algolia' => [
        'title' => 'algolia::app.title',
        'engine' => \Acme\Algolia\Engine::class,
        'indexer' => \Acme\Algolia\Indexer::class,
        'connection' => \Acme\Algolia\Connection::class,
        'testable_settings' => ['application_id', 'api_key', 'index_prefix'],
    ],
];
```

Only `engine` is required, a class implementing `Webkul\Product\Contracts\SearchEngine`. The `indexer` implements `SearchIndexer`, and without one no products are indexed for the engine. The `connection` implements `SearchEngineConnection`: `configure()` applies the engine's recorded settings, once in each request or queued job before the engine, indexer or connection is first used, and `probe()` answers the connection test, which may try the fields in `testable_settings` before they are saved. The engine's settings are an ordinary configuration section, `search_engines.algolia.settings`, merged into `core` like any other, and a `blade` field whose path is `admin::configuration.custom-views.search-engine-connection` adds the connection test panel to it.

What this changes for custom code:

- **An engine added as a case of `SearchEngineEnum`, as the v2.5.0 section describes, keeps working.** A case nothing registers is still offered, labelled at `admin::app.configuration.index.search-engines.engines.{code}`, and resolved through its `product.search.*` bindings. Registering it under `search_engines` instead lets the package drop its change to the enum.
- **`SearchEngineManager::engineCode()` and `masterEngineCode()` answer with an engine's code,** replacing `resolveDriver()` and `getMasterEngine()`, which are deprecated. Those still return the `SearchEngineEnum` case for the database and Elasticsearch, and the code of a package's engine as a string, and the new methods read through them, so a subclass overriding either still decides which engine is used. The protected `toEngine()` is no longer called, so an override of it has no effect.
- **The methods of `SearchEngineAvailability` and `SearchEngineOptions::option()` take `SearchEngineEnum|string`.** A subclass that overrides one of them with a `SearchEngineEnum` parameter has to widen it to match.
- **`SearchEngineController::TESTABLE` and `submitted()` are deprecated and no longer read,** as each engine now lists the settings its connection test may try as its `testable_settings`, so an override of either has no effect. Change the engine's `testable_settings` instead.
- **The admin product grid runs its Elasticsearch query only when the admin searches with Elasticsearch,** and lists products from the database for any other engine.

---

### CMS Pages On Different Channels Can Share A URL Key

**Impact Probability: Low**

A URL key was refused when any other CMS page used it, whatever its channels. It is now refused only when another page uses it on one of the channels the page is saved for, so each channel can have its own page at the same path, and the storefront shows each channel its own.

`Webkul\CMS\Repositories\PageRepository::isUrlKeyUnique($id, $urlKey)` still works when called and still checks every channel, but is deprecated, and the admin no longer calls it, so an override of it has no effect. Call or override `isUrlKeyUniqueInChannels(?int $id, string $urlKey, array $channelIds)`, which checks only the given channels, or every channel when none are given.

---

### Razorpay Orders Are Placed From A Webhook As Well

**Impact Probability: Low**

A Razorpay payment placed its order only when the shopper's browser came back to the store with its session intact, so a payment made in an in-app browser, such as Facebook's or Instagram's, could leave no order. The order is now placed by whichever arrives first, the returning browser or Razorpay's `order.paid` webhook, and only once. The browser no longer needs its session, as the cart is read from the Razorpay order. A payment carrying the convenience fee Razorpay charges the shopper is accepted too, and the order is recorded at the cart total.

To receive the webhook, add an endpoint in the Razorpay dashboard at your store URL followed by `/razorpay/payment/webhook`, sending the `order.paid` event, and enter its signing secret at Configuration → Sales → Payment Methods → Razorpay → Webhook Signing Secret, or Webhook Test Signing Secret for test mode. Until a secret is entered, every webhook is refused and orders are placed from the returning browser alone, as before.

What this changes for custom code:

- **`RazorpayController::paymentCoversCart()` and `handlePaymentSuccess()` still work when called, but are deprecated, and the controller no longer calls them,** so an override of either has no effect. Override `paymentSettlesCart()`, `placeOrder()` or `storeOrder()` instead, which both the returning browser and the webhook go through.
- **The controller's constructor takes an optional `CartRepository`** after its existing arguments, so a subclass calling the parent constructor with the old arguments keeps working.

---

### The Product Import Refuses A Bundle Option Quantity Below 1

**Impact Probability: Low**

A bundle option's quantity in a product import, `bundle_options.*.qty`, now has to be at least 1. A file whose bundle options carry a quantity of 0 or less was imported before, and those bundles could then not be added to the cart; such a row now fails validation instead, so set each option's quantity to 1 or more before importing.

---

### The Exchange Rate Grid Shows Each Rate Against The Base Currency

**Impact Probability: Low**

The admin's exchange rate grid, at `admin/settings/exchange-rates`, lists each rate as `1 USD = 90.56 INR` rather than the stored `90.560000000000`, and filters the rate as a decimal. Code reading the grid's JSON, such as an integration or a test, finds `currency_rate` as that text, so read the stored rate through `Webkul\Core\Repositories\ExchangeRateRepository` instead.

---

### The Stock Threshold Report Returns Products, Not Inventory Rows

**Impact Probability: Low**

`Webkul\Admin\Helpers\Reporting\Product::getStockThresholdProducts()`, behind the dashboard's Stock Threshold list, returned `ProductInventory` rows carrying `product_id`, `total_qty` and the `product` relation. It now returns products, one for each inventory source that stocks them, each carrying `total_qty`, `inventory_source_id` and `inventory_source_name`, and leaves out a product whose stock management is off in every channel the dashboard shows. Code that read `$row->product` or `$row->product_id` from it reads the product itself and `$row->id` instead.

`Webkul\Admin\Helpers\Dashboard::getStockThresholdProducts()` keeps its keys and adds `inventory_source_name`, which the shipped `admin::dashboard.stock-threshold-products` view prints under the SKU. A theme overriding that view keeps working, without the source.

---

### Order And Invoice Numbers Are Reserved From A Counter

**Impact Probability: Low**

Two checkouts placed at the same moment could read the same newest order and take the same order number, so one of them failed on the unique index and, once its retries ran out, answered with a 500. Order and invoice numbers are now reserved from the new `sequence_counters` table, one row per sequence, in a single statement no concurrent request can share; run `php artisan migrate` to create it. A number is still the one after the newest order or invoice, so numbering carries on where it stands, with two differences:

- **A number the counter has reserved is never reserved again,** so the number of a deleted newest order or invoice no longer goes to the next one.
- **An order that fails to save leaves its number unused,** as `OrderRepository::createOrderIfNotThenRetry()` now reserves the number before its transaction and before `checkout.order.save.before` fires, so that a retry takes a fresh one. An invoice reserves its number inside its transaction, so a failed invoice hands its number back, and two invoices saved at the same moment take their numbers one after the other.

What this changes for custom code:

- **`OrderSequencer` and `InvoiceSequencer` reserve the number in `generate()`.** A class set at Configuration → Sales → Order Settings → Order Number Generator, or Invoice Settings → Invoice Number Generator, that overrides `generate()` is unaffected. One that overrides only `getLastId()` now sets the lowest number the counter may reserve, and the counter carries on from its own last number when that is higher.

---

### Wishlist Changes Take Turns For Each Customer

**Impact Probability: Low**

Two requests from the same customer, such as a double-click on the wishlist button, could both find a product missing from the wishlist and both add it, listing it twice. Adding a product from the storefront, from the WebMCP wishlist route and by moving a cart item to the wishlist now runs through `Webkul\Customer\Repositories\WishlistRepository::withCustomerLock()`, which holds the customer's row in a transaction from the lookup to the write, so the second request sees the first one's result.

What this changes for custom code:

- **Listeners run inside that transaction.** A listener on `customer.wishlist.create.*` or `customer.wishlist.update.*`, or on the `checkout.cart.delete.*` events a move to the wishlist fires, now runs while the customer's row is held, so slow work there delays that customer's other wishlist changes, and a write that fails rolls the whole change back.
- **A guest's cart no longer moves items to a wishlist.** `Cart::moveToWishlist()` returns `false` for a cart with no customer, where the attempt failed with a server error before, and the item stays in the cart.

---

### Placing An Order Takes Turns For Each Cart

**Impact Probability: Low**

A double-click on Place Order with a payment method settled outside a gateway, such as cash on delivery, money transfer or a free order, could place two orders from one cart. PayPal Standard's return and PhonePe's return and webhook could likewise each place an order for the same payment. Each of these now places the order under a lock on the cart, as Stripe, PayU, Razorpay, PayGlocal and PayPal's IPN already did, so a request that arrives while another is placing the order waits for it and places no second one. PayPal Standard's return takes the IPN's own lock through `Webkul\Paypal\Helpers\Ipn::withOrderLock()`, and PhonePe's return now shows the success page with the order it placed, where it passed no order to it before.

What this changes for custom code:

- **The locks are held in the cache store,** so `CACHE_STORE` has to be one that shares atomic locks between every server taking orders: database, redis, memcached or dynamodb. The file store locks within one server only, and the array store within one process.
- **`Webkul\Shop\Http\Controllers\API\OnepageController`'s constructor takes an optional `CartRepository`** after its existing arguments, so a subclass calling the parent constructor with the old arguments keeps working. `storeOrder()` places the order through the new protected `placeOrderForCart()`, so a subclass that overrides `storeOrder()` keeps its own behaviour, without the lock.

---

### Stock Changes And Order Cancellation Take Turns

**Impact Probability: Low**

Invoices, shipments, refunds and cancellations read a product's stock and reserved quantity and wrote back a figure worked out from them, so two of them at once, such as two payment webhooks invoicing the same product, could each overwrite the other's change and leave the stock too high. Cancelling the same order twice at once could also release its reservation twice. Now:

- **Invoices and shipments read the stock and reserved rows under a lock,** the stock rows before the reserved row, the order placing an order already takes them in, so concurrent changes to one product take turns.
- **Refunds and cancellations add stock back with an atomic increment,** and read the reserved row under a lock.
- **`OrderRepository::cancel()` runs in one transaction holding the order's row,** so a second cancel waits and then finds nothing left to cancel and returns `false`.

What this changes for custom code:

- **A cancellation is all or nothing.** A failure partway through, in core or in a `sales.order.cancel.before` listener, now rolls the whole cancellation back, where the items cancelled before it stayed cancelled. `sales.order.cancel.after` fires once the cancellation has committed, so a listener failing there no longer undoes it, and its order is a fresh instance; an order passed to `cancel()` is refreshed before the method returns.
- **`OrderItemRepository::returnQtyToProductInventory()` runs in its own transaction** and returns the shipped quantity to stock before it releases the reservation, where it released the reservation first.

---

### Bookings And Return Requests Take Turns

**Impact Probability: Low**

A booking's slot or event ticket was only checked against the cart before the order was placed, so two shoppers at once could both book its last place, and two return requests at once could each claim all of an item's returnable quantity. Now:

- **A booking is checked again as the order writes it,** with the booking product's row held and the booked quantity read under a lock, so the second order for the last place is refused and the shopper goes back to the cart.
- **A customer's return request is created while the order item's row is held,** so a second request sees the quantity the first one claimed.

What this changes for custom code:

- **The booking helpers' `getBookedQuantity()` reads through the new `BookingRepository::bookedQuantity()`,** which locks the bookings it counts and adds them up in PHP, as PostgreSQL will not lock an aggregate. A subclass overriding `getBookedQuantity()` keeps its own query, without the lock.
- **`BookingRepository::create()` throws `Webkul\Sales\Exceptions\InsufficientInventoryException`** for a booking with no room left, rolling the order back as a stock shortage does. The storefront's offline checkout now answers that exception, for a product or a booking, by sending the shopper to the cart rather than with a server error.
- **`Webkul\Shop\Http\Controllers\Customer\Account\RMAController::store()` creates the request in the new protected `createRequest()`,** run under the new `OrderItemRepository::withItemLock()`.

---

### Cart Requests Take Turns And Subscribers And Compare Items Are Unique

**Impact Probability: Low**

Two requests at once from the same browser, such as a double-click, could put one product in the cart as two lines or lose one of the additions, give a customer two active carts, sign one email up to the newsletter twice, or add a product to the compare list twice. A duplicate subscriber also outlived an unsubscribe, which removes only the row its link names. Now:

- **The storefront routes that change a cart use Laravel's [session blocking](https://laravel.com/docs/session#session-blocking),** so the requests of one browser session take turns: adding, updating and removing items, coupons, the shipping estimate, moving items to and from the wishlist, every checkout step and reordering. The lock is held in the cache store, under the same conditions as the order locks above.
- **`subscribers_list` is unique by `email` and `channel_id`.** The migration first merges each email's rows on a channel into the oldest one, which stays subscribed only when every duplicate was and keeps the first customer any of them named.
- **`compare_items` is unique by `customer_id` and `product_id`.** The migration first deletes every duplicate but the oldest.

What this changes for custom code:

- **A route of your own that changes the cart should call `->block()`** to take turns with these, and an override of one of the routes above keeps the behaviour only if it calls it as well. A request that waits more than ten seconds for the one before it fails with `Illuminate\Contracts\Cache\LockTimeoutException`.
- **Inserting a row that repeats an existing subscriber or compare item now fails.** Add them through `Webkul\Core\Repositories\SubscribersListRepository::insertOrFirst()` and `Webkul\Customer\Repositories\CompareItemRepository::addIfMissing()`, which leave the existing row in place.

---

### Admin Orders And Return Requests Take Turns

**Impact Probability: Low**

A double-click on Place Order on the admin's create order page could place several orders from one cart, and adding an item there twice at once could put it in the cart twice. The admin could also open a return request for more of an item than other requests left of it, or for an item of another order. Now:

- **The admin routes that change the cart of an order being created, and Place Order, use session blocking,** as the storefront's cart routes do, so a second click waits and finds the cart already turned into an order.
- **`Webkul\Admin\Http\Controllers\Sales\RMA\RequestController::store()` creates the request in the new protected `createRequest()`,** run under `OrderItemRepository::withItemLock()`. It refuses an item that is not the order's, or that is outside its return window, with the create page's failure message, and caps the quantity at what other requests leave.
- **The quantity rule lives in the new `Webkul\RMA\Helpers\Helper::requestableQuantity()`,** which the storefront's return request uses as well.

---

### Order Statuses Are Shown In The Admin's Language

**Impact Probability: Low**

The admin printed an order's status in English, from the `Order` model's `status_label`, everywhere but the badge at the top of the order page: the order's information card, the invoice, refund and shipment pages, today's orders on the dashboard and the header search. Each now reads the same `admin::app.sales.orders.view.<status>` key the badge does, with underscores as hyphens, so a status of your own needs that key, as the badge already did. The `status_label` the dashboard and the order search return is translated the same way, and the dashboard's `increment_id` is now the order's number, where it repeated the order's id. The customer's order page on phones prints the status from `shop::app.customers.account.orders.status.options`, falling back to the raw status for one it has no key for.

---

### Campaign Emails Carry An Unsubscribe Link

**Impact Probability: Low**

A campaign email went out as its template alone, with no way to unsubscribe, and the link in the sign-up confirmation removed only the subscriber row, so customer group campaigns, which go by the customer's own newsletter flag, kept arriving. Now:

- **Every campaign email ends with an unsubscribe link and carries a `List-Unsubscribe` header.** `Webkul\Marketing\Mail\NewsletterMail` takes the link as an optional third constructor argument and places it before `</body>` where the template has one. A template that already prints its own link shows both.
- **Every recipient gets a token.** The new `Webkul\Core\Repositories\SubscribersListRepository::tokenFor()` adds a subscriber row for an email subscribed only through its customer account, so the admin's subscriber list now shows those customers too.
- **Unsubscribing clears the newsletter flag of every customer account with that email,** through the new `SubscribersListRepository::unsubscribeByToken()`, which the storefront's unsubscribe route now calls.

---

### Invoice Statuses Are Translated And Settled Invoices Keep Theirs

**Impact Probability: Low**

The admin's invoice page printed the invoice's status in English, and the invoice grid printed a refunded invoice's raw state. Both now read translation keys: `admin::app.sales.invoices.view.<state>` on the page, with underscores as hyphens, and the new `admin::app.sales.invoices.index.datagrid.refunded` in the grid.

The grid's Update Status mass action also refused nothing, so a refunded invoice, or one paid in full through its transactions, could be moved back to Pending or Overdue. It now answers `422` naming those invoices and changes none of the selection, through the new `Webkul\Sales\Repositories\InvoiceRepository::isSettled()`. An invoice marked paid by hand, with no transactions behind it, can still be moved back.

---

### Paying An Invoice Works Out The Order Status

**Impact Probability: Low**

A transaction that pays an invoice in full set the order to Completed whenever the order had any shipment, so a partly shipped order was completed with items still to ship. `Webkul\Admin\Http\Controllers\Sales\TransactionController::store()` now lets `OrderRepository::updateOrderStatus()` work the status out from the order's items: a partly shipped order stays Processing, and an order of items that need no shipping is completed once paid, as invoicing it already did.

---

### Reorder Follows Its Settings

**Impact Probability: Low**

Configuration → Sales → Order Settings → Reorder only hid the Reorder button, so the route still built a cart when opened directly. The admin's and the storefront's reorder routes now answer `404` while reorder is off for them.

---

## Upgrading To v2.5.2 From v2.5.1

v2.5.2 keeps the classes, routes, columns and translations that code written against v2.5.1 relies on, so that code should keep working. Everything named below as deprecated still works in the 2.5 line and is removed in the next major release; the few changes custom code has to follow are listed with each section.

### Low Impact Changes

- [Admin Notifications Are Typed And Read Per Admin](#admin-notifications-are-typed-and-read-per-admin)
- [Attribute Groups Are Named In Each Locale](#attribute-groups-are-named-in-each-locale)
- [Editor Formatting Needs The Updated Purify Config](#editor-formatting-needs-the-updated-purify-config)
- [The Storefront Can Be Limited To Some Countries](#the-storefront-can-be-limited-to-some-countries)
- [Address Settings Moved To The Customer Package](#address-settings-moved-to-the-customer-package)
- [A Multiselect Setting Is Cleared When Everything Is Deselected](#a-multiselect-setting-is-cleared-when-everything-is-deselected)
- [A Shipment's Source Must Serve The Order's Channel](#a-shipments-source-must-serve-the-orders-channel)
- [The Exchange Rate Command Reports A Failure](#the-exchange-rate-command-reports-a-failure)

> [!NOTE]
> We strive to document every potential breaking change. However, as some of these alterations occur in lesser-known sections of Bagisto, only a fraction of them may impact your application.

### Before You Start

v2.5.2 is a patch release on the 2.5 line, so it asks nothing new of the platform: PHP 8.4 or 8.5 as before. `composer.json` and every `package.json` are unchanged, and `composer.lock` takes only minor and patch updates, Laravel 13.40 among them.

1. **Back up the database.** Both of the release's migrations rewrite existing rows. One turns every admin notification into a typed `order.placed` one, records who had read it in the new `notification_reads` table and makes `notifications.order_id` nullable. The other adds `attribute_groups.admin_name`, copies each group's name into it and names the group in every locale in the new `attribute_group_translations` table.

2. **Take the store down while it migrates.** The notification migration rewrites the rows the admin bell reads, so the sequence below brackets the work with `php artisan down` and `php artisan up`.

3. **Check what you override.** Code written for v2.5.1 should keep loading, and each section below says what changes for custom code. Code still written for v2.5.0 follows [Upgrading To v2.5.1 From v2.5.0](#upgrading-to-v251-from-v250) first.

> [!WARNING]
> Do not run `php artisan bagisto:install` on an existing store. It is the fresh-install command and calls `db:wipe` followed by `migrate:fresh` — it will destroy your data. An upgrade only ever runs `php artisan migrate`.

### The Upgrade Itself

Start by bringing your application files up to the new release, reconciling anything you changed. The root files that carry changes are `composer.lock`, `config/purify.php` and the production images under `docker/production/`. [Editor Formatting Needs The Updated Purify Config](#editor-formatting-needs-the-updated-purify-config) covers what a store keeping its own `config/purify.php` merges in.

Then run:

```bash
# Take the store down
php artisan down

# Install the dependency tree
composer install

# Run the migrations
php artisan migrate --force

# Rebuild the Admin and Shop bundles, each from its own package directory
(cd packages/Webkul/Admin && npm install && npm run build)
(cd packages/Webkul/Shop && npm install && npm run build)

# Clear every cached config, route, view and compiled service, and the page cache
php artisan optimize:clear
php artisan responsecache:clear

# Bring the store back up
php artisan up
```

The Admin and Shop bundles have to be rebuilt because both carry new styles: the notification feed, the System Health page and the attribute family panel in the admin, and editor content on the storefront. The Installer's bundle is unchanged. The dependency set is too, so `npm install` over the existing `node_modules` is enough.

While an admin is signed in, the panel now checks the store's health at most every five minutes and raises a notification while a check fails. The checks cover:

- a stopped queue worker or scheduler, and failed jobs;
- unconfigured mail, and debug mode left on;
- an `APP_URL` whose host is neither the one the admin is using nor any channel's;
- a search engine, remote disk or broadcaster that cannot be reached;
- stale exchange rates, and products missing from the price index.

Configure → About → System Health lists every check. Keep Laravel's scheduler running every minute from cron, `php artisan schedule:run`, and, when `QUEUE_CONNECTION` is anything but `sync`, a `php artisan queue:work`, or the bell reports them stopped. The images in `docker/production/` run both, and now also run Reverb behind the web server, so the bell updates live without a port of its own; `docker/production/README.md` lists the settings.

Then verify:

```bash
php artisan bagisto:version
php artisan migrate:status
```

`bagisto:version` should report 2.5.2, and every migration should read `Ran`. Finally load the storefront home page, a product page, the admin dashboard with its notification bell, and an attribute family.

---

### Admin Notifications Are Typed And Read Per Admin

**Impact Probability: Low**

Admin notifications were order-only: the `notifications` table held an `order_id` and one `read` flag the whole store shared, and the bell and the Notifications screen showed each order's current status. A notification now has a type, the data that type keeps and the audience it is for, each reader has their own read state, and every admin sees the types their role allows. Orders placed, canceled and refunded, new customers, reviews awaiting approval, return requests, GDPR requests and finished imports are raised out of the box.

The Notification package is now panel-neutral, so another panel, such as a seller's, can raise and list notifications of its own on it. A notification goes to its type's whole audience, or to the users the type addresses it to, and anyone can read it: `notification_reads` records each read against a `reader_type` and `reader_id`. Everything particular to the admin panel lives in the Admin package — its types, the permission check, reading as the signed in admin, and the broadcast.

The migration adds `audience`, `data` and a nullable `notifiable` recipient to `notifications`, rewrites each existing notification as an admin `order.placed` one carrying the order's number, customer and total, keeps one already read as read for every admin, and makes `order_id` nullable. The `order_id` and `read` columns stay, so a query on them still runs: a placed order notification still carries its order, but `read` keeps the value it had at the upgrade and is no longer written. Read state lives in `notification_reads`, per reader.

What this changes for custom code:

- **An existing notification's `type` changes from `order` to `order.placed`.** A query filtering on `type = 'order'` matches nothing after the upgrade; filter on `order_id` being set instead.
- **`Webkul\Notification\Events\CreateOrderNotification`, `UpdateOrderNotification` and the `Webkul\Notification\Listeners\Order` listener are gone.** The Admin package broadcasts `Webkul\Admin\Events\NotificationCreated` as `notification-created` on the `admin.notifications` channel with an empty payload, so an Echo listener on `.create-notification` or `.update-notification` listens for `.notification-created` and fetches the feed. The Notification package itself fires `notification.create.before` and `notification.create.after`.
- **The earlier routes are deprecated and still answer in their earlier shape**, listing placed orders only: `admin.notification.get_notification` (`get-notifications`), `admin.notification.viewed_notification` (`viewed-notifications/{orderId}`) and the `read-all-notifications` path, now named `admin.notification.read_all_notifications`. Their replacements are `admin.notification.list`, `admin.notification.open`, which takes the notification's id, `admin.notification.mark_read` and `admin.notification.mark_unread`. `admin.notification.read_all` now points at `notifications/read-all` and answers with `unread` and `message` in place of `search_results`, `total_unread` and `success_message`, so a bell override posting to it reads the new keys.
- **`NotificationRepository::getParamsData()` and `getAll()` are deprecated** and list placed orders as before, their `read` filter now meaning read by any admin. Their replacements are `paginateFor()`, `unreadCountsFor()`, `findFor()`, `markRead()`, `markUnread()` and `markAllRead()`, each taking the reader model it acts for and, where it lists, the audience. The repository's constructor is unchanged.
- **`Notification::order()` is deprecated.** Read the order's id from the notification's `data`.
- **The `admin::app.notifications.order-status-messages.*` keys, `description-text`, `marked-success`, `no-record` and `read-all` are deprecated** and still translated. A Blade override of the bell or the Notifications screen keeps working, showing placed orders only until it is rebuilt against the new views.
- **The screen's render events are renamed** from `bagisto.admin.marketing.notifications.create.before` and `.after` to `bagisto.admin.notifications.index.before` and `.after`, so a listener injecting markup there listens under the new names.
- **The bell shows for every admin**, no longer only those holding `sales.orders`. What it lists is narrowed by each type's permission.

A package raises notifications of its own by registering a type, and the group it is listed under, from its service provider:

```php
$this->mergeConfigFrom(__DIR__.'/../Config/notification-groups.php', 'notification_groups');

$this->mergeConfigFrom(__DIR__.'/../Config/notification-types.php', 'notification_types');
```

```php
return [
    'marketing.campaign-sent' => [
        'audience' => 'admin',
        'group' => 'marketing',
        'class' => \Acme\Marketing\Notifications\CampaignSent::class,
        'permission' => 'marketing.campaigns',
        'events' => ['marketing.campaign.sent.after'],
    ],
];
```

The class extends `Webkul\Notification\Types\AbstractType`: `data()` builds what is kept from the subject, `shouldNotify()` lets it pass on some of the events it listens to, `shouldMarkReadForCauser()` decides whether the admin whose own action raised it sees it already read, `title()`, `message()`, `url()`, `icon()` and `tone()` render it in the language of the user reading it, and `recipients()` addresses it to particular users rather than the whole audience. Without `events`, raise it by name with `notifier()->notify('marketing.campaign-sent', $campaign)`. The Notification package's `Config/notification-groups.php` and `Config/notification-types.php` document every key, and the Admin package registers the built-in types the same way.

A type raised from `events` is notified after the transaction the event fired in commits, and a failure is reported rather than thrown, so a notification cannot roll back the order or refund that raised it. `notifier()->notify()` called directly notifies at once and throws to its caller.

---

### Attribute Groups Are Named In Each Locale

**Impact Probability: Low**

An attribute group had one `name`. It now has an `admin_name`, shown in the admin, and a `name` in each locale, kept in the new `attribute_group_translations` table and shown on the product form in the admin's language. The migration adds `attribute_groups.admin_name`, copies each group's name into it and into every locale.

What this changes for custom code:

- **`attribute_groups.name` stays and always holds the admin name**, so a query or a join on it keeps working. It is deprecated: read `admin_name`.
- **A group created or updated with a `name` and no `admin_name`**, through the model, `AttributeFamilyRepository` or the admin family form, takes the name as its admin name and as its name in the current locale. A row inserted with only a `name` reads back with that as its `admin_name`.
- **`$group->name` is the name in the current locale**, falling back to the admin name where the group has no name in that locale.
- **An override of the family create or edit view** keeps saving groups by `attribute_groups[...][name]`. To name a group per locale, post `attribute_groups[...][admin_name]` and `attribute_groups[...][<locale>][name]`, as the `admin::catalog.families.attributes-panel` component does.

---

### Editor Formatting Needs The Updated Purify Config

**Impact Probability: Low**

`config/purify.php` now allows a link's `target` and `rel`, a floated image and a table column's width, so content formatted in the admin editor shows the same on the storefront. A store that keeps its own copy of the file merges those entries in; without them nothing breaks, and that formatting is still stripped.

---

### The Storefront Can Be Limited To Some Countries

**Impact Probability: Low**

Configuration → Customer → Address has a new Countries group whose Allowed Countries setting, saved per channel, limits the countries the storefront offers. Left empty, as it is after the upgrade, every country is offered and nothing changes.

Once a limit is set, the account address forms, the checkout address form and the cart's shipping estimate list only the allowed countries, and the server refuses an address or an estimate for any other country with a validation error. An address a customer saved in a country that is later removed is refused at checkout until it is moved to an allowed one.

In the admin, a customer's address forms and Create Order follow the customer's channel rather than the default one: its allowed countries and its number of street lines, and in Create Order its required fields too.

What this changes for custom code:

- **Two storefront endpoints are new.** `shop.api.customers.addresses.allowed_countries` (`api/customer/addresses/allowed-countries`) and `shop.api.customers.addresses.allowed_states` (`api/customer/addresses/allowed-states`) answer in the shape of `shop.api.core.countries` and `shop.api.core.states`, narrowed to the limit. The two existing endpoints are unchanged and still list every country.
- **A theme overriding the checkout address form or the cart's shipping estimate** still calls the unlimited endpoints, so it lists countries the server will refuse. Point it at the two new routes.
- **A theme overriding the account address create or edit view** lists `core()->countries()` and `core()->groupedStatesByCountries()`. Use `\Webkul\Customer\Facades\AddressSettings::allowedCountries()` and `allowedGroupedStates()` in their place.
- **A custom form request validating a storefront address** adds `new \Webkul\Customer\Rules\AllowedCountry` to its country rule to enforce the limit. An admin one passes the customer's channel code, `new AllowedCountry($channelCode)`, as `AddressRequest` and `CartAddressRequest` do; every `AddressSettings` reader takes the same optional channel code.

---

### Address Settings Moved To The Customer Package

**Impact Probability: Low**

`core()->isCountryRequired()`, `core()->isStateRequired()` and `core()->isPostCodeRequired()` read settings that belong to the customer's address, so they now live on `Webkul\Customer\AddressSettings`, reached through the `Webkul\Customer\Facades\AddressSettings` facade, beside the new allowed-country readers.

What this changes for custom code:

- **The three `core()` methods still work** and answer the same, but are deprecated. Call `AddressSettings::isCountryRequired()`, `AddressSettings::isStateRequired()` and `AddressSettings::isPostCodeRequired()` instead.
- **A class overriding one of the three on a bound `Core` subclass** is no longer consulted by core's own views and form requests, which read the facade. Bind a subclass of `Webkul\Customer\AddressSettings` instead.

---

### A Multiselect Setting Is Cleared When Everything Is Deselected

**Impact Probability: Low**

A multiselect field in Admin → Configuration posted nothing once every option was deselected, so the save kept the value it had. The field now posts an empty value of its own, which the chosen options replace, so deselecting everything stores an empty value.

What this changes for custom code:

- **A multiselect setting of your own can now be saved empty.** Mark it `'validation' => 'required'` if it must keep at least one option, as the return settings do.
- **Code reading such a setting** should treat an empty string as no selection.

---

### A Shipment's Source Must Serve The Order's Channel

**Impact Probability: Low**

The admin's shipment form posts the inventory source to ship from, which is now checked against the sources of the order's channel, refusing any other with a validation error. A product that does not manage its stock now ships from any of those sources, whatever quantity the source holds, so its order can complete (#11575).

What this changes for custom code:

- **A script or module creating shipments through the admin route** posts a `shipment.source` that belongs to the order's channel.
- **An override of `ShipmentController::isInventoryValidate()`** skips the stock check for a product whose `manage_stock` is off, as core's now does.

---

### The Exchange Rate Command Reports A Failure

**Impact Probability: Low**

`php artisan exchange-rate:update` exits with status 1 when the rate provider fails, where it exited 0 after printing the error, so a cron job or deployment step watching the exit code now sees the failure. The command and the admin's Update Rates button both fire `core.exchange_rate.update_rates.before` and `core.exchange_rate.update_rates.after` around the update, which the System Health page uses to tell when rates were last refreshed.

---

## Upgrading To v2.5.1 From v2.5.0

### Medium Impact Changes

- [Laravel Excel 4 And PhpSpreadsheet 5](#laravel-excel-4-and-phpspreadsheet-5)
- [The Cart Facade Delegates Its Tax And Address Work](#the-cart-facade-delegates-its-tax-and-address-work)
- [Two New Cart Events, And Two That Now Fire More Often](#two-new-cart-events-and-two-that-now-fire-more-often)
- [The Minimum Order Amount No Longer Subtracts Untaxed Tax](#the-minimum-order-amount-no-longer-subtracts-untaxed-tax)
- [The PayPal Smart Button Verifies Before It Captures](#the-paypal-smart-button-verifies-before-it-captures)
- [An Emptied Cart Is Removed In The Same Request](#an-emptied-cart-is-removed-in-the-same-request)
- [Stale Tax Is Taken Off When Its Category Goes](#stale-tax-is-taken-off-when-its-category-goes)
- [The Cart Session Key Has One Reader](#the-cart-session-key-has-one-reader)

### Low Impact Changes

- [Concord No Longer Binds Route Parameters Named After Models](#concord-no-longer-binds-route-parameters-named-after-models)
- [Text Inputs Are Checked Against Their Column Length](#text-inputs-are-checked-against-their-column-length)
- [Product Import Matches SKUs Regardless Of Case](#product-import-matches-skus-regardless-of-case)
- [Overlays Follow One Stacking Scale](#overlays-follow-one-stacking-scale)
- [Upload Pickers Check A File Before Sending It](#upload-pickers-check-a-file-before-sending-it)
- [The MySQL SSL Option Uses PHP 8.5's Constant](#the-mysql-ssl-option-uses-php-85s-constant)
- [Datagrid Actions Check The Permission They Belong To](#datagrid-actions-check-the-permission-they-belong-to)
- [Unreadable SVG Uploads Are Refused](#unreadable-svg-uploads-are-refused)
- [An Incomplete Remote Disk Is Not Selected](#an-incomplete-remote-disk-is-not-selected)
- [An SVG That Uses A Custom DTD Entity Is Refused](#an-svg-that-uses-a-custom-dtd-entity-is-refused)
- [ProductReviewRepository Reads Reviews By Customer](#productreviewrepository-reads-reviews-by-customer)
- [The Invoice Payment Transaction Is Created By The Controller](#the-invoice-payment-transaction-is-created-by-the-controller)
- [Total Due Discounts Cancelled Quantities](#total-due-discounts-cancelled-quantities)
- [Order Item Ownership Checks Moved Onto The Order](#order-item-ownership-checks-moved-onto-the-order)
- [A Search Term Is Unique Within A Channel And Locale](#a-search-term-is-unique-within-a-channel-and-locale)
- [Index Jobs Retry A Lock Conflict](#index-jobs-retry-a-lock-conflict)
- [The Production Images Run A Queue Worker And The Scheduler](#the-production-images-run-a-queue-worker-and-the-scheduler)
- [The PayPal Standard IPN Places The Order](#the-paypal-standard-ipn-places-the-order)
- [Cart Signatures Narrowed And `$cart` Is Protected](#cart-signatures-narrowed-and-cart-is-protected)
- [The Cart Answers Instead Of Erroring Without A Cart](#the-cart-answers-instead-of-erroring-without-a-cart)
- [A Guest Session Will Not Load A Customer's Cart](#a-guest-session-will-not-load-a-customers-cart)
- [Cart Payments Are Written Through A Repository](#cart-payments-are-written-through-a-repository)
- [Removing A Cart Only Lets Go Of That Cart](#removing-a-cart-only-lets-go-of-that-cart)
- [The Shipping Estimate Keeps The Rates It Quoted](#the-shipping-estimate-keeps-the-rates-it-quoted)
- [The Cart Survives Its Row Going Mid-Request](#the-cart-survives-its-row-going-mid-request)
- [Removing Selected Cart Items Validates Its Input](#removing-selected-cart-items-validates-its-input)
- [The Cart Update Event Carries The Written Item](#the-cart-update-event-carries-the-written-item)
- [A Buy Now Purchase No Longer Loses The Basket](#a-buy-now-purchase-no-longer-loses-the-basket)
- [The Checkout API Enforces Guest Checkout](#the-checkout-api-enforces-guest-checkout)
- [Admin Requests Are Recognised By Their Leading Path Segment](#admin-requests-are-recognised-by-their-leading-path-segment)
- [Maintenance Mode Answers A JSON Request With A 503](#maintenance-mode-answers-a-json-request-with-a-503)
- [Core Image Templates Are Checked And Built By The Container](#core-image-templates-are-checked-and-built-by-the-container)
- [The Image Cache Reports A Disk It Cannot Read](#the-image-cache-reports-a-disk-it-cannot-read)
- [The Appearance Preview Names Its Theme In Image Urls](#the-appearance-preview-names-its-theme-in-image-urls)
- [Image Search Uploads Are Filed By Day And Pruned](#image-search-uploads-are-filed-by-day-and-pruned)
- [The Maximum Upload Size Helper Returns Kilobytes](#the-maximum-upload-size-helper-returns-kilobytes)

> [!NOTE]
> We strive to document every potential breaking change. However, as some of these alterations occur in lesser-known sections of Bagisto, only a fraction of them may impact your application.

### Before You Start

v2.5.1 is a patch release on the 2.5 line, so it asks nothing new of the platform: PHP 8.4 as before, and it now runs on PHP 8.5 as well.

1. **Back up the database.** One of the release's two migrations makes a search term unique within its channel and locale, and it folds the rows a term had already accumulated into one before adding the index — summing their uses and keeping the earliest row. That cannot be undone from the index alone. The other adds a nullable `is_buy_now` column to `cart`.

2. **Check the packages you have added.** This release moves `maatwebsite/excel` to `^4.0` and `enshrined/svg-sanitize` to `^1.0`, so a package that still requires an older major of either stops `composer install` until its constraint is widened. [Laravel Excel 4 And PhpSpreadsheet 5](#laravel-excel-4-and-phpspreadsheet-5) covers what an export of your own has to change.

3. **Maintenance mode is optional.** Neither migration rewrites anything a request reads, so a short window while the files are replaced is enough. The sequence below still brackets the work with `php artisan down` and `php artisan up`, which is the safer default.

> [!WARNING]
> Do not run `php artisan bagisto:install` on an existing store. It is the fresh-install command and calls `db:wipe` followed by `migrate:fresh` — it will destroy your data. An upgrade only ever runs `php artisan migrate`.

### The Upgrade Itself

Start by bringing your application files up to the new release, reconciling anything you changed. The root files that carry changes are `composer.json`, `composer.lock`, `bootstrap/app.php`, `phpunit.xml`, `config/concord.php`, `config/database.php`, `config/imagecache.php` and the new `lang/sw/`, and `routes/console.php` is deleted. [Concord No Longer Binds Route Parameters Named After Models](#concord-no-longer-binds-route-parameters-named-after-models) and [The MySQL SSL Option Uses PHP 8.5's Constant](#the-mysql-ssl-option-uses-php-85s-constant) cover the two configuration changes a store keeping its own copy has to carry across.

Then run:

```bash
# Take the store down
php artisan down

# Install the dependency tree
composer install

# Run the migrations
php artisan migrate --force

# Rebuild the Admin, Shop and Installer bundles, each from its own package directory
(cd packages/Webkul/Admin && npm install && npm run build)
(cd packages/Webkul/Shop && npm install && npm run build)
(cd packages/Webkul/Installer && npm install && npm run build)

# Clear every cached config, route, view and compiled service, and the page cache
php artisan optimize:clear
php artisan responsecache:clear

# Bring the store back up
php artisan up
```

The bundles have to be rebuilt because this release changes the frontend of all three: Swahili validation messages, the upload pickers and the stacking order of overlays. The dependency set itself is unchanged, so `npm install` over the existing `node_modules` is enough — no clean reinstall.

Run Laravel's scheduler every minute from cron, `php artisan schedule:run`, or the image search uploads are never pruned, and if `QUEUE_CONNECTION` is anything but `sync`, keep a `php artisan queue:work` running for the order mail and reindexing it takes off the request. The images in `docker/production/` run both.

Then verify:

```bash
php artisan bagisto:version
php artisan migrate:status
```

`bagisto:version` should report 2.5.1, and every migration should read `Ran`. Finally load the storefront home page, a category, a product page and the admin dashboard.

---

### Laravel Excel 4 And PhpSpreadsheet 5

**Impact Probability: Medium**

`maatwebsite/excel` is now `^4.0`, up from `^3.1.46`, and it brings `phpoffice/phpspreadsheet` from 1.30 to 5. Laravel Excel 4 declares native types on every concern, so an export or import class written for 3.1 that leaves a return type off is a fatal error the moment PHP loads it, rather than when something exports. Bagisto's own exports declare their types now — `DataGridExport::query()` and `ReportingExport::collection()` gained theirs — and the data grid exports, the reporting exports and the importer behave as before.

What this changes for custom code:

- **A class implementing a Laravel Excel concern has to declare the interface's types**, such as `collection(): Enumerable` (a `Collection` satisfies it), `query(): Builder|EloquentBuilder|Relation`, `array(): array`, `headings(): array`, `map(mixed $row): array` and `title(): string`.
- **A package that requires `maatwebsite/excel` `^3.1` in its own `composer.json`** cannot be installed beside this release. Widen its constraint to `^4.0`.
- **Code that touches PhpSpreadsheet objects directly** — an `AfterSheet` listener styling `$event->sheet->getDelegate()`, a custom value binder, `NumberFormat` or `Coordinate` calls — has to be checked against PhpSpreadsheet's 2.0 to 5.0 breaking changes. `vendor/maatwebsite/excel/UPGRADE-4.x.md` lists the rest, including the narrowed return types of `Exportable::store()` and `queue()`.

---

### Concord No Longer Binds Route Parameters Named After Models

**Impact Probability: Low**

Concord registers `Route::model()` for the short name of every model it knows unless `concord.register_route_models` is `false`, so a web route parameter that happened to share a name, such as `{template}` or `{product}`, was looked up as that model and answered not found when no row matched (#11546). Bagisto's own routes use none of these names, so the shipped `config/concord.php` turns the bindings off:

```php
'register_route_models' => false,
```

What this changes for custom code:

- **Add the key to your own `config/concord.php`.** Concord's default is `true`, so a store that keeps its existing file keeps the bindings.
- **A route that relied on the binding**, receiving a model for a parameter named after it without type-hinting it, now receives the raw value. Type-hint the model class so Laravel's implicit binding resolves it, or register the binding yourself, as in `Route::model('product', ProductProxy::modelClass())`.

---

### Text Inputs Are Checked Against Their Column Length

**Impact Probability: Low**

Most admin and storefront forms accepted a text value of any length, while the columns behind them hold 255 characters. A longer value was cut short without a word on MySQL outside strict mode, and failed the save with a database error on PostgreSQL and strict MySQL. The requests now carry the column's limit, so a value that cannot fit is refused with a validation error on its field and nothing is written.

The limits cover the codes, names, titles, url keys, emails, phone numbers and similar fields of the catalog, customer, sales, marketing, CMS, settings and RMA forms, the admin account, the storefront's registration, profile and address forms, and the customer, tax rate and product importers, which report an over-long cell as a row error. Street lines are stored in one column, so the new `Webkul\Core\Rules\AddressLines` rule refuses an address whose lines, joined with `PHP_EOL` as they are stored, run past 255 characters; the admin and storefront address forms and both checkout address requests use it.

What this changes for custom code:

- **An integration that posts to these routes** receives a 422 naming the field, where MySQL used to store a shortened value and PostgreSQL answered with a 500.
- **A form request subclass that replaces `rules()`** without merging the parent's keeps the old, unbounded rules.
- **`AddressLines` is available to a custom address form.**

---

### Product Import Matches SKUs Regardless Of Case

**Impact Probability: Low**

The catalogue treats `ABC-1` and `abc-1` as one SKU, but the product importer compared them as written. On PostgreSQL a row whose SKU differed from an existing product's only in case created a second product beside it, and on MySQL the update rewrote the stored SKU to the file's spelling. The importer now matches SKUs regardless of case, against the catalogue and between the rows of a file: such a row updates the product it matches and keeps that product's stored SKU.

Three more kinds of row are now handled rather than imported as given or failing the import:

- **A url key that is not a slug**, such as one holding a space, a slash or a dot, fails `Webkul\Core\Rules\Slug` with a row error. It used to be imported, leaving a product the storefront could not route to.
- **A row naming an attribute family that does not exist** is reported as such. `Importer::ERROR_SUPER_ATTRIBUTE_CODE_NOT_FOUND` held `attribute_family_code_not_found`, the value of `ERROR_INVALID_ATTRIBUTE_FAMILY_CODE`, so one message replaced the other and an unknown family crashed validation; it now holds `super_attribute_code_not_found`.
- **A step that fails partway is rolled back.** `Webkul\DataTransfer\Helpers\Import::start()`, `link()` and `index()` commit only once the step completes. They used to commit in a `finally` block, so a step that failed with a PHP error kept whatever it had written before failing.

What this changes for custom code:

- **`SKUStorage` keys its entries by the lower-cased SKU**, through the now public `key()`, and `get()` returns the stored spelling under `sku`. A subclass that read `$items` by the raw SKU has to go through `key()`.
- **Two rows whose SKUs differ only in case describe one product**, as two rows with the same SKU always did.

---

### Overlays Follow One Stacking Scale

**Impact Probability: Low**

The `z-index` of each overlay in the admin panel and the storefront had grown one value at a time — the admin header at `10001`, its flash messages at `10003`, the AI image dialog at `10007` — so a new overlay could only be placed by guessing a number above the rest. Both now share one scale:

| Layer | Admin | Storefront |
|---|---|---|
| Header | `10001` → `50` | `10`, unchanged |
| Dropdowns and menus | `10` → `20` | `20`, unchanged |
| Drawer backdrop and panel | `10001` and `10002` → `60` and `70` | `20` and `1000` → `60` and `70` |
| Modal, command palette and image zoomer | `10001` to `10002` → `80` | `10` → `80` |
| Confirmation dialog | `10002` → `90` | `20` → `90` |
| Cookie banner | — | `999` → `50` |
| Flash messages | `10003` → `110` | `1001` → `110` |
| Skip-to-content link | — | `999` → `120` |

What this changes for custom code:

- **An overlay of your own that used a number to clear the old admin header**, such as `z-[10001]`, now sits above dialogs and flash messages as well. Place it on the scale: a drawer at `60` and `70`, a modal at `80`, a confirmation at `90`.
- **Drawers and modals render where they are declared**, not moved to `<body>`, so one inside an ancestor that sets its own `z-index` is held to that ancestor's layer. The storefront's mobile filter bar sits at `5` and raises itself to `60` while one of its drawers is open, through `has-[.z-70:not([style*='display:_none'])]:z-60`; keep that variant in a theme that copies the bar.
- **A theme that overrides one of these components** keeps its own values, and may now stack against the shipped ones differently.

---

### Upload Pickers Check A File Before Sending It

**Impact Probability: Low**

The admin image and video pickers, the admin upload tile and the storefront file picker sent whatever was chosen and left the refusal to the server, which the storefront then showed as a toast. Each now checks the type and size it accepts before the form is sent, and shows that refusal, or the server's, under the field. Every image picker declares the types its field accepts, so an SVG is refused up front wherever the server refuses one, and accepted for locale logos and review attachments, which the server sanitizes.

What this changes for custom code:

- **Review attachments accept a fixed list of types.** The storefront review API took any `image/*` or `video/*`; it now takes BMP, JPEG, PNG, WebP, GIF, SVG, MP4, WebM and QuickTime, so a HEIC or AVIF photo or an Ogg video is refused with a validation error.
- **The admin image and video pickers take `accepted-types` and `max-size`, and the storefront picker `max-size`.** Each is optional and defaults to what the component accepted before — `image/*` for admin images, the product video formats for videos and no size limit — so an existing call keeps working.
- **`admin::app.components.media.videos.allowed-types` is gone.** The videos panel builds its hint from the accepted extensions, so a view that printed the key now shows it raw.
- **`Webkul\Product\ProductVideo` declares its types.** `getVideos(?Product $product): array` replaces the untyped `getVideos($product)`, so a subclass bound in its place has to match. `ProductVideo::FORMATS` maps each accepted extension to its MIME type, read through `getAllowedExtensions()` and `getAllowedMimeTypes()`, which return collections.

---

### The MySQL SSL Option Uses PHP 8.5's Constant

**Impact Probability: Low**

PHP 8.5 deprecates `PDO::MYSQL_ATTR_SSL_CA` in favour of `Pdo\Mysql::ATTR_SSL_CA`, so the shipped `config/database.php` uses the new constant where it exists and falls back to the old one on PHP 8.4:

```php
// Before
PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),

// After, with `use Pdo\Mysql;` at the top of the file
(defined('Pdo\Mysql::ATTR_SSL_CA') ? Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA) => env('MYSQL_ATTR_SSL_CA'),
```

A store that keeps its own `config/database.php` should make the same change to its `mysql` and `mariadb` connections, or PHP 8.5 reports a deprecation each time the configuration is loaded.

---

### Datagrid Actions Check The Permission They Belong To

**Impact Probability: Low**

Four datagrid actions asked for the wrong permission:

| Action | Asked for | Now asks for |
|---|---|---|
| Mass delete on the search terms listing | `marketing.search_terms.delete`, which does not exist | `marketing.search_seo.search_terms.delete` |
| Mass delete on the search synonyms listing | `marketing.search_synonyms.delete`, which does not exist | `marketing.search_seo.search_synonyms.delete` |
| View on the RMA requests listing | `sales.rma.requests.create` | `sales.rma.requests` |
| View on the transactions listing | `sales.shipments.view` | `sales.transactions.view` |

A role granted only some permissions may see one of these actions appear or disappear after the upgrade. Review custom roles under Settings → Roles if a user reports a missing button.

---

### Unreadable SVG Uploads Are Refused

**Impact Probability: Low**

An SVG the sanitizer cannot parse used to be written to disk as an empty file while the upload reported success, leaving a blank image behind. `Webkul\Core\Traits\Sanitizer` now reports whether it could read the file: `sanitizeSVG()` returns `true` once the file is sanitized in place, and `false` after deleting a file it could not parse, keeping the parser's complaints in `$svgSanitizeIssues`.

Every caller refuses the upload rather than keeping the file. Saving a configuration field, a locale logo, a product attribute image or file, or a review attachment now fails with the validation message `core::app.errors.invalid-svg`, and the TinyMCE media endpoint answers with an error. Code that drove any of these and expected an empty file to be stored now receives a validation error instead.

What this changes for custom code:

- **`Sanitizer::sanitizeSVG()` returns `bool`.** A class that overrides it has to declare the return type, and a caller that wants the old behaviour has to ignore the value deliberately.
- **Review attachments are recorded as a batch.** `ProductReviewAttachmentRepository::upload()` stores every file first and records them only once all of them are readable, so one unreadable file leaves neither rows nor files behind.
- **`ProductReviewRepository` takes `ProductReviewAttachmentRepository` in its constructor**, so resolve it through the container rather than building it by hand. Its new `createWithAttachments()` writes the review and its attachments in one transaction, and `Webkul\Shop\Http\Controllers\API\ReviewController` calls that instead of creating the review and uploading the attachments itself — the controller no longer injects `ProductReviewAttachmentRepository`.
- **Configuration saves, locale saves and product updates run in a transaction**, so a refused file rolls the rest of the save back.

---

### An Incomplete Remote Disk Is Not Selected

**Impact Probability: Low**

Choosing Amazon S3 or Cloudflare R2 as the storage driver switched the store onto it straight away, even without the settings it needs, so any page that built a file URL either failed or linked to a file that did not exist. The chosen disk is now selected only once it is complete: a region and bucket for S3, a bucket and endpoint for R2, and an access key and secret for both. Until then the store keeps saving to and serving from the local disk, and the file management screen says the chosen disk is not in use yet. A remote disk that `FILESYSTEM_DISK` names in `.env` is held to the same settings.

What this changes for custom code:

- **A store that reached S3 through an instance role with the key and secret left blank** now stays on the local disk. Enter the access key and secret in the configuration panel.
- **`SupportedFilesystemEnum::requiredDiskSettings()`** names the settings each driver must carry before it is selected.

---

### An SVG That Uses A Custom DTD Entity Is Refused

**Impact Probability: Low**

`enshrined/svg-sanitize` is now `^1.0`, up from `^0.22.0`, which closes a stored XSS where an SVG smuggled a `javascript:` link past the sanitizer by defining a DTD entity whose name collides with an HTML5 character reference (CVE-2026-107380). The sanitizer refuses such a file rather than cleaning it, so Bagisto refuses the upload with `core::app.errors.invalid-svg`, the same way it treats any SVG it cannot read.

The refusal is wider than the attack: **an SVG that references any custom entity is now refused**, including a harmless one.

| The SVG | Before | Now |
|---|---|---|
| No `DOCTYPE` | accepted | accepted |
| A `DOCTYPE` with no internal entities, such as the SVG 1.1 DTD | accepted | accepted |
| Declares an entity but never uses it | accepted | accepted |
| Uses an entity, such as `<!ENTITY brand "Acme">` with `&brand;` in a `<text>` | accepted | **refused** |

Nothing in Bagisto generates such a file, and few drawing tools emit one, so most catalogues are unaffected. If a store does hold one, re-save the file with the entity expanded to its literal text before uploading it again.

---

### ProductReviewRepository Reads Reviews By Customer

**Impact Probability: Low**

`ProductReviewRepository::getCustomerReview()` is now `getCustomerReviews()`, and it takes the customer rather than reading the storefront guard itself, so the repository no longer depends on there being a signed-in customer and can be called from a command, a job or an admin screen. It returns a `LengthAwarePaginator` instead of an untyped value.

```php
// Before
$reviews = $this->productReviewRepository->getCustomerReview();

// After
$reviews = $this->productReviewRepository->getCustomerReviews(
    auth()->guard('customer')->id()
);
```

---

### The Invoice Payment Transaction Is Created By The Controller

**Impact Probability: Low**

Invoicing an order from the admin with *Create Transaction* ticked used to be carried out by `Webkul\Admin\Listeners\Invoice`, which read the request inside the listener. That listener fires for every invoice, including the ones a payment gateway raises with no request behind it, so the check now sits in `Webkul\Admin\Http\Controllers\Sales\InvoiceController::store()` — the one place the form posts to — and the invoice and its transaction are written in a single database transaction.

What this changes for custom code:

- **`Webkul\Admin\Listeners\Invoice::createTransaction()` is gone**, together with the `OrderTransactionRepository` the listener took in its constructor. The listener now only sends the admin notification. `OrderTransactionRepository::createForInvoice()` builds the same row from the invoice.
- **`InvoiceController` takes `OrderTransactionRepository` in its constructor**, so resolve it through the container rather than building it by hand.
- **The invoice carried by `sales.invoice.save.after` no longer has a `can_create_transaction` attribute.** It was never a column, and setting it left the model unsaveable, so saving the invoice again in the same request failed. A listener that read it should read `request()->boolean('can_create_transaction')` itself.

```php
// Before
$this->orderTransactionRepository->create([
    'transaction_id' => md5(uniqid()),
    'status' => $invoice->state,
    'type' => $invoice->order->payment->method,
    'payment_method' => $invoice->order->payment->method,
    'order_id' => $invoice->order->id,
    'invoice_id' => $invoice->id,
    'amount' => $invoice->grand_total,
]);

// After
$this->orderTransactionRepository->createForInvoice($invoice);
```

---

### Total Due Discounts Cancelled Quantities

**Impact Probability: Low**

An order's grand total is left alone when an item is cancelled, so `grand_total - grand_total_invoiced` overstated what was still owed. `Order::getTotalDueAttribute()` and `getBaseTotalDueAttribute()` now take the cancelled quantities off that figure, each in its own currency, and both answer `0` for a cancelled order.

The storefront account page computed this in the template before, and did it wrong in two different ways: the order-currency row subtracted `base_price`, mixing the two currencies, and the base-currency row rendered a base amount with the order's currency code. Both read the accessor now. The admin order view showed the raw `base_total_due` and so disagreed with the storefront; it now agrees.

What this changes for custom code:

- **A store whose order currency differs from its base currency sees different figures** on the admin order view and the storefront account page. They were wrong before.
- **The accessors read `$order->items`**, so eager-load it where you read them in a loop.
- **A template that repeated the old arithmetic should be deleted** rather than kept in step. The cancelled amount is taken at the item price only, as it was before; tax and discount on the cancelled quantity are still not apportioned.

---

### Order Item Ownership Checks Moved Onto The Order

**Impact Probability: Low**

`InvoiceController` and `ShipmentController` each carried a protected `itemsBelongToOrder()` that answered whether every item id the request named belonged to the order being documented. That check now lives on the model, as `Order::ownsItems(array $itemIds)`, so the three sales controllers share one implementation and the refund path performs it too.

```php
// Before
if (! $this->itemsBelongToOrder($order, $itemIds)) {

// After
if (! $order->ownsItems($itemIds)) {
```

**`itemsBelongToOrder()` is gone from both controllers.** A subclass that called it has to call the model method instead; one that only overrides `store()` is unaffected.

---

### A Search Term Is Unique Within A Channel And Locale

**Impact Probability: Low**

`search_terms` carried no unique constraint, and `UpdateCreateSearchTerm` read the row before creating it, so two shoppers searching the same new term both inserted it. The counter then split across the duplicates and the admin listing showed the term twice.

A migration adds `search_terms_term_channel_locale_unique` over `(term, channel_id, locale)`. **It folds existing duplicates into one row first**, so the index can be added to a table that already has them: the earliest `id` survives, `uses` is summed, `results` is taken from the most recently updated row, the first non-empty `redirect_url` is kept and `display_in_suggested_terms` takes the highest value. The rest are deleted.

What this changes for custom code:

- **Recording a search goes through `SearchTermRepository::recordSearch()`**, which increments an existing row atomically and falls back to the increment when its insert loses the race. Code that read the term and then created it hits the constraint instead.
- **Inserting a duplicate now throws** `Illuminate\Database\UniqueConstraintViolationException`.
- **`SearchTermsFactory` appends a discriminator to the term** so it can make more than one row. A test that asserted on the bare word needs the factory's value instead.

---

### Index Jobs Retry A Lock Conflict

**Impact Probability: Low**

The price, inventory, search and catalog-rule index jobs write the same few tables from several workers at once, so the database picks one of them as the victim of a lock cycle sooner or later. Each now retries that write rather than failing the job, using the same `RetriesOnDeadlock` concern the import jobs already used.

What counts as a lock conflict is now the framework's own judgement rather than a pair of MySQL error codes, so **the retry works on PostgreSQL and MariaDB as well as MySQL** — it previously did nothing on PostgreSQL, whose deadlock is `40P01` rather than `1213`.

What this changes for custom code:

- **`RetriesOnDeadlock::isDeadlock()` is gone**, replaced by the framework's `causedByConcurrencyError()`. A class that overrode it to recognise its own error codes no longer has a hook; the framework's detector covers MySQL, MariaDB, PostgreSQL and SQLite.
- **The work a retry wraps has to be safe to run again from the top.** The index rebuilds are, because each recomputes from current state.
- **Bounding how long a job may run is the worker's job, not each job's.** Run `queue:work` with a `--timeout` below the connection's `retry_after`, or the queue hands a still-running job to a second worker. The production images pass `--timeout=60` against the default `retry_after` of 90.
- **`BoundedByRetryAfter` is deleted and no job declares `$timeout`.** The import jobs carried one derived from `retry_after`; they no longer do, so a subclass that read the inherited property has to set its own.

---

### The Production Images Run A Queue Worker And The Scheduler

**Impact Probability: Low**

The images in `docker/production/` ran only the web server, PHP and the bundled database, so with `.env.example`'s `QUEUE_CONNECTION=sync` every queued job — order mail, the post-order price and inventory reindex, search terms, sitemap generation — ran inside the request that dispatched it. Nothing in the image ran Laravel's scheduler either, so unless a cron entry on the host ran it, no task Bagisto schedules ran: not the Omnibus price snapshots, the campaign mail, the overdue invoice reminders, the nightly catalog-rule and price indexing or, where it is switched on, the exchange-rate update.

Supervisor now also runs `queue:work --queue=default,broadcastable`, and the entrypoint sets `QUEUE_CONNECTION` to `database` after the build-time install. Pass `QUEUE_CONNECTION=sync` to the container to go back to running that work inline; the worker then idles.

Supervisor also runs cron, which runs `php artisan schedule:run` every minute as `www-data` from `/etc/cron.d/bagisto`, each task at its time in `APP_TIMEZONE`, which `.env.example` sets to `Asia/Kolkata`. Remove whatever already runs `schedule:run` for the store, whether a cron entry on the host, a sidecar container or a Kubernetes CronJob, or keep it and set `SCHEDULER_AUTOSTART=false` on every container started from the image; otherwise every task runs twice. When several containers share one database, set it on all of them but one, for the same reason. The first runs act on what is already there: an invoice already marked overdue gets its reminder at the next 03:00, and an exchange-rate import switched on under Configuration starts updating the rates.

This changes nothing for an installation that is not built from those images. `.env.example` still ships `sync`, which is what an installation with no worker needs: the work still happens, just inside the request. Such an installation runs the scheduler from its own cron, as before.

---

### The PayPal Standard IPN Places The Order

**Impact Probability: Low**

A PayPal Standard order used to be created only when the buyer came back to the store, so a buyer who paid and closed the tab left the money at PayPal, the cart active and no order — and every one of PayPal's retries failed with a 500. `Webkul\Paypal\Helpers\Ipn` now places the order from the cart named in the notification's `invoice` field when there is none, the way the Stripe, PayU, PhonePe and PayGlocal webhooks already did, under a cache lock so the buyer's return and PayPal's retries cannot produce two orders.

**Check the configured PayPal account before upgrading.** The notification is now accepted only when its `receiver_email` or `business` matches **Configuration → Sales → Payment Methods → PayPal Standard → Business Account**, and only when `mc_currency` matches the currency the order was raised in. A store whose configured address is not the one receiving the money — the shipped default is `test@webkul.com` — had its notifications processed before and will have them refused now.

What this changes for custom code:

- **`Ipn::processIpn()` takes an `array` and returns a `Webkul\Paypal\Enums\IpnStatus`** rather than returning nothing and rethrowing. `StandardController::ipn()` answers with that status's value as JSON, and with a 500 only when PayPal should send the notification again.
- **`Ipn` takes `CartRepository`** as its second constructor argument, so resolve it through the container rather than building it by hand.
- **`payment_status` is read as a `Webkul\Paypal\Enums\PaypalPaymentStatus`**, and the protocol strings the helper compares against are constants on `Ipn` — `VALIDATION_COMMAND`, `VERIFIED_RESPONSE`, `RECURRING_TRANSACTION_TYPE` and `DEFAULT_PAYMENT_TYPE`.
- **`paypal/standard/ipn` runs in the `web` middleware group**, with request forgery prevention removed on the route, which is how every other gateway's webhook is registered. The route name is unchanged.

---

### The Cart Facade Delegates Its Tax And Address Work

**Impact Probability: Medium**

`Webkul\Checkout\Cart` had grown to carry a complete tax engine and the whole cart-address pipeline alongside its own job of holding a cart. Both have moved into collaborators — `Webkul\Checkout\Helpers\CartTax` and `Webkul\Checkout\Helpers\CartAddress` — and `Cart` now delegates to them. Every public method of the facade is unchanged and still does what it did, so storefront and admin code that goes through `Cart::` is unaffected.

What this changes for custom code:

- **The constructor's signature changed.** It now takes `CartRepository`, `CartItemRepository`, `CartPaymentRepository`, `CartAddress`, `CartTax` and `WishlistRepository`. `ProductRepository` is gone — it was never used — and `TaxCategoryRepository`, `CartAddressRepository` and `CustomerAddressRepository` moved to the collaborator that uses them. Code that builds the class by hand rather than resolving it from the container has to be updated; nothing in core does.
- **`Cart::TAX_CALCULATION_BASED_ON_SHIPPING_ORIGIN`, `..._BILLING_ADDRESS` and `..._SHIPPING_ADDRESS` still exist** and still hold the same strings. They now alias `CartTax::BASED_ON_SHIPPING_ORIGIN` and friends, so compare against either.
- **`Cart::BILLING_ADDRESS_FIELDS` and `Cart::SHIPPING_ADDRESS_FIELDS`** are new constants holding the request fields each address is built from, aliasing `CartAddress::BILLING_FIELDS` and `CartAddress::SHIPPING_FIELDS`.
- A subclass that overrode `calculateItemsTax()`, `calculateShippingTax()`, `updateOrCreateBillingAddress()`, `updateOrCreateShippingAddress()` or `customerAddressId()` still works — those remain on `Cart` as delegating methods — but the implementation it may have been copying now lives in the helper.

---

### Cart Signatures Narrowed And `$cart` Is Protected

**Impact Probability: Low**

Several `Cart` methods declared types they could not honour, and the cart property's docblock claimed a type it did not hold.

What this changes for custom code:

- **`addProduct()` returns `Contracts\Cart`** and **`updateItems()` returns `bool`.** Both previously declared `|\Exception` in the union; neither could ever return one, because both throw. Callers already wrap them in `try`/`catch`.
- **`getErrors(): array`** now declares its return type. All four of its branches already returned an array, so no call can start throwing — but a subclass overriding it without a declared return type has to add one.
- **`getOrderAmount(): float`** was `: int` over a `decimal(12,4)` column, which emitted a precision-loss deprecation on every minimum-order check. `int` to `float` is a widening, so a subclass declaring `: int` stays valid.
- **`$cart` is `protected ?Contracts\Cart`**, previously `private` with a `@var Contracts\Cart` docblock that was wrong — the property is null until a cart exists. A subclass that redeclared `private $cart` will now fatal at class load with an incompatible-visibility error rather than quietly shadowing it.

---

### The Cart Answers Instead Of Erroring Without A Cart

**Impact Probability: Low**

A group of public methods dereferenced the cart without checking it was there, so calling any of them before a cart existed raised a PHP error rather than answering. Each now answers with whatever that method already used for "nothing", and no signature changed.

What this changes for custom code:

- `getItemByProduct()` returns `null`, `setCouponCode()` and `removeCouponCode()` return `$this`, `moveToWishlist()` returns `false`, `getOrderAmount()` returns `0.0`, and `setCustomerPersonnelDetails()` does nothing.
- **The four address delegates answer too.** `customerAddressId()` returns `null` and `saveAddresses()` returns without doing anything; `updateOrCreateBillingAddress()` and `updateOrCreateShippingAddress()` throw the same `shop::app.checkout.cart.index.empty-product` exception `updateItems()` already threw, because their return types promise an address they cannot produce. They previously dereferenced the absent cart directly and raised the same null-property error as the methods above.
- Code that relied on catching `Attempt to read property … on null` or `Call to a member function … on null` from these calls has to test the return value instead. The errors they raised were never a documented contract.

---

### Two New Cart Events, And Two That Now Fire More Often

**Impact Probability: Medium**

Every cart event is now dispatched from `Webkul\Checkout\Cart`; the new helpers dispatch nothing. Two cart mutations that announced nothing now do, and two existing pairs fire on more paths than before.

What this changes for custom code:

- **`checkout.cart.destroy.before` and `checkout.cart.destroy.after`** are new, carrying the cart id, and fire from `removeCart()`. The cart's own removal previously announced nothing, while `checkout.cart.delete.*` — which names item removal — made it look as though it did.
- **`checkout.cart.validate.items.before` and `checkout.cart.validate.items.after`** are new, carrying the cart, and fire around `validateItems()`. The `before` event is the only hook that sees the cart before validation removes an invalid item or the cart itself.
- **`checkout.cart.delete.before` and `checkout.cart.delete.after` now also fire when an item moves to the wishlist.** `cartItemRepository->delete()` is reached on that path too, and a listener reconciling cart state was being skipped. A listener that assumed these events meant "removed from the cart and not kept" will now fire for a move as well.
- **`checkout.cart.calculate.shipping.tax.before` and `.after` now fire on every totals collection.** They previously fired only when the cart had a selected shipping rate, a configured shipping tax category and a category that resolved. They now mean "the shipping tax step ran" rather than "shipping tax was calculated", which is what the matching items-tax pair has always meant. A listener that assumed a shipping rate exists has to check.

---

### The Minimum Order Amount No Longer Subtracts Untaxed Tax

**Impact Probability: Medium**

`getOrderAmount()` subtracted the cart's tax from the measured amount whenever **Configuration → Sales → Order Settings → Minimum Order → Include Discount Amount** was on — including when **Include Tax To Amount** was off and no tax had been added in the first place. A cart with a 100.00 subtotal, 10.00 of tax and a 5.00 discount was measured at 85.00 instead of 95.00, so carts between those figures were refused.

With both flags on the measured amount is unchanged, because the subtraction was cancelling the addition above it. Only the "include discount, exclude tax" combination changes.

**Carts that were blocked below your configured minimum may now pass it.** Review the minimum if your store runs that combination.

---

### A Guest Session Will Not Load A Customer's Cart

**Impact Probability: Low**

`initCart()` loaded the cart named by the `cart` session key whenever that cart was active, without checking who owned it. It now also requires the cart to have no `customer_id`, so a stale key can no longer resurrect a cart that belongs to a signed-in customer for a visitor who is not signed in.

`refreshCart()` also drops the session key when the row it points at has gone, rather than leaving the key behind pointing at a deleted cart.

---

### The PayPal Smart Button Verifies Before It Captures

**Impact Probability: Medium**

The Smart Button captured the PayPal order first and checked the amount afterwards, so an order approved against a cheaper cart took the money and was then refused — leaving a charged shopper with no order. The amount and currency are now verified against the cart **before** anything is captured, and the capture is checked again afterwards.

What this changes for custom code:

- **`createOrder` and `captureOrder` return 404 when the method is disabled.** Neither endpoint checked `isAvailable()`, so an order could be placed through a switched-off payment method.
- **A failed call answers with a JSON body.** The controller used to run `json_decode()` over the exception message, which produced the gateway's own JSON for an SDK error and a literal `null` for one of Bagisto's own messages — so a shopper saw a 400 with nothing in it. A non-JSON message is now returned as `{"message": "…"}`, and the storefront shows it instead of a generic failure.
- The approved order must have status `APPROVED` and exactly one purchase unit, in the cart's own currency.

---

### Cart Payments Are Written Through A Repository

**Impact Probability: Low**

`savePaymentMethod()` deleted the existing payment row and created the replacement in two unguarded statements, with `new CartPayment` bypassing the registered proxy.

What this changes for custom code:

- **`Webkul\Checkout\Repositories\CartPaymentRepository`** is new, and the write now goes through it — so a Concord model swap for `CartPayment` is honoured.
- **`Webkul\Checkout\Models\CartPayment` declares `$fillable`** (`method`, `method_title`, `cart_id`). The model was previously fully guarded, so a repository `create()` would have thrown a `MassAssignmentException`.
- **The delete and the insert run in one transaction**, and a request with no `payment.method` returns `false` instead of throwing after the delete had already committed.

---

### An Emptied Cart Is Removed In The Same Request

**Impact Probability: Medium**

`removeItem()` deleted the item row but left the cart holding its already-loaded `items` collection, so the `validateItems()` call inside the very next `collectTotals()` counted the item it had just removed. Removing the last item therefore left an active cart row with no items in it, and the cart was only cleaned up on the following request. The two item relations are now invalidated after the delete, so the emptied cart is removed at once.

What this changes for custom code:

- **`checkout.cart.destroy.before` and `checkout.cart.destroy.after` fire in the request that empties the cart**, not the next one. A listener that assumed it had one more request in which to read the cart no longer does.
- **The two removal endpoints answer `data: null` for a cart that has gone.** `shop.api.checkout.cart.destroy` and `shop.api.checkout.cart.destroy_selected` returned a fully serialised resource for a cart with nothing in it; they now match what `index` already returned, and the storefront reads the empty state from it.
- **`getErrors()` reports `CART_NOT_FOUND` rather than `MINIMUM_ORDER_AMOUNT`** after the last item goes, because there is no longer a zero-total cart left to measure against the minimum.

---

### Stale Tax Is Taken Off When Its Category Goes

**Impact Probability: Medium**

`CartTax` skipped an item whose tax category no longer resolved, leaving `applied_tax_rate`, `tax_percent` and both tax amounts at whatever the last successful pass had written. Because the totals are summed from the item rows after they are reloaded, that dead tax kept being added to `tax_total` and `grand_total` on every collection. Deleting a tax category therefore left carts quietly charging a tax that no longer existed, and the same held for the selected shipping rate.

An item or shipping rate the configured categories no longer resolve is now explicitly untaxed: the rate is cleared, the amounts are zeroed, and the tax-inclusive fields are brought back in line with their net counterparts. An item that was never taxed is left alone rather than written on every pass.

Two further cases are covered. An item's own tax category, its product's and the store's are each tried in turn, and the first that **still resolves** is used — so a deleted category pinned on the item or the product falls through to the next rather than untaxing an item another category would still tax. And the shipping rate's tax is reset before every recalculation, so a rate that stops applying — the address moved to a region the shipping category has no rate for, say — drops its tax the way an item already did, not only when the category itself is deleted.

**Check the totals of any cart whose tax category you have deleted.** They will fall by the tax that was being carried.

---

### Removing A Cart Only Lets Go Of That Cart

**Impact Probability: Low**

`removeCart()` takes the cart to delete as an argument but then cleared the held cart and the `cart` session key unconditionally, whichever cart had been passed. Merging a guest cart on login ends by removing the *guest* cart, so a successful merge left the facade holding nothing while the merged cart was alive and active — and a later `addProduct()` in the same request would start a second active cart for the customer.

Each reset is now conditional on naming the cart being removed: the held cart is dropped only when it is that cart, and the session key only when it points at it. Every caller in core passes either the held cart or one it had just loaded, so nothing else changes.

This also stops `Cart::removeCart()` from an admin screen clearing `session('cart')` in the operator's own storefront session.

---

### The Shipping Estimate Keeps The Rates It Quoted

**Impact Probability: Low**

`estimateShippingMethods()` injects an unsaved address into the cart's `billing_address` and `shipping_address` relations so a destination can be quoted without storing it. Collecting the totals replaces the cart instance, which discarded those relations, so the `Shipping::collectRates()` call that built the response then deleted the existing rate rows and wrote none back. The cart was left with a shipping method and a shipping amount but no rates, and the next collection dropped shipping out of the grand total while still showing the method as chosen.

The address is re-applied after the totals are collected, so the rates survive and the quoted total holds. A custom controller doing the same `setRelation()` trick needs the same re-application after any `Cart::collectTotals()`.

---

### The Cart Survives Its Row Going Mid-Request

**Impact Probability: Low**

A cart row can be deleted between one statement and the next — by a listener, by another request, or by the cart's own validation emptying it. Several methods assumed it could not be.

What this changes for custom code:

- **`collectTotals()` returns early** instead of raising `Attempt to assign property … on null` when the reload part way through finds the row gone. It still returns `$this`.
- **`addProduct()` throws the translated empty-cart message** rather than a `TypeError` from its own return type. A `TypeError` is not an `Exception`, so `catch (\Exception $e)` around an add — as the cart merge and both reorder loops use — did not catch it.
- **`activateCart()` does nothing for an id that resolves to no cart**, instead of throwing `ModelNotFoundException`. Note that `deActivateCart()` is terminal for a guest: it drops the only handle the session had on the cart.
- **`removeItem()` asks the database whether the item is still there**, so removing the same id twice returns `false` the second time instead of raising a PHP error from inside the repository.
- **`OnepageController::storeAddress()` sends the shopper to sign in** rather than erroring when the cart has gone before the address is posted.

---

### Removing Selected Cart Items Validates Its Input

**Impact Probability: Low**

`shop.api.checkout.cart.destroy_selected` looped over `ids` from the request without validating it, so a request with no `ids`, with `ids` that was not a list, or with the same id twice ran the loop anyway — the duplicate removing nothing on its second pass while the endpoint still answered `200`. It now validates `ids` as a required array of **distinct** integers and answers 422, so a repeated id is a validation error rather than a success over a no-op.

The storefront only offers the control when at least one item is selected, and never names the same item twice, so no interface change follows. A custom client that relied on an empty, absent, or duplicate-bearing `ids` being accepted has to stop sending it.

---

### The Cart Session Key Has One Reader

**Impact Probability: Medium**

The `cart` session key had two readers that disagreed. `initCart()` accepted the cart it names only when the row resolved, was active, and had no `customer_id`. `mergeCart()` checked only that the row existed. Nothing ever removed a key whose guard had failed, so a stale key survived every request that met it.

That gap let a login take a cart it should not have. With the key naming a cart that already belonged to another customer, `mergeCart()` fell through to `adoptGuestCart()` and stamped the logging-in customer onto it — **one customer's cart, with their items in it, became another's.** With the key naming a cart an order had already been raised from, the purchased lines were merged back into the new cart. The PayPal IPN is a live route to that state: it runs under the `web` middleware, so it gets its own throwaway session and its `Cart::deActivateCart()` clears *its* session while the buyer's browser keeps the key.

Both readers now go through one guard, which accepts strictly less than `initCart()` did before and forgets the key on every other outcome, so a dead key heals on the request that meets it.

What this changes for custom code:

- **`Webkul\Checkout\Cart::sessionCart()` and `sessionCartId()`** are new `protected` methods. A subclass that overrode the session read by other means should move onto them.
- **A key holding anything other than the object the cart writes is discarded** rather than dereferenced. Reading `->id` off, say, an integer previously threw an `ErrorException` from inside the constructor — before any of the class's own `session()->forget('cart')` lines could run — so the visitor got a 500 on every storefront page until the cookie was cleared. No core writer produces that shape; only third-party code did.
- **`mergeCart()` returns without merging** when the key fails the guard, instead of adopting or merging the cart it names.

This completes [A Guest Session Will Not Load A Customer's Cart](#a-guest-session-will-not-load-a-customers-cart), which fixed the load path only.

---

### The Cart Update Event Carries The Written Item

**Impact Probability: Low**

`updateItems()` dispatched `checkout.cart.update.before` and `checkout.cart.update.after` with the same object. The quantity had been assigned to it, but the repository `update()` that follows fills a *different* instance and its return value was discarded — so both events received one item carrying the new quantity beside the pre-update `total`, `base_total`, `total_incl_tax`, `base_total_incl_tax`, `total_weight`, `base_total_weight` and `additional`. A listener could not tell the two events apart. The row itself was always written correctly.

`.after` now receives the instance the repository wrote. No core listener subscribes to either event, so core behaviour is unchanged; an extension that expected `.after` to hand back the same object it saw in `.before` will now get a different one, carrying the saved values.

`.before` is unchanged and still carries the item with the new quantity assigned but not yet saved, which is what `isItemHaveQuantity()` validates against inventory.

---

### A Buy Now Purchase No Longer Loses The Basket

**Impact Probability: Low**

Buy Now deactivated whatever was in the cart and started a fresh one for the single product. Nothing ever reactivated the displaced cart: `initCart()`'s customer branch requires `is_active = 1`, and its guest branch needs the `cart` session key that `deActivateCart()` drops. **The shopper's basket became unreachable the moment they clicked Buy Now**, whether they completed that purchase, cancelled at the gateway, or simply walked away.

Buy Now now checks out on its own isolated cart yet mirrors the bought product into the shopper's basket. The basket stays the single active cart; a Buy Now creates a separate cart holding only the bought product and checks out on that one, so two Buy Now purchases opened in two tabs are independent carts that do not collide, the way they behave on Amazon. The product is added to the basket as well, so a Buy Now left unfinished — abandoned, or the tab closed — is already sitting in the basket rather than lost, and a Buy Now that completes is taken back out of the basket. Nothing is parked, and nothing is folded back in through a middleware the way an earlier attempt did.

What this changes for custom code:

- **`Webkul\Checkout\Cart::createBuyNowCart(ProductContract $product, array $data)`** is new. It creates a cart marked `is_buy_now` and left inactive, adds the one product to it, mirrors that same product into the shopper's basket, remembers the buy-now cart against the session and returns it. The storefront's Buy Now add calls it in place of the ordinary add.
- **`Webkul\Checkout\Cart::useBuyNowCart(int $cartId)`** is new. It points the facade at a buy-now cart the visitor owns for the current request only, without writing the `cart` session key, so the checkout and the gateway act on that cart while the session's basket pointer stays put. It returns `false` for a cart that is not a buy-now cart this visitor owns.
- **`Webkul\Checkout\Http\Middleware\ResolveBuyNowCart`** is new. It reads a `buy_now` cart id from the request and calls `useBuyNowCart()` before the request reads the cart. It is registered in the **`shop` middleware group** and aliased as **`cart.buy_now`** by `CheckoutServiceProvider`. **Every payment gateway's route group now carries `cart.buy_now`**, so the forward leg to the gateway acts on the buy-now cart; a non-Shop entry point applies the alias to its own routes.
- **The checkout carries the cart in a `buy_now` query parameter, as an encrypted token rather than the raw id.** `Cart::buyNowToken()` encrypts the id (via `Crypt`, keyed on `APP_KEY`) and `Cart::parseBuyNowToken()` reads it back, returning null for a missing or tampered value. `OnepageController::storeOrder()` appends the token to a gateway redirect URL for a buy-now cart (`withBuyNow()`), the checkout page carries it on every request, and the `cart.buy_now` middleware decodes it. So the sequential id is never exposed and the token cannot be forged; ownership is still checked on top of it.
- **A migration adds a nullable `is_buy_now` boolean to `cart`**, defaulting to 0, and the `Cart` model casts it to boolean. `Cart::BUY_NOW_CARTS_KEY` (`buy_now_cart_ids`) is the session key holding the buy-now cart ids a guest session has started, so a guest's ownership is recognised before they sign in.
- **A buy-now cart begun by a guest who then signs in is handed to that customer.** `mergeCart()` adopts the session's buy-now carts to the customer (`adoptBuyNowCarts()`) alongside the usual basket adoption, so a Buy Now started before signing in can still be checked out afterwards. A buy-now cart belongs to the guest session that created it or to the customer whose id it carries, and one visitor can never drive another's.
- **`deActivateCart()` now drops the `cart` session key only when that key names the cart being deactivated.** Placing a buy-now order deactivates the buy-now cart, and this keeps that from dropping the shopper's basket pointer. The other callers run after an order exists and are unaffected.
- **`setCart()` never points the `cart` session key at a buy-now cart.** A gateway that resolves a guest's buy-now cart by its own reference and places the order can no longer orphan the basket pointer through the session.
- **A completed buy now is taken back out of the basket.** `Webkul\Checkout\Cart::removeBuyNowItemsFromBasket()` is new, and a listener on `checkout.order.save.after` (registered in the Checkout `EventServiceProvider`) calls it for every order: when the order's cart is a buy-now cart, the bought quantity is subtracted from the basket the Buy Now mirrored into, so a finished Buy Now leaves the basket as it was while an unfinished one stays in it. The basket is found by the customer's id for a signed-in shopper and by the session for a guest. The one case it cannot reach is a guest who pays through a redirect gateway and never returns, so only the webhook places the order: with no session, that guest's mirrored item lingers in the basket until they remove it.
- **A gateway places a buy-now order even though its cart is inactive.** Stripe, PayPal, PayU, PayGlocal and PhonePe refused a cart that was not active before turning a paid checkout into an order; that check now also admits a buy-now cart (`! is_active && ! is_buy_now`), so an online payment for a Buy Now becomes an order while a genuinely abandoned cart is still refused. Duplicate orders are still held off by the existing per-cart lock and the order-already-placed lookup, not by that check. Razorpay has no such check and reaches its buy-now cart through the `cart.buy_now` middleware; it and PayPal Standard carry the `buy_now` token onto their return URL, their return leg having no other handle on the cart.
- **A replayed buy now order is not placed twice.** `OnepageController::storeOrder()` now returns the order a buy-now cart already has rather than creating a second one, the way the gateways do. A buy-now cart stays reachable by its token even after it is deactivated, so a resubmitted Cash on Delivery buy now would otherwise order twice; an ordinary cart is unaffected, since it goes inactive and is no longer resolved at all. The checkout page guards the same way — `OnepageController@index` sends a shopper whose buy-now cart already has an order to that order's success page rather than a fresh checkout, so pressing Back after a Buy Now does not reopen a working checkout for the purchased product.

A Buy Now the shopper cancels or abandons leaves the bought product in the basket, so nothing is lost and there is nothing to restore. Its own inactive buy-now cart is left behind too, reachable only by its token and otherwise ignored.

---

### The Checkout API Enforces Guest Checkout

**Impact Probability: Low**

The **Allow Guest Checkout** setting, and the rule that a downloadable product needs an account, were enforced only by the checkout page, so a guest who called the checkout API directly could save an address and place an order with guest checkout turned off. `Webkul\Checkout\Cart::requiresSignInToCheckout()` is new and states the rule once — guest checkout off, no cart, a downloadable product, or a product whose **Guest Checkout** attribute is off — and the checkout page, the address and order steps of `Webkul\Shop\Http\Controllers\API\OnepageController`, the PayPal Smart Button and the redirect leg of every bundled gateway all use it.

What this changes for custom code:

- **A guest is refused at the order step, not only the address step.** `storeOrder()` sends a guest who has to sign in to the sign-in page, buy now token kept, before any payment redirect is issued or order created, so a cart that changed after its address was saved is still held to the rule.
- **Every bundled gateway checks it before the shopper pays.** The redirect legs of Stripe, PayU, Razorpay, PayGlocal, PhonePe and PayPal Standard send a guest who has to sign in back to the checkout page, buy now token kept, which then sends them to sign in; the Smart Button refuses before it captures. Their return, callback and webhook legs are left alone: by then the money has moved, and refusing would charge the shopper for no order.
- **A custom gateway should do the same.** Call `Cart::requiresSignInToCheckout()` on the leg that sends the shopper to pay, or before you capture, never after the payment has been taken.
- A headless client that checked out as a guest while guest checkout was off is now answered with the sign-in redirect.

---

### Admin Requests Are Recognised By Their Leading Path Segment

**Impact Probability: Low**

Five places decided whether a request was for the admin panel, and they could disagree about the same URL. The theme loader and the view finder took any URL containing `{admin_url}/` for an admin request, wherever the segment appeared. The exception handler matched the path against `{admin_url}/*`, and maintenance mode let through any path that merely began with the admin URL's letters. Only the image cache's template registry read the leading path segment. The theme loader, the view finder, the exception handler and the template registry now call one helper, `is_admin_request(?Request $request = null)`, which is true for the admin URL and every path under it, and false for any request when `APP_ADMIN_URL` is empty, and maintenance mode lets exactly those paths through. The storefront's catch-all route calls the helper too, so a path under the admin URL that no admin route matches answers not found rather than with a storefront page.

| Request, with `APP_ADMIN_URL=admin` | Before | Now |
|---|---|---|
| `/admin/catalog/products` | admin | admin |
| `/cache/large/products/admin/shoe.png`, a storefront path with the segment further down | admin themes and views, storefront error page | storefront |
| `/administration`, a storefront page, while the channel is under maintenance | let through | held back like any other storefront page |
| `/admin/shoes`, where `shoes` is a storefront category and no admin route matches | 301 to `/shoes` | not found |

An `APP_ADMIN_URL` written with slashes, such as `/backend/`, now works too. The theme loader and the view finder used to look for `/backend//` and the exception handler for `/backend//*`, so the panel loaded the storefront's theme: its login page rendered with it, and every page past the login answered with the storefront's not found page.

What this changes for custom code:

- **`TemplateRegistry::isAdminRequest()` is gone.** A subclass that called it calls the helper instead; one that overrode it to change which requests use only the core image templates overrides `currentTheme()`.
- **A route that nests the admin segment further down its path is a storefront request**, such as `/api/admin/...`, where the theme loader and the view finder used to treat it as an admin one. Register a route that needs the admin theme under the admin URL itself.
- **`Webkul\Core\Http\Middleware\PreventRequestsDuringMaintenance` no longer adds `{admin_url}*` to `$except`**, and no longer overrides the constructor. It returns `{admin_url}` and `{admin_url}/*` from `getExcludedPaths()`, which `php artisan down` also writes into the down file, so the page `down --render` serves before the application boots lets the admin panel through as well. A subclass that read the pattern from `$except` reads `getExcludedPaths()` instead, and one that overrides that method calls the parent, or the admin panel answers 503 during maintenance. With `APP_ADMIN_URL` empty, maintenance mode used to let every request through; it now holds back the storefront and the panel alike, so list the admin's address under the channel's allowed IPs.
- **A product whose url key falls under the admin URL cannot be shown**, such as one imported as `admin/office-chair`: its storefront link answers not found, since every path there belongs to the admin panel. The importer now refuses such a key, since a slash is not part of a slug, but one imported earlier is still there, so look for one in `product_flat.url_key` and change it. Run `php artisan responsecache:clear` after upgrading too, or the page cache keeps serving what it stored for those paths until it expires.

```php
// Before
if ($this->isAdminRequest()) {

// After
if (is_admin_request()) {
```

---

### Maintenance Mode Answers A JSON Request With A 503

**Impact Probability: Low**

While the store was down with `php artisan down --redirect` or `--render`, a request that expects JSON, such as the storefront's own API calls or a mobile app's, was redirected or handed the HTML page as a browser is. It now gets the 503 itself, as Laravel's own middleware answers it. A browser's page request is answered as before.

The error handler also keeps an HTTP exception's headers now, which it dropped while `APP_DEBUG` is off, so a 503 carries the `Retry-After` and `Refresh` that `--retry` and `--refresh` set, for a page and for JSON alike.

---

### Core Image Templates Are Checked And Built By The Container

**Impact Probability: Low**

A template in `config/imagecache.php` that the image cache could not apply — a class that no longer exists or has no `applyFilter()` method, a closure, a number — was skipped without a word, so `cache/{template}/{path}` served the full-size original, cached for the image lifetime like any resized copy. Those entries are now checked the way a theme's always were: each is reported, at most once an hour, and skipped. `small`, `medium` and `large` then fall back to the package's own classes in `Webkul\ImageCache\Templates`, which also stand in for any of the three the file leaves out, and any other name answers not found.

| Entry in `config/imagecache.php` | Before | Now |
|---|---|---|
| `'small' => App\Gone::class`, a class that no longer exists | the full-size original, nothing logged | reported, and 100 × 100 from `Webkul\ImageCache\Templates\Small` |
| `'small' => fn ($image) => $image->cover(120, 120)` | the full-size original, nothing logged | reported, and 100 × 100 from `Webkul\ImageCache\Templates\Small` |
| `'thumb' => App\Gone::class` | the full-size original, nothing logged | reported, and not found |
| no `medium` entry | not found | 300 × 300 from `Webkul\ImageCache\Templates\Medium` |

Template classes, core and theme alike, are now built by the container rather than with `new`, so a filter's constructor may type-hint what it needs, and binding a template class to a subclass replaces it.

What this changes for custom code:

- **An object in `imagecache.templates` is no longer applied.** Register its class name instead. A configuration holding an object or a closure cannot be cached by `php artisan config:cache` in any case.
- **The fallback is not the storefront's sizing.** The package's classes crop to 100 × 100, 300 × 300 and 600 × 600, while `Webkul\Shop\CacheFilters`, which the shipped `config/imagecache.php` names, size product, category, swatch and carousel images each their own way. Fix the entry the log names rather than leaving the fallback in place.
- **A constructor the container cannot satisfy**, such as `__construct(int $width)`, is reported through `Webkul\ImageCache\Exceptions\UnprocessableImage` naming that parameter, and its images answer not found. Give the parameter a default, or bind it with `$this->app->when(YourTemplate::class)->needs('$width')->give(...)`.
- **`TemplateRegistry::core()` returns the checked templates**, with the package's own filled in, rather than the raw `imagecache.templates` array, and the protected `isValid()` takes a nullable theme code, which is null for a core entry.
- **`TemplateRegistry` is resolved once per request or job** and checks each template entry once, again only when its configuration changes, rather than for every image url a page builds, so an override of `isValid()` runs once per entry. Bind a subclass with `$this->app->scoped(TemplateRegistry::class, YourRegistry::class)` to keep that; one bound with `bind()` checks the templates again each time it is resolved.
- **A template name in `config/imagecache.php` may hold only letters, digits, `-` and `_`**, as a theme's always had to, now that `@` separates a theme in the url, as in `small@fashion`. An entry such as `'large@2x'` or `'thumb.v2'`, which worked before, is now reported and answers not found, so rename it.

---

### The Image Cache Reports A Disk It Cannot Read

**Impact Probability: Low**

The image cache read the default disk through `Storage::get()`, which swallows a failed read unless the disk sets `throw`, so a remote disk with bad credentials or an unreachable endpoint answered every image not found and logged nothing. It now reads through the disk's driver, and when a read fails it asks the disk whether the file exists. A file that is simply missing stays a silent 404. A file the disk holds but cannot read, or a disk that cannot answer, is reported as `Webkul\ImageCache\Exceptions\UnreadableImage`, at most once an hour per disk and operation.

What this changes for custom code:

- **A disk configured with `'throw' => true` no longer turns a missing image into a 500**, since the read goes through the driver whatever the disk's `throw` and `report` settings.
- **A disk with `'report' => true` no longer logs a missing image**, since a plain miss is no longer a failure.
- **An S3 user without `s3:ListBucket`, or any S3-compatible store that answers 403 for a missing key, has each miss reported** as a disk that cannot answer, once an hour. Grant the permission to keep misses silent.

---

### The Appearance Preview Names Its Theme In Image Urls

**Impact Probability: Low**

The preview renders on the admin host, so its images were cut with the theme of the channel that host resolves to, and a template only the previewed theme defines answered not found. While previewing, every resized image url now names the previewed theme in its template segment, as in `cache/small@fashion/...`, which the image cache cuts as that theme does on any host; `original` and `download` urls stay bare. The preview's product and category carousels pass `preview_theme` to the storefront catalog API, which honours it only for an admin holding the `appearance.sections` permission and never caches the answer. Storefront urls are unchanged.

What this changes for custom code:

- **A theme that overrides `shop::home.index`**, or a section that calls the catalog API itself, should merge `$catalogQuery ?? []` into its API url as the shipped view does, or its carousels keep the host channel's images in the preview. Only the preview passes `$catalogQuery`, to `shop::home.index` and the views it includes, so a Blade component builds it from `app(TemplateRegistry::class)->pinnedTheme()`, as `[PreviewImageTheme::PARAMETER => $theme]` when that theme is not null.
- **A theme or extension that builds an image url by hand**, as `url('cache/'.$template.'/'.$path)`, should call `image_url($path, $template)` instead, as the admin layouts and `ThemeStorage::resizedUrl()` now do. A hand-built url misses the theme the preview pins and breaks on a store that moves `imagecache.route` or turns it off. `image_url()` follows both, and returns null while the route is off, so add `?? Storage::url($path)` where the image must still show.
- **`ImageCacheController::getTemplate()` is gone.** The controller resolves the url segment through `TemplateRegistry::resolve()`, which returns the template name and the theme to cut it for.
- **`TemplateRegistry::currentTheme()` honours a theme pinned on the request** under `TemplateRegistry::PINNED_THEME`, and looks an installed theme up by its exact code rather than as a config path.

---

### Image Search Uploads Are Filed By Day And Pruned

**Impact Probability: Low**

The storefront image search kept every upload in `product-search/` on the default disk for good, so the folder grew with every search. An upload now goes to `search-images/{date}/`, one folder for each day, and the new `search-images:prune` command, scheduled daily at 00:05, deletes the folder of every day before today, along with the old `product-search/` folder. The search results page still shows the image for the rest of the day it was uploaded. When a folder cannot be deleted, as when cron runs as a different user from the web server that wrote it, the command fails, naming it in its output and in the log.

What this changes for custom code:

- **Run Laravel's scheduler**, `php artisan schedule:run` every minute from cron, or the uploads are never pruned; the images in `docker/production/` run it already. Run `php artisan search-images:prune` yourself to prune them by hand.
- **Code that read uploads from `product-search/`** reads them from `Webkul\Product\Repositories\SearchRepository::SEARCH_IMAGES_DIRECTORY` and the day's subfolder instead.

---

### The Maximum Upload Size Helper Returns Kilobytes

**Impact Probability: Low**

`core()->getMaxUploadSize()` returned PHP's `upload_max_filesize` as `php.ini` spells it, such as `2M`, and ignored `post_max_size`, so it could name a size PHP would refuse. It now returns the largest upload PHP accepts as an integer number of kilobytes, whichever of the two settings is lower.

What this changes for custom code:

- **Code that displays the value** adds its own unit, because `2M` is now `2048`.
- **Code that parsed the shorthand** uses the number directly.
- **The product videos panel** no longer reads this helper for its hint. It shows `product_video()->getMaxUploadSize()`, the limit the upload is actually held to.

## Upgrading To v2.5.0 From v2.4

### High Impact Changes

- [Laravel 13 and PHP 8.4](#laravel-13-and-php-84)
- [Configuration Files You Maintain Yourself](#configuration-files-you-maintain-yourself)
- [Search Architecture Refactored to Engine-Agnostic Design](#search-architecture-refactored-to-engine-agnostic-design)
- [Tailwind CSS Upgraded from v3 to v4](#tailwind-css-upgraded-from-v3-to-v4)

### Medium Impact Changes

- [Relocated Configuration Codes](#relocated-configuration-codes)
- [Storefront Breadcrumbs Moved Into the Shop Package](#storefront-breadcrumbs-moved-into-the-shop-package)
- [Storage Directories Renamed](#storage-directories-renamed)
- [Route Names Are snake_case](#route-names-are-snake_case)
- [Translation Keys Are kebab-case](#translation-keys-are-kebab-case)
- [Theme Section Media Are Stored As Bare Paths](#theme-section-media-are-stored-as-bare-paths)
- [Image Processing Moved to Laravel's Image Component](#image-processing-moved-to-laravels-image-component)
- [Remote Storage Drivers](#remote-storage-drivers)
- [PostgreSQL Support](#postgresql-support)

### Low Impact Changes

- [The Omnibus Package](#the-omnibus-package)
- [The Phone Field Is Named Phone Everywhere](#the-phone-field-is-named-phone-everywhere)
- [Blade View Paths Are kebab-case](#blade-view-paths-are-kebab-case)
- [Product Image Size and Placeholder Settings Removed](#product-image-size-and-placeholder-settings-removed)
- [Snake_case Methods Renamed on the Core Helper](#snake_case-methods-renamed-on-the-core-helper)
- [CoreConfigRepository Helpers Renamed](#coreconfigrepository-helpers-renamed)
- [Catalog Rule Jobs No Longer Declare a Batch Size](#catalog-rule-jobs-no-longer-declare-a-batch-size)
- [Magic AI Model Lists Follow the Providers' Current Models](#magic-ai-model-lists-follow-the-providers-current-models)

> [!NOTE]
> We strive to document every potential breaking change. However, as some of these alterations occur in lesser-known sections of Bagisto, only a fraction of them may impact your application.

### Before You Start

Bagisto is distributed as a full Laravel application rather than as a package inside one, so an upgrade means bringing your copy of the application files up to the new release and reconciling anything you changed. Nothing republishes them for you.

1. **Move to PHP 8.4.** Part of the dependency tree now requires it, so `composer install` aborts on 8.3 rather than resolving to older packages.

2. **Back up the database and `storage/`.** Several of this release's migrations rewrite existing rows in place — they rename codes in `core_config`, move Magic AI settings off retired models, rename two RMA statuses, and move uploads into their new directories. Where a `down()` exists it reverses the shape, not a snapshot, and the Magic AI one cannot be reversed at all.

3. **Plan for maintenance mode.** The migrations rewrite configuration that requests read and move uploads on disk, so the store should be down for the duration. The sequence below opens with `php artisan down` and closes with `php artisan up`.

> [!WARNING]
> Do not run `php artisan bagisto:install` on an existing store. It is the fresh-install command and calls `db:wipe` followed by `migrate:fresh` — it will destroy your data. An upgrade only ever runs `php artisan migrate`.

### The Upgrade Itself

Start by bringing your application files up to the new release, reconciling anything you changed. The root files that carry changes are `composer.json`, `composer.lock`, `.env.example`, `artisan`, `public/index.php`, `bootstrap/app.php`, `bootstrap/providers.php`, `phpunit.xml`, `config/` and `database/migrations/`. [Configuration Files You Maintain Yourself](#configuration-files-you-maintain-yourself) covers `config/` file by file.

Then run:

```bash
# Take the store down
php artisan down

# Install the new dependency tree
composer install

# Run the migrations
php artisan migrate --force

# Rebuild the Admin, Shop and Installer bundles, each from its own package directory
(cd packages/Webkul/Admin && rm -rf node_modules package-lock.json && npm install && npm run build)
(cd packages/Webkul/Shop && rm -rf node_modules package-lock.json && npm install && npm run build)
(cd packages/Webkul/Installer && rm -rf node_modules package-lock.json && npm install && npm run build)

# Clear every cached config, route, view and compiled service
php artisan optimize:clear

# Bring the store back up
php artisan up
```

Tailwind 4 changes the dependency set rather than extending it, which is why each bundle is rebuilt from a clean `node_modules` rather than installed over the old one.

If you run Elasticsearch, rebuild the product index afterwards — the flag name changed, see [Search Architecture Refactored to Engine-Agnostic Design](#search-architecture-refactored-to-engine-agnostic-design). A cluster that needs credentials has to have them re-entered in the admin first, as [Elasticsearch connection settings are now recorded in the admin](#elasticsearch-connection-settings-are-now-recorded-in-the-admin) explains, or the reindex cannot reach it:

```bash
php artisan indexer:index --type=search --mode=full
```

Then verify:

```bash
php artisan bagisto:version
php artisan migrate:status
```

`bagisto:version` should report 2.5.x, and every migration should read `Ran`. Finally load the storefront home page, a category, a product page and the admin dashboard. The home page is worth loading first: it renders the theme sections whose stored paths the migrations rewrote.

---

### Laravel 13 and PHP 8.4

**Impact Probability: High**

Bagisto v2.5 runs on Laravel 13 and requires **PHP 8.4**. The committed `composer.lock` resolves on PHP 8.4.1 or newer, below 8.5.

```diff
- "php": ">=8.3 <8.5",
- "laravel/framework": "^12.0",
+ "php": "^8.4",
+ "laravel/framework": "^13.0",
```

#### Dependencies that moved with it

| Package | v2.4 | v2.5 |
|---------|------|------|
| `laravel/framework` | `^12.0` | `^13.0` |
| `laravel/tinker` | `^2.10` | `^3.0` |
| `laravel/ai` | `^0.2.2` | `^0.7.0` |
| `kalnoy/nestedset` | `^6.0` | `^7.0` |
| `prettus/l5-repository` | `^2.6` | `^4.0` |
| `konekt/concord` | `^1.16` | `^1.18` |
| `intervention/image` | `^2.4\|^3.0` | `^4.2` |
| `spatie/laravel-responsecache` | `^7.4` | `^8.4` |
| `spatie/laravel-sitemap` | `^7.3` | `^8.0` |
| `pestphp/pest` | `^3.0` | `^5.0` |
| `pestphp/pest-plugin-laravel` | `^3.0` | `^5.0` |
| `phpunit/phpunit` | `^11.0` | `^13.0` |
| `barryvdh/laravel-debugbar` | `^3.8` | `^4.3` |

One dependency is new: `league/flysystem-aws-s3-v3` (`^3.0`), which backs the S3 and Cloudflare R2 disks described under [Remote Storage Drivers](#remote-storage-drivers).

If you depend on any of these directly, check their own upgrade notes — the majors here are not drop-in. Bagisto's own Magic AI code needed no change for the `laravel/ai` bump, but that library is still pre-1.0, so custom code written against it should be re-checked.

#### PHP 8.4: implicitly nullable parameters

PHP 8.4 deprecates an implicitly nullable parameter — a typed parameter defaulting to `null` without the type being nullable. Bagisto's own code is clean, but custom packages often are not:

```diff
- public function handle(Product $product, string $locale = null)
+ public function handle(Product $product, ?string $locale = null)
```

#### Entry-point stubs

`artisan` and `public/index.php` had stayed on the pre-Laravel-11 shape and are now the current ones. If you have not customised them, copy the versions from this release. If you have, the change is that the HTTP and console kernels are no longer resolved by hand:

```diff
- $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
- $status = $kernel->handle($input = new ArgvInput, new ConsoleOutput);
- $kernel->terminate($input, $status);
+ $status = $app->handleCommand(new ArgvInput);
```

#### Renamed names that still answer to the old ones

Laravel 13 renamed a handful of things Bagisto's skeleton files use. Laravel keeps the old spelling working for every one of them — as a config fallback, a deprecated method or a subclass — so these are tidying rather than a break. They are listed so a file you maintain yourself can be brought in line.

> [!WARNING]
> Bagisto's own SMTP transport, `Webkul\Core\Mail\Transport\DynamicMailTransport`, still reads `mail.mailers.smtp.encryption`, which the new `config/mail.php` no longer defines. If you take the new file and your encryption came only from `MAIL_ENCRYPTION`, set it at `Configuration → Emails → SMTP`, or the mailer connects without TLS.

| Where | Old | New |
|---|---|---|
| `config/logging.php` | `channels.daily.days` | `max_files` |
| `config/logging.php` | `channels.stderr.with` | `handler_with` |
| `config/mail.php` | `mailers.smtp.encryption` | `scheme` |
| `config/services.php` | `postmark.token` | `key` |
| `bootstrap/app.php` | `$middleware->validateCsrfTokens(...)` | `$middleware->preventRequestForgery(...)` |
| `config/sanctum.php` | `Illuminate\Foundation\Http\Middleware\ValidateCsrfToken` | `...\PreventRequestForgery` |

Options Laravel 13 added are now present rather than implied: the `deferred`, `background` and `failover` queue connections, the `storage` and `failover` cache stores, redis retry backoff and `persistent`, a sqlite `transaction_mode`, a `monthly` log channel, `retry_after` on the failover and roundrobin mailers, and `session.serialization`.

> [!IMPORTANT]
> `session.serialization` is set to `php`, not the `json` that a fresh Laravel 13 application defaults to. `json` is the safer choice — it closes off gadget-chain attacks if `APP_KEY` leaks — but it cannot read sessions written the old way. Switch it once you can accept every session being invalidated.

---

### Configuration Files You Maintain Yourself

**Impact Probability: High**

`config/` ships as part of the application, so an upgrade does not touch it — your files stay exactly as they are. Most of the changes below are additive and cost you nothing if you skip them, but two are not: `config/responsecache.php` is a different shape now, and `config/image.php` no longer has a reader.

| File | What changed | If you skip it |
|---|---|---|
| `config/responsecache.php` | Restructured for responsecache v8 — see the key map below | **Full Page Cache breaks.** Bagisto falls back to `responsecache.cache.lifetime_in_seconds` when no lifetime is saved at `Configuration → Cache Management`, and that key does not exist in the old shape, so cached responses are given a lifetime of zero |
| `config/image.php` → `config/images.php` | The driver setting moved to the file the framework reads, and the key changed | **Image processing falls back to `gd`** whatever `config/image.php` says; nothing reads that file any more |
| `bootstrap/providers.php` | `OmnibusServiceProvider` added | The Omnibus package does not load |
| `config/concord.php` | `Webkul\Omnibus\Providers\ModuleServiceProvider` added | The Omnibus model is not registered |
| `config/cache.php` | `default` moved from `file` to `database`; `storage` and `failover` stores added; `serializable_classes` set | Nothing — your `.env` value still wins. See the note below before copying Laravel 13's own version of this file |
| `config/filesystems.php` | `r2` disk added, `report` keys added, `serve` commented out on the `private` disk | The Cloudflare R2 driver has no disk to configure, and the `private` disk keeps serving its files through temporary URLs |
| `config/logging.php`, `config/mail.php`, `config/services.php`, `config/queue.php`, `config/session.php`, `config/database.php`, `config/sanctum.php` | The Laravel 13 renames and additions listed above | Nothing — the old names still resolve, apart from the SMTP encryption noted above |
| `config/broadcasting.php` | Replaced with Laravel 13's own version: `default` reads `BROADCAST_CONNECTION` (it read the pre-Laravel 11 `BROADCAST_DRIVER`, which `.env.example` never mentioned, so broadcasting could not be switched on at all), and `reverb` and `ably` connections were added | Broadcasting stays off however `.env` is set. If you had worked around this by setting `BROADCAST_DRIVER`, rename it to `BROADCAST_CONNECTION` |
| `config/imagecache.php` | `cache_driver` removed | Nothing — the key is simply unread |
| `config/purify.php` | Serializer store default follows the new cache default | Nothing — your `.env` value still wins |
| `config/repository.php` | Unchanged since v2.4.12; earlier 2.4 releases differ in comments only | Nothing. Do not bother replacing it |

#### `config/responsecache.php` key map

```diff
- 'cache_store'               => ...    + 'cache' => ['store'               => ...]
- 'cache_lifetime_in_seconds' => ...    + 'cache' => ['lifetime_in_seconds' => ...]
- 'cache_tag'                 => ...    + 'cache' => ['tag'                 => ...]
- 'cache_bypass_header.name'  => ...    + 'bypass' => ['header_name'        => ...]
- 'cache_bypass_header.value' => ...    + 'bypass' => ['header_value'       => ...]
- 'add_cache_time_header'     => ...    + 'debug'  => ['enabled'            => ...]
- 'cache_time_header_name'    => ...    + 'debug'  => ['cache_time_header_name' => ...]
- 'cache_age_header_name'     => ...    + 'debug'  => ['cache_age_header_name'  => ...]
- 'add_cache_age_header'      => ...    (removed — `debug.enabled` now gates every debug header)
- 'serializer' => DefaultSerializer::class
+ 'serializer' => JsonSerializer::class
```

v8 also adds `debug.cache_status_header_name`, `debug.cache_key_header_name` and an `ignored_query_parameters` list that keeps UTM, `gclid` and `fbclid` parameters from splitting the cache. Take the file from this release rather than patching yours key by key.

#### A note on `config/cache.php`

Bagisto sets `serializable_classes` to `true`. Laravel 13's own skeleton ships it as `false`, which blocks every object during unserialization. Bagisto's repository layer — the `CacheableRepository` trait on `Webkul\Core\Eloquent\Repository`, which roughly a hundred repositories extend — caches Eloquent models and collections, and `false` would hand them back as `__PHP_Incomplete_Class`. Omitting the key entirely behaves as it always did, so an untouched v2.4 `config/cache.php` is safe; the danger is copying Laravel 13's version in wholesale.

The shipped default for `CACHE_STORE` also moved from `file` to `database`, and a new root migration creates the `cache` and `cache_locks` tables `php artisan migrate` needs for it. An existing `.env` almost certainly pins `CACHE_STORE` already, in which case nothing changes.

#### Environment file

`.env.example` gained `AWS_URL`, `AWS_ENDPOINT` and the seven `R2_*` variables for the new storage drivers. None of them are required — the disks are configurable from the admin instead — and no variable was removed or renamed, so an existing `.env` needs no edit to keep working.

It also gained `BROADCAST_CONNECTION` and the `REVERB_*` and `PUSHER_*` blocks those connections read. `BROADCAST_CONNECTION` ships as `null`, which leaves broadcasting off and keeps the admin panel from loading any websocket client; setting it to `reverb` or `pusher` is what turns the live order notifications in the admin notification bell on.

**Enable it together with a queue worker.** `QUEUE_CONNECTION` ships as `sync`, which broadcasts inline inside the request that placed the order. `Webkul\Notification\Listeners\Order` logs a broadcaster failure instead of letting it propagate, so an unreachable websocket server cannot fail a checkout — but a server that hangs rather than refusing the connection still holds the shopper's request open. In production point `QUEUE_CONNECTION` at `database` or `redis` and run a worker for the queue the notification events declare:

```bash
php artisan queue:work --queue=broadcastable
```

---

### Relocated Configuration Codes

**Impact Probability: Medium**

Admin → Configuration was reorganised, and two settings moved to the page they belong to. A migration carries the stored values across, so nothing is lost and no manual database work is needed:

| Before | After |
|---|---|
| `catalog.products.storefront.buy_now_button_display` | `catalog.products.product_view_page.buy_now_button_display` |
| `sales.checkout.my_cart.summary` | `sales.checkout.mini_cart.summary` |

Custom code that reads either code is not migrated for you:

```diff
- core()->getConfigData('sales.checkout.my_cart.summary')
+ core()->getConfigData('sales.checkout.mini_cart.summary')
```

The search settings moved too, and are covered in the search section below.

---

### Storefront Breadcrumbs Moved Into the Shop Package

**Impact Probability: Medium**

The storefront breadcrumb trails no longer live in the application. `routes/breadcrumbs.php` was deleted and its trails now ship inside the package that owns them, at `packages/Webkul/Shop/src/Routes/breadcrumbs.php`, registered by `ShopServiceProvider`. Every trail keeps its name, so a view calling `<x-shop::breadcrumbs name="orders" />` needs no change.

**Delete your `routes/breadcrumbs.php`.** `config/breadcrumbs.php` still points `files` at it, and the package loads its own trails regardless — so a file left in place registers the same names twice and `Diglactic\Breadcrumbs\Manager::for()` throws `DuplicateBreadcrumbException` on the storefront pages that render a breadcrumb:

```
Diglactic\Breadcrumbs\Exceptions\DuplicateBreadcrumbException: Breadcrumb name "home" has already been registered
```

That `files` key is deliberately left alone, because it stays useful as an extension point: a `routes/breadcrumbs.php` holding only your **own** trail names still loads and is the supported way to add breadcrumbs without touching the package. To change a trail Bagisto already defines, override it in a package of your own rather than redefining the name.

---

### Storage Directories Renamed

**Impact Probability: Medium**

The directories under `storage/app/public` and `storage/app/private` are now plural, kebab-case names, and a record's files sit under the record rather than in a directory of their own:

| Before | After |
|---|---|
| `product/{id}` | `products/{id}` |
| `category/{id}` | `categories/{id}` |
| `channel/{id}` | `channels/{id}` |
| `review/{id}` | `reviews/{id}` |
| `attribute_option` | `attribute-options` |
| `configuration` | `configurations` |
| `product_downloadable_links/{productId}` | `products/{productId}/downloadable-links` and `downloadable-samples` |
| `rma/{id}`, `rma-conversation/{messageId}` | `rmas/{id}/images` and `rmas/{id}/conversations/{messageId}` |

A migration moves the files and rewrites every stored path — product images and videos, attribute values, category logos and banners, channel logos and favicons, review attachments, swatches, configuration uploads, downloadable files and RMA attachments. A row whose file has already gone is left pointing at the new location, and a directory that still holds unreferenced files is kept rather than deleted.

Custom code that builds one of these paths itself is not migrated for you:

```diff
- $file->store('product/'.$product->id)
+ $file->store('products/'.$product->id)
```

Code that decides behaviour from a path string needs the same attention, and a grep for the old directory name will not find it. Bagisto's own image filters matched `'/category'` to pick category dimensions, which stopped matching `categories` and silently fell back to the slider size.

---

### Route Names Are snake_case

**Impact Probability: Medium**

Every hyphenated route name is now snake_case. URLs are unchanged — only the name passed to `route()`:

```diff
- route('admin.sales.rma.requests.send-message')
+ route('admin.sales.rma.requests.send_message')
```

Fifty-six names changed, among them `admin.sales.rma.custom-fields.*`, `admin.configuration.search-engines.test-connection`, `shop.customers.account.gdpr.pdf-view`, `customer.social-login.callback` and `paypal.smart-button.create-order`. A module that names a route as a string — in a controller, a Blade view, an ACL entry or a menu — has to use the new spelling.

---

### Translation Keys Are kebab-case

**Impact Probability: Medium**

Every remaining underscored translation key is now kebab-case, across all 22 locales:

```diff
- trans('admin::app.eu_withdrawal.view.received_at')
+ trans('admin::app.eu-withdrawal.view.received-at')
```

A theme or module that overrides one of these keys, or reads it with `trans()`, must be updated. Note the deliberate split from the route names above: the same feature is `admin.sales.eu_withdrawals.index` as a route and `admin::app.eu-withdrawal.…` as a translation key.

Keys whose segment is data rather than a name keep their own casing — currency codes such as `seeders.core.currencies.AED` and locale codes such as `pt_BR`.

---

### The Phone Field Is Named Phone Everywhere

**Impact Probability: Low**

The one customer phone number was labelled three different ways. Every key that names it is now `phone`, in all 22 locales, and the label reads as the locale's own word for it:

```diff
- trans('shop::app.checkout.onepage.address.telephone')
- trans('admin::app.customers.customers.index.create.contact-number')
- trans('shop::app.customers.account.orders.invoice-pdf.contact')
+ trans('shop::app.checkout.onepage.address.phone')
+ trans('admin::app.customers.customers.index.create.phone')
+ trans('shop::app.customers.account.orders.invoice-pdf.phone')
```

The unused `shop::app.customers.account.orders.invoice-pdf.contact-number` is gone. Keys that name a different field keep their own wording — an inventory source's `contact-number`, the shipping origin's, and the contact form's `phone-number`.

---

### Blade View Paths Are kebab-case

**Impact Probability: Low**

`shop::customers.account.downloadable_products` was the last view path carrying an underscore, and is now `downloadable-products`. A theme that publishes or overrides that view has to move it to the new path:

```diff
- resources/themes/<theme>/views/customers/account/downloadable_products/index.blade.php
+ resources/themes/<theme>/views/customers/account/downloadable-products/index.blade.php
```

The route name stays `shop.customers.account.downloadable_products.index`, as route names are snake_case, and the `view_render_event` names the view fires are unchanged so existing listeners keep working.

---

### Theme Section Media Are Stored As Bare Paths

**Impact Probability: Medium**

Theme sections used to record an upload as `storage/themes/...` and a link as a whole URL on the store's domain. Neither survived a change of domain or a move to a remote disk. Sections now store the bare path — `themes/...` — and resolve it when the page is rendered.

**Nothing converts what is already stored, and nothing needs to.** Every spelling a section has ever recorded is understood when it is read, so a store upgrades without a data migration and without a maintenance window for one:

| Stored before | Read as |
|---|---|
| `storage/themes/...` | the path `themes/...` |
| A whole URL on this store's own domain | a link resolved against the site serving the request |
| `src="storage/..."` or `src="/storage/..."` in authored markup | the URL the upload is served from |

Re-saving a section in Appearance rewrites it to the current spelling. Nothing obliges you to, and a store that never touches its sections keeps working.

#### If you override a section view

A view that built its own URLs from the stored value will now build them from a string that no longer contains `storage`. The storefront carousel is the clearest case:

```diff
- <img src="{{ $image['image'] }}"
-      srcset="{{ str_replace('storage', 'cache/large', $image['image']) }} 1280w, ...">
+ @php $resolved = bagisto_theme_storage()->imageUrls($image['image'] ?? null); @endphp
+ <img src="{{ $resolved['url'] }}"
+      srcset="{{ $resolved['srcset']['large'] }} 1280w, ...">
```

`bagisto_theme_storage()` returns `Webkul\Theme\ThemeStorage`, which resolves a stored path against whichever disk the store is on:

| Method | Returns |
|---|---|
| `url($path)` | The URL the original is served from |
| `resizedUrl($path, $size)` | The URL of one resized copy — `small`, `medium` or `large` |
| `imageUrls($path)` | `['url' => ..., 'srcset' => ['small' => ..., 'medium' => ..., 'large' => ...]]` |
| `mediaReference($path)` | The reference to write into authored markup, resolved as the page renders |
| `resolveMarkup($markup)` | Authored markup with every reference in it resolved to the URL it is served from |
| `embedUrl($path)` | A stored path as a root-relative URL on a local disk |
| `normalize($path)` | The stored value reduced to a disk path, tolerating an old `storage/` prefix |

`bagisto_asset()` is unchanged and still resolves what a theme *ships*; `bagisto_theme_storage()` resolves what it *stores*.

#### Uploads inside authored markup are references

A static content section used to have the upload's URL written into its HTML when the file was added, which froze the store's directory into the markup. An install served from a subdirectory — `example.com/shop/public` — then asked for `/storage/...` at the domain root and got nothing. The editor now writes a reference instead, and it is resolved against the site serving the page each time the section renders:

```html
<img src="__media__/themes/default/sections/8/hero.webp" alt="">
```

**A theme that renders section markup itself must resolve it.** Nothing else changes for a theme that uses the core view.

```diff
- {!! $data['html'] !!}
+ {!! bagisto_theme_storage()->resolveMarkup($data['html']) !!}
```

Do the same for `$data['css']`, which may carry a reference inside `url(...)`.

**There is no migration, and none is needed.** `resolveMarkup()` also resolves the `/storage/...` form written before this release, so markup already in the database keeps working and gains the same directory independence. Re-saving a section in Appearance rewrites it to a reference; nothing obliges you to.

The upload endpoint changed with it. `POST admin/appearance/sections/{id}/media` now answers with `ref` where it used to answer with `url`, so a custom editor calling it reads the new key:

```diff
- this.write(`<img src="${response.data.url}" alt="" />`);
+ this.write(`<img src="${response.data.ref}" alt="" />`);
```

`path` is unchanged, and an image field still records the bare path rather than a reference — only markup authored by hand carries one.

#### Seeded section media was filed under the wrong section

A section's uploads live under `themes/{theme}/sections/{id}`, and both the delete observer and the routine that clears unreferenced files act on that directory. The demo content the installer seeds did not follow it: the markup of the section with id 5 pointed at `sections/8`, id 6 at `sections/10`, id 8 at `sections/12` and id 10 at `sections/4`. Only the image carousel lined up.

**On a store seeded before this release, deleting one of those sections deletes another one's images.** Removing the section with id 8 clears `sections/8`, which is where the section with id 5 keeps its pictures. Editing a section has the same effect, because the unreferenced files are cleared as it is saved.

The seeder now files each upload under the section that owns it, so a **fresh install is unaffected**. Anything uploaded through Appearance was always filed correctly — this is seeded demo content only.

To repair a store that already has it, move each file to the section that references it and repoint the reference. Run this once, with the store in maintenance mode:

```php
// php artisan tinker
use Illuminate\Support\Facades\Storage;
use Webkul\Theme\Models\Section;

foreach (Section::with('translations')->get() as $section) {
    $home = 'themes/'.$section->theme_code.'/sections/'.$section->id;

    foreach ($section->translations as $translation) {
        foreach (['options', 'draft_options'] as $column) {
            if (! is_array($translation->{$column})) {
                continue;
            }

            $encoded = json_encode($translation->{$column});

            preg_match_all('#sections\\\\/(\d+)\\\\/([^"\\\\]+)#', $encoded, $matches, PREG_SET_ORDER);

            foreach ($matches as [$whole, $directory, $file]) {
                if ((int) $directory === (int) $section->id) {
                    continue;
                }

                $from = 'themes/'.$section->theme_code.'/sections/'.$directory.'/'.$file;

                if (Storage::exists($from) && ! Storage::exists($home.'/'.$file)) {
                    Storage::move($from, $home.'/'.$file);
                }

                $encoded = str_replace('sections\\/'.$directory.'\\/'.$file, 'sections\\/'.$section->id.'\\/'.$file, $encoded);
            }

            $translation->{$column} = json_decode($encoded, true);
        }

        $translation->save();
    }
}
```

It moves the files rather than the directories, because the directory a section should move into is often one another section is already using. Run it before deleting or editing any of the seeded sections. The directories it empties can then be removed:

```php
foreach (Storage::directories('themes') as $theme) {
    foreach (Storage::directories($theme.'/sections') as $directory) {
        if (empty(Storage::files($directory))) {
            Storage::deleteDirectory($directory);
        }
    }
}
```

---

### Image Processing Moved to Laravel's Image Component

**Impact Probability: Medium**

Laravel 13 ships its own image component, so Bagisto no longer maintains a wrapper around Intervention Image. Code that resizes or re-encodes images now uses `Illuminate\Image`.

> [!NOTE]
> Intervention Image has **not** gone away — Laravel's `gd` and `imagick` drivers are built on it, so it remains a dependency and is now required at `^4.2`. What changed is that Bagisto no longer writes against its API.

#### Removed Image Classes

These were part of `webkul/imagecache` and were unreachable from the application — nothing resolved or instantiated them. They modelled Intervention's API (`brightness()`, `gamma()`, `colorize()`, `pixelate()`, `pad()`), which Laravel's component does not provide, so they were removed rather than rewritten:

| Removed | Replacement |
|---------|-------------|
| `Webkul\ImageCache\ImageCache` | None. Use `Illuminate\Image\ImageManager` (`image_manager()` or the `Image` facade). |
| `Webkul\ImageCache\CachedImage` | `Illuminate\Image\Image` |
| `Webkul\ImageCache\HashableClosure` | None. |

If your package referenced any of them, move to Laravel's component.

#### API Changes

`image_manager()` still exists, but now returns `Illuminate\Image\ImageManager` rather than Intervention's:

```diff
- image_manager()->read($uploadedFile)->encodeByExtension('webp');
+ image_manager()->fromUpload($uploadedFile)->toWebp()->toBytes();

- image_manager()->read($path)->encodeByMediaType();
+ image_manager()->fromPath($path)->toBytes();
```

Reading is now explicit about its source — `fromPath()`, `fromUpload()`, `fromBytes()`, `fromUrl()`, `fromStorage()`, `fromStream()`, `fromBase64()` — instead of one `read()` that guessed. Encoding is `toWebp()`, `toJpeg()`, `toPng()` and so on, followed by `toBytes()`.

Cache filters and templates type-hint the new image class:

```diff
- use Intervention\Image\Interfaces\ImageInterface;
+ use Illuminate\Image\Image;

- public function applyFilter(ImageInterface $image): ImageInterface
+ public function applyFilter(Image $image): Image
```

`cover()`, `contain()`, `crop()`, `resize()`, `scale()`, `rotate()`, `blur()`, `sharpen()`, `grayscale()` and the flips carry the same names, so filter bodies usually need no change.

The same change applies to the image cache templates a theme registers under `customize.image_cache.templates` in `config/themes.php`. A template, there or in `config/imagecache.php`, has to be a class with a public `applyFilter()` method; a closure is no longer applied.

#### Configuration

The driver is now read from `config/images.php`, under a new key:

```diff
- // config/image.php
- 'driver' => 'gd',

+ // config/images.php
+ 'default' => env('IMAGE_DRIVER', 'gd'),
```

Delete `config/image.php` and add `config/images.php`. Supported drivers are still `gd` and `imagick`.

`config/imagecache.php` stays, minus its `cache_driver` key, which nothing read.

#### Composer

```diff
- "intervention/image": "^2.4|^3.0",
+ "intervention/image": "^4.2",
```

The `dont-discover` entry for `intervention/image` can go — v4 ships no Laravel service provider to discover.

---

### Remote Storage Drivers

**Impact Probability: Medium**

Amazon S3 and Cloudflare R2 can now be chosen at `Configuration → File Management`. The local disk remains the default and an upgraded store keeps using it, so this is opt-in.

Three things are worth knowing before you opt in:

- The chosen driver is applied at boot by `Webkul\Core\Filesystem\StorageConfigurator`, which sets `filesystems.default`. **Once a driver is recorded, it wins over `FILESYSTEM_DISK`.** With nothing recorded — the state every upgraded store is in — the environment is left alone.
- Nothing copies existing files. Switching the disk changes where *new* uploads go; the media already under `storage/app/public` has to be moved across yourself, or the store will serve broken images.
- Sized images keep going through the `cache/{template}/{path}` route on S3 and R2, which reads the file through the disk. That covers product images, category logos and banners, swatches, and every theme template `image_urls()` builds, where 2.4 linked each size to the stored file on a remote disk.

If you maintain your own `config/filesystems.php`, add the `r2` disk from this release. `league/flysystem-aws-s3-v3` arrives with `composer install` and backs both drivers; the enum that describes them refuses a driver whose adapter is missing rather than failing at upload time.

---

### The Omnibus Package

**Impact Probability: Low**

A new first-party package, `Webkul\Omnibus`, records per-channel lowest-price snapshots for EU Omnibus Directive compliance. It is **off by default** (`catalog.products.omnibus.is_enabled`, falling back to `OMNIBUS_ENABLED`), so an upgraded store behaves exactly as before until it is switched on.

Being a new package, it needs the three registrations any Bagisto package needs. If you have not customised these files, taking them from the release is enough:

```diff
  // composer.json
+ "Webkul\\Omnibus\\": "packages/Webkul/Omnibus/src",

  // bootstrap/providers.php
+ OmnibusServiceProvider::class,

  // config/concord.php
+ Webkul\Omnibus\Providers\ModuleServiceProvider::class,
```

Run `composer dump-autoload` if you edited `composer.json` by hand. `php artisan migrate` creates the `product_omnibus_prices` table.

Once enabled, the package leans on the scheduler — `omnibus:snapshot-prices` every fifteen minutes and `omnibus:purge-old-snapshots` daily — so `php artisan schedule:run` has to be running on cron. History accumulates from the first snapshot onward, so the storefront shows a 30-day low only once thirty days of snapshots exist.

---

### PostgreSQL Support

**Impact Probability: Medium**

Bagisto now runs on PostgreSQL 16 alongside MySQL 8.0 and MariaDB 10.11, and CI covers all three. Existing MySQL and MariaDB installations are unaffected and need no action.

> [!NOTE]
> Three dozen migrations changed in this release for PostgreSQL's sake — `json` columns declared as `jsonb`, `boolean` flags that hold more than two values declared as `tinyInteger`, an index check that reads its prefix from `DB`, a nullable `category_translations.url_path`, and a `CONCAT()` rewritten through `db_grammar()`. Every one of them edits a migration that already ran on your store, so `php artisan migrate` will not replay them and there is nothing to do. They shape fresh installs only.

Custom code, however, has to survive on either engine. Two rules cover most of it:

```diff
// LIKE is case-insensitive on MySQL and case-sensitive on PostgreSQL
- ->where('name', 'like', "%{$term}%")
+ ->where('name', db_grammar()->caseInsensitiveLike(), "%{$term}%")
```

```diff
// MySQL coerces "" to 0/NULL; PostgreSQL rejects it outright
+ public function setSpecialPriceAttribute($value)
+ {
+     $this->attributes['special_price'] = $value === '' ? null : $value;
+ }
```

Beyond those: every non-aggregated column in a `SELECT` must appear in `GROUP BY`, `CAST(... AS CHAR)` truncates to one character so use `VARCHAR(255)`, and `DB::raw()` inside `updateOrCreate()` fails on insert. Boolean columns need a `'boolean'` cast to come back consistently from both drivers.

The production Docker images ship in all three flavours — see [`docker/production/README.md`](docker/production/README.md).

---

### Search Architecture Refactored to Engine-Agnostic Design

**Impact Probability: High**

Bagisto v2.5 replaces the tightly-coupled Elasticsearch search infrastructure in the `Product` package with an engine-agnostic design using the Strategy and Manager patterns. Another engine (e.g., Algolia, Pinecone) plugs in behind the same contracts, needing only a case in the core `SearchEngineEnum` — see [Adding a Custom Search Engine](#adding-a-custom-search-engine).

> [!IMPORTANT]
> If your store searches with Elasticsearch and its credentials live only in `.env`, read [Elasticsearch connection settings are now recorded in the admin](#elasticsearch-connection-settings-are-now-recorded-in-the-admin) below before you upgrade. This is the one part of the refactor that can take a working store offline.

#### Removed Search Classes

The following classes have been **deleted**:

| Removed | Replacement |
|---------|-------------|
| `Webkul\Product\Repositories\ElasticSearchRepository` | `Webkul\Product\Services\Search\Engines\ElasticSearchEngine` |
| `Webkul\Product\Jobs\ElasticSearch\UpdateCreateIndex` | `Webkul\Product\Jobs\Search\IndexProducts` |
| `Webkul\Product\Jobs\ElasticSearch\DeleteIndex` | `Webkul\Product\Jobs\Search\DeleteProducts` |
| `Webkul\Product\Helpers\Product` | See "Renamed Methods" below |

If your custom code imports any of these classes, update the imports to their replacements.

#### Removed Methods

| Removed | Replacement |
|---------|-------------|
| `ProductRepository::setSearchEngine(string)` | `ProductRepository::setSearchContext(SearchContextEnum)` |

#### Renamed Methods

| Old | New |
|-----|-----|
| `Product::formatElasticSearchIndexName(channel, locale)` | `ElasticSearchEngine::formatIndexName(channel, locale)` |

The `Webkul\Product\Helpers\Product` class has been deleted. Its only method moved to `ElasticSearchEngine`, unchanged, so index names are the same and no reindex is required for the rename alone:

```diff
- use Webkul\Product\Helpers\Product;
- Product::formatElasticSearchIndexName($channelCode, $localeCode);
+ use Webkul\Product\Services\Search\Engines\ElasticSearchEngine;
+ ElasticSearchEngine::formatIndexName($channelCode, $localeCode);
```

#### New Enums

Four enums in `Webkul\Product\Enums` replace the hardcoded search-related strings:

**`SearchEngineEnum`** — search driver values:
- `SearchEngineEnum::DATABASE` (`'database'`)
- `SearchEngineEnum::ELASTIC` (`'elastic'`)

**`SearchContextEnum`** — search context values:
- `SearchContextEnum::STOREFRONT` (`'storefront'`)
- `SearchContextEnum::ADMIN` (`'admin'`)

**`SearchEngineStatusEnum`** — the verdict of a connection probe: `available`, `unreachable`, `unauthorized`, `incompatible`, `misconfigured`.

**`ElasticAuthEnum`** — how the store authenticates to Elasticsearch: `none`, `basic`, `api_key`, `cloud_api_key`, `cloud_basic`.

#### New Contracts

Three contracts define the engine abstraction:

- `Webkul\Product\Contracts\SearchEngine` — search operations (`search`, `getSuggestions`, `getMaxPrice`, `findBySlug`)
- `Webkul\Product\Contracts\SearchIndexer` — indexing operations (`indexBatch`, `deleteBatch`, `reindexFull`)
- `Webkul\Product\Contracts\SearchEngineConnection` — optional, for an engine reached over a network (`configure`, `probe`, `describesRecorded`). An engine that needs nothing to reach, such as the database, simply does not implement it.

#### New Services

| Class | Purpose |
|-------|---------|
| `Services\Search\SearchEngineManager` | Centralizes all config resolution — single source of truth for which engine/driver is active |
| `Services\Search\Engines\DatabaseEngine` | `SearchEngine` implementation for database mode |
| `Services\Search\Engines\ElasticSearchEngine` | `SearchEngine` implementation for Elasticsearch |
| `Services\Search\Indexers\ElasticSearchIndexer` | `SearchIndexer` implementation wrapping the existing `Helpers\Indexers\ElasticSearch` |
| `Services\Search\Indexers\NullIndexer` | No-op `SearchIndexer` for database mode (eliminates config guards) |
| `Services\Search\Connections\ElasticConnection` | `SearchEngineConnection` for Elasticsearch — applies the admin settings and probes the cluster |
| `Services\Search\SearchEngineAvailability` | Probes an engine and caches the verdict, keyed per engine |
| `Services\Search\SearchEngineConfigurator` | Applies every connectable engine's recorded settings at boot |
| `Services\Search\SearchEngineOptions` | The shared option list behind the three engine selects |

#### Search Migration Steps

1. **Update search engine config checks:**

   All scattered `core()->getConfigData('catalog.products.search.engine')` checks are now centralized in `SearchEngineManager`. If your custom code checks the search engine config directly, use the manager instead:

   ```diff
   - if (core()->getConfigData('catalog.products.search.engine') == 'elastic') {
   -     $searchEngine = core()->getConfigData('catalog.products.search.storefront_mode');
   - }
   - $this->productRepository->setSearchEngine($searchEngine ?? 'database');
   + use Webkul\Product\Enums\SearchContextEnum;
   + $this->productRepository->setSearchContext(SearchContextEnum::STOREFRONT);
   ```

   For admin context:

   ```diff
   - if (
   -     core()->getConfigData('catalog.products.search.engine') == 'elastic'
   -     && core()->getConfigData('catalog.products.search.admin_mode') == 'elastic'
   - ) {
   -     $searchEngine = 'elastic';
   - }
   - $this->productRepository->setSearchEngine($searchEngine ?? 'database');
   + use Webkul\Product\Enums\SearchContextEnum;
   + $this->productRepository->setSearchContext(SearchContextEnum::ADMIN);
   ```

2. **Update job dispatches:**

   ```diff
   - use Webkul\Product\Jobs\ElasticSearch\UpdateCreateIndex;
   - use Webkul\Product\Jobs\ElasticSearch\DeleteIndex;
   + use Webkul\Product\Jobs\Search\IndexProducts;
   + use Webkul\Product\Jobs\Search\DeleteProducts;

   - UpdateCreateIndex::dispatch($productIds);
   + IndexProducts::dispatch($productIds);

   - DeleteIndex::dispatch($productIds);
   + DeleteProducts::dispatch($productIds);
   ```

   The new jobs use `SearchEngineManager` internally. When the master engine is `database`, the `NullIndexer` handles the call as a no-op — no config guards needed in your code.

3. **Update `ElasticSearchRepository` usage:**

   ```diff
   - use Webkul\Product\Repositories\ElasticSearchRepository;
   + use Webkul\Product\Services\Search\Engines\ElasticSearchEngine;
   ```

   If you were calling `ElasticSearchRepository` methods directly, resolve the engine through the manager instead of naming the class, so the store's own configuration decides which one you get:

   ```diff
   - $results = $this->elasticSearchRepository->search(...)
   + $engine = app(SearchEngineManager::class)->engine(SearchContextEnum::STOREFRONT);
   + $results = $engine->search($params, $options);
   ```

4. **Update Artisan indexer commands:**

   The `indexer:index` command now uses `search` instead of `elastic` as the type flag:

   ```diff
   - php artisan indexer:index --type=elastic --mode=full
   + php artisan indexer:index --type=search --mode=full
   ```

5. **Update `Product::formatElasticSearchIndexName()` calls:**

   ```diff
   - use Webkul\Product\Helpers\Product;
   - $index = Product::formatElasticSearchIndexName($channelCode, $localeCode);
   + use Webkul\Product\Services\Search\Engines\ElasticSearchEngine;
   + $index = ElasticSearchEngine::formatIndexName($channelCode, $localeCode);
   ```

6. **Update the config check in a custom DataGrid:**

   A DataGrid that decides for itself whether to search with Elasticsearch should ask the manager rather than reading the config codes, which have moved:

   ```diff
   - if (
   -     core()->getConfigData('catalog.products.search.engine') != 'elastic'
   -     || core()->getConfigData('catalog.products.search.admin_mode') != 'elastic'
   - ) {
   + use Webkul\Product\Enums\SearchContextEnum;
   + use Webkul\Product\Enums\SearchEngineEnum;
   + use Webkul\Product\Services\Search\SearchEngineManager;
   +
   + $manager = app(SearchEngineManager::class);
   +
   + if ($manager->resolveDriver(SearchContextEnum::ADMIN) === SearchEngineEnum::DATABASE) {
         parent::processRequest();
         return;
     }
   ```

   The query itself is unchanged. `Webkul\Core\Facades\ElasticSearch` is still the supported way to issue a raw Elasticsearch query, and the core `ProductDataGrid` still uses it — only the decision of *whether* to reach for it moved behind the manager.

7. **Reading configuration through the manager:**

   ```php
   use Webkul\Product\Enums\SearchContextEnum;
   use Webkul\Product\Enums\SearchEngineEnum;
   use Webkul\Product\Services\Search\SearchEngineManager;

   $manager = app(SearchEngineManager::class);

   if ($manager->isExternalEngineEnabled()) {
       // An engine other than the database is switched on
   }

   if ($manager->resolveDriver(SearchContextEnum::STOREFRONT) === SearchEngineEnum::ELASTIC) {
       // This context searches with Elasticsearch
   }
   ```

   `engine(SearchContextEnum)`, `indexer()` and `getMasterEngine()` round out the API.

8. **Update stored configuration codes:**

   Search settings have moved out of Catalog into a **Search Engines** section of their own, at `Configuration → Search Engines`. The stored `core_config` codes move with them, and a migration carries existing values across:

   | Before | After |
   |---|---|
   | `catalog.products.search.engine` | `search_engines.general.settings.engine` |
   | `catalog.products.search.admin_mode` | `search_engines.general.products.admin_mode` |
   | `catalog.products.search.storefront_mode` | `search_engines.general.products.storefront_mode` |
   | `catalog.products.search.min_query_length` | `search_engines.elastic.settings.min_query_length` |
   | `catalog.products.search.max_query_length` | `search_engines.elastic.settings.max_query_length` |

   A new `search_engines.general.settings.enabled` switch now gates every external engine — when it is off, both contexts search the database whatever the modes say. The migration turns it on for any store that already had a non-database engine selected, so an upgrade keeps searching the way it did before.

   The two context modes also accept an empty value meaning *use the default engine*, so a store no longer has to repeat its engine choice in three places.

   Read them through `SearchEngineManager` rather than by code, as in step 7 — its `ENABLED_KEY`, `ENGINE_KEY`, `ADMIN_MODE_KEY` and `STOREFRONT_MODE_KEY` constants are the supported reference.

#### Elasticsearch connection settings are now recorded in the admin

Host, credentials, authentication type and index prefix can be set at `Configuration → Search Engines → Elasticsearch`, and `SearchEngineConfigurator` applies them over `config/elasticsearch.php` at boot.

> [!WARNING]
> This is not purely additive, and it is the one step an Elasticsearch store must act on.
>
> `ElasticConnection::configure()` returns early only while the store has recorded **no** Elasticsearch setting at all. The migration in step 8 records `search_engines.elastic.settings.min_query_length` and `max_query_length` for any store that had saved the old catalog search page — which is every store that turned Elasticsearch on from the admin. From then on, `configure()` runs in full: it sets `elasticsearch.connection` from the recorded authentication type, and **nulls out the credentials that type does not read**.
>
> With the credential fields still empty after the upgrade, the authentication type resolves to *none*, which means the `default` connection with `user` and `pass` cleared. A store whose `ELASTICSEARCH_CONNECTION` was `api` or `cloud`, or whose cluster is behind `ELASTICSEARCH_USER` / `ELASTICSEARCH_PASS`, will stop being able to reach it.
>
> **After migrating, open `Configuration → Search Engines → Elasticsearch`, set the authentication type, re-enter the host and credentials, and use Test Connection.** The `ELASTICSEARCH_*` variables remain the fallback for anything you leave blank, so a cluster reached anonymously over the default connection needs nothing.

Changing the index prefix here has the same effect as changing `ELASTICSEARCH_INDEX_PREFIX`: it renames the indices the store reads, so reindex with `php artisan indexer:index --type=search --mode=full` afterwards.

#### Adding a Custom Search Engine

To add a new search engine (e.g., Algolia):

1. Implement `Webkul\Product\Contracts\SearchEngine`:

   ```php
   class AlgoliaEngine implements SearchEngine
   {
       public function search(array $params, array $options): array { /* ... */ }
       public function getSuggestions(?string $query): ?string { /* ... */ }
       public function getMaxPrice(array $params = []): float { /* ... */ }
       public function findBySlug(string $slug): ?int { /* ... */ }
   }
   ```

2. Implement `Webkul\Product\Contracts\SearchIndexer`:

   ```php
   class AlgoliaIndexer implements SearchIndexer
   {
       public function indexBatch(array $products): void { /* ... */ }
       public function deleteBatch(array $productIds): void { /* ... */ }
       public function reindexFull(): void { /* ... */ }
   }
   ```

3. Add a case to `SearchEngineEnum`. PHP enums cannot be extended, so this is the one change to core code — the manager resolves the stored engine through `SearchEngineEnum::tryFrom()`, and an unknown value falls back to the database:

   ```php
   case ALGOLIA = 'algolia';
   ```

4. Register named bindings in your service provider:

   ```php
   $this->app->singleton('product.search.engine.algolia', AlgoliaEngine::class);
   $this->app->singleton('product.search.indexer.algolia', AlgoliaIndexer::class);
   ```

   The `SearchEngineManager` resolves your engine once the stored engine matches the enum case and `search_engines.general.settings.enabled` is on.

5. If your engine is reached over a network, implement `Webkul\Product\Contracts\SearchEngineConnection` and bind it as well. This is what gives it settings in the admin and a working Test Connection button; an engine without one is treated as always available.

   ```php
   class AlgoliaConnection implements SearchEngineConnection
   {
       public function configure(array $overrides = []): void { /* Push stored settings into config() */ }
       public function probe(array $overrides = []): array { /* Return ['status' => SearchEngineStatusEnum::AVAILABLE->value, ...] */ }
       public function describesRecorded(array $overrides): bool { /* Do these values match what is stored? */ }
   }
   ```

   ```php
   $this->app->singleton('product.search.connection.algolia', AlgoliaConnection::class);
   ```

   `configure()` runs at boot for every bound connection, so keep it cheap and read `core_config` directly rather than through a repository — the table may not exist yet on a fresh install. Return early when nothing is recorded, so the environment file stays in charge of an unconfigured store. `probe()` must return a `status` drawn from `SearchEngineStatusEnum`; anything else it returns is passed through to the admin as detail. `describesRecorded()` lets the Test Connection button tell a trial of unsaved values from a test of the saved ones — both `configure()` and `probe()` take the same `$overrides` array for that purpose.

6. Add a configuration group keyed by the enum value, so the settings land on their own page:

   ```php
   ['key' => 'search_engines.algolia', 'name' => '...engines.algolia', 'icon' => '...', 'sort' => 3],
   ['key' => 'search_engines.algolia.settings', 'fields' => [/* App id, api key, ... */]],
   ```

   > [!IMPORTANT]
   > Keep the `settings` segment. `SystemConfig::getDefaultConfig()` strips the **first** segment of a
   > config key and looks the rest up in `config()`, so `search_engines.algolia.<field>` would resolve
   > against a `config/algolia.php` if one existed and silently override your declared default.

7. Add the engine's label at `admin::app.configuration.index.search-engines.engines.algolia` in all 22 locales. It names the option in every engine select and titles the settings page.

The status strings under `search-engines.test-connection.statuses.*` take an `:engine` placeholder, so they read correctly for your engine without being touched.

---

### Tailwind CSS Upgraded from v3 to v4

**Impact Probability: High**

Bagisto v2.5 upgrades the `Admin`, `Shop`, and `Installer` frontend stacks from Tailwind CSS v3 to v4. v4 is a ground-up rewrite that replaces the PostCSS pipeline with an official Vite plugin, moves configuration from JavaScript to CSS, and renames several utility classes. Any custom theme, extension package, or Blade override that ships its own Tailwind classes will need updates.

Official upgrade reference: https://tailwindcss.com/docs/upgrade-guide.

#### Removed Files

The following files have been **deleted** from each of the three frontend packages:

| Removed | Reason |
|---------|--------|
| `packages/Webkul/Admin/tailwind.config.js` | v4 uses CSS-first configuration (`@theme`, `@utility`, `@custom-variant` in `app.css`). |
| `packages/Webkul/Shop/tailwind.config.js` | Same as above. |
| `packages/Webkul/Installer/tailwind.config.js` | Same as above. |
| `packages/Webkul/Admin/postcss.config.cjs` | `@tailwindcss/vite` replaces the PostCSS pipeline; no PostCSS config is needed. |
| `packages/Webkul/Shop/postcss.config.cjs` | Same as above. |
| `packages/Webkul/Installer/postcss.config.cjs` | Same as above. |

If your custom package copied any of these files, delete them and follow the CSS-first pattern described below.

#### Package Dependency Changes

Each of `Admin`, `Shop`, and `Installer` had their `package.json` updated:

```diff
  "devDependencies": {
-   "autoprefixer": "^10.4.16",
+   "@tailwindcss/vite": "^4.0.0",
-   "postcss": "^8.4.23",
-   "tailwindcss": "^3.3.2",
+   "tailwindcss": "^4.0.0",
    // ...
  }
```

`autoprefixer` and `postcss` are no longer required — the Vite plugin runs Lightning CSS internally and handles vendor prefixing automatically.

If your custom package extended Bagisto's frontend build, mirror the same dependency change and delete your own `postcss.config.*` file.

#### Vite Configuration Changes

Each `vite.config.js` now registers the Tailwind Vite plugin (the Installer's config has no Vue plugin, so it adds only `tailwindcss()`):

```diff
  import { defineConfig, loadEnv } from "vite";
  import vue from "@vitejs/plugin-vue";
  import laravel from "laravel-vite-plugin";
+ import tailwindcss from "@tailwindcss/vite";
  import path from "path";

  export default defineConfig(({ mode }) => {
      // ...
      return {
          // ...
          plugins: [
              vue(),
+             tailwindcss(),
              laravel({ /* ... */ }),
          ],
      };
  });
```

#### `app.css` Configuration Migration

The `@tailwind` directives are replaced with a single `@import`, and every option that previously lived in `tailwind.config.js` (breakpoints, colors, fonts, container, dark mode, content paths) is moved into CSS. Example for `packages/Webkul/Admin/src/Resources/assets/css/app.css`:

```diff
- @tailwind base;
- @tailwind components;
- @tailwind utilities;
+ @import "tailwindcss" source("../../../");
+
+ @custom-variant dark (&:where(.dark, .dark *));
+
+ @theme {
+     --breakpoint-sm: 525px;
+     --breakpoint-md: 768px;
+     --breakpoint-lg: 1024px;
+     --breakpoint-xl: 1240px;
+     --breakpoint-2xl: 1920px;
+
+     --color-darkGreen: #40994A;
+     --color-darkBlue: #0044F2;
+     --color-darkPink: #F85156;
+
+     --font-inter: Inter;
+     --font-icon: icomoon;
+ }
+
+ @utility container {
+     margin-inline: auto;
+     padding-inline: 16px;
+
+     @variant 2xl {
+         max-width: 1920px;
+     }
+ }
```

Every configuration key that lived in v3's `tailwind.config.js` must now be expressed in CSS. The full mapping:

| v3 `tailwind.config.js` | v4 `app.css` |
|-------------------------|--------------|
| `theme.screens.*` | `--breakpoint-*` inside `@theme` |
| `theme.extend.colors.*` | `--color-*` inside `@theme` |
| `theme.extend.fontFamily.*` | `--font-*` inside `@theme` |
| `theme.extend.fontSize.*` | `--text-*` (plus optional `--text-*--line-height`) inside `@theme` |
| `theme.extend.spacing.*` | `--spacing-*` inside `@theme` (or override the base `--spacing` scale) |
| `theme.extend.borderRadius.*` | `--radius-*` inside `@theme` |
| `theme.extend.boxShadow.*` | `--shadow-*` inside `@theme` |
| `theme.extend.zIndex.*` | Removed — use arbitrary `z-<n>` (v4 accepts any integer natively) |
| `theme.container.{center, padding, screens}` | `@utility container { ... @variant <bp> { max-width: ... } }` |
| `darkMode: 'class'` | `@custom-variant dark (&:where(.dark, .dark *));` |
| `content: [...]` | `@import "tailwindcss" source("<relative-path>");` or `@source "..."` |
| `safelist: [{ pattern: /.../ }]` | `@source inline("class-a class-b ...");` |
| `plugins: [require('...')]` | `@plugin "...";` |
| `prefix: 'tw-'` | `@import "tailwindcss" prefix(tw);` |

#### Content and Safelist Path Behavior Changed

In v3, `content: ["./src/Resources/**/*.blade.php"]` explicitly listed every glob. In v4, source detection is automatic but rooted in a **base source directory** you declare, given relative to the `app.css` that declares it:

- `@import "tailwindcss" source("../../../");` — the base Admin and Shop use, which resolves to the package's `src/`. Tailwind then auto-detects `.blade.php`, `.js`, `.vue` and other recognized file types under that path. Rooting at `src/` rather than `src/Resources/` is deliberate: class names written in `Config` and `DataGrids` files — menu, ACL and datagrid icons — are seen without help. The Installer, which has none, roots at `src/Resources/` with `source("../../")`.
- `@source "../../../../../SomePackage/src/Resources/**/*.blade.php";` — adds a specific glob outside the base directory. Count the hops from the directory holding `app.css`, not from the package root.
- `@source inline("icon-a icon-b icon-c");` — the v4 replacement for v3's `safelist` regex, since regex patterns are no longer supported. Enumerate literal class names, or use brace expansion as the storefront does: `@source inline("{icon-dollar-sign,icon-product,icon-share,icon-support,icon-truck}");`.

**Breaking behavior:** v3's `safelist` accepted regex patterns like `{ pattern: /icon-/ }`. v4's `@source inline(...)` does **not** support regex. If your custom package relied on a regex safelist, you must either enumerate every class explicitly, or move the class definitions out of `@layer components` so they are not tree-shaken.

#### The Default Font Stack Changed

v4 dropped `system-ui` from the front of its default `--font-sans`, which on Linux and Windows falls through to a different face entirely — Roboto or Arial rather than the desktop UI font. Admin and Shop pin the v3 stack back:

```css
@theme {
    --font-sans: ui-sans-serif, system-ui, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji";
}
```

If your theme overrides `app.css` from scratch and did not set its own font, add the same declaration or the whole storefront shifts typeface.

#### Icon Classes Renamed and Restructured

The icon fonts moved from plain classes inside `@layer components` to Tailwind utilities. Each glyph is declared once in `@theme` and emitted by a single functional utility:

```diff
- @layer components {
-     .icon-cart:before { content: "\e90c"; }
- }
+ @theme {
+     --icon-cart: "\e90c";
+ }
+
+ @utility icon-* {
+     &::before { content: --value(--icon-*); }
+ }
```

They remain utilities rather than plain classes on purpose — the admin sets icons through variants such as `peer-checked:icon-checked` and `rtl:icon-sort-left`, which a plain class cannot carry.

**Renamed icons.** Icons named after a number rather than what they depict were renamed. If your theme or extension uses the old names, update them:

| Package | Old | New | Glyph |
|---------|-----|-----|-------|
| Admin | `icon-cancel-1` | `icon-close` | plain ✕ (`icon-cancel` still carries the circled ✕) |
| Admin | `icon-customer-2` | `icon-customer` | person |
| Admin | `icon-checkbox-partical` | `icon-checkbox-partial` | spelling fix |
| Shop | `icon-filter-1` | `icon-funnel` | funnel (`icon-filter` still carries the sliders) |
| Shop | `icon-compare-1` | `icon-swap` | curved crossing arrows (`icon-compare` is unchanged) |
| Shop | `icon-sort-1` | `icon-sort` | descending lines |

> [!IMPORTANT]
> Two of those renames took a name that already existed. `icon-customer` and `icon-sort` still work, but now draw the glyph their `-2` / `-1` sibling used to draw, and the glyph they drew in v2.4 is no longer declared. A custom view using either name will render a different icon rather than none, which is easy to miss. Their old glyphs are still in the font files and can be declared under a name of your own:
>
> ```css
> @theme {
>     --icon-customer-outline: "\e912";  /* the v2.4 icon-customer */
>     --icon-sort-grey:        "\e937";  /* the v2.4 icon-sort */
> }
> ```

**Removed icons.** Glyphs that no core view referenced were dropped from the stylesheets so they no longer ship as dead CSS — 10 from Admin, 15 from Shop, 2 from Installer:

| Package | Removed |
|---------|---------|
| Admin | `icon-add-customer`, `icon-ar`, `icon-clip`, `icon-edit-save`, `icon-order-back`, `icon-product-1`, `icon-refund`, `icon-setting`, `icon-tick`, `icon-zoom` |
| Shop | `icon-Free-Shipping`, `icon-add-new`, `icon-astreisk`, `icon-box-fill`, `icon-camera-fill`, `icon-dislike`, `icon-email`, `icon-filter-fill`, `icon-heart-1`, `icon-heart-2`, `icon-left-arrow`, `icon-like`, `icon-right-arrow`, `icon-sort-by`, `icon-tick` |
| Installer | `icon-arrow-down`, `icon-view` |

The glyphs are still in the font files; if your package uses one, declare it in your own CSS:

```css
@theme {
    --icon-refund: "\e948";
}
```

**Safelisting.** With the scan root at `src/`, only names that no file in the package mentions still need `@source inline(...)`; in the storefront that is the five icons named by the SocialShare view and by the theme content the installer seeds.

#### Plugin Registration Changed

v3 registered plugins in JavaScript. v4 registers them in CSS via the `@plugin` directive:

```diff
- // tailwind.config.js
- module.exports = {
-     plugins: [
-         require('@tailwindcss/forms'),
-         require('@tailwindcss/typography'),
-     ],
- };
+ /* app.css */
+ @plugin "@tailwindcss/forms";
+ @plugin "@tailwindcss/typography";
```

Bagisto's core `Admin`, `Shop`, and `Installer` packages did not ship any Tailwind plugins in v3, so no `@plugin` directives are present. If your custom package registered plugins, migrate them to `@plugin` in your `app.css`.

#### v3 Compatibility Base Layer

v4 removed three implicit defaults that Bagisto relied on. To preserve v3 behavior, each `app.css` now ships a `@layer base` block:

```css
@layer base {
    *,
    ::after,
    ::before,
    ::backdrop,
    ::file-selector-button {
        border-color: var(--color-gray-200, currentColor);
    }

    button:not(:disabled),
    [role="button"]:not(:disabled) {
        cursor: pointer;
    }

    input::placeholder,
    textarea::placeholder {
        @apply text-gray-400;
    }
}
```

- **Default `border-color`**: v3 defaulted to `gray-200`; v4 defaults to `currentColor`. Without the rule above, every element with a bare `border` class would suddenly draw the text color.
- **Button cursor**: v3 set `cursor: pointer` on `<button>`; v4 does not. Without the rule above, bare `<button>` elements without `cursor-pointer` on them would show the arrow cursor.
- **Placeholder color**: v3 drew placeholders in `gray-400`; v4 draws them in the text color at reduced opacity. Without the rule above, placeholders would read as entered text.

If your custom theme overrides `app.css` from scratch, add this block or its equivalent.

#### `@apply` Inside `@keyframes` No Longer Supported

v4's Vite plugin errors out on `@apply` used inside `@keyframes` blocks. Rewrite to plain CSS:

```diff
  @keyframes skeleton {
      0% {
-         @apply bg-[-1250px_0];
+         background-position: -1250px 0;
      }

      100% {
-         @apply bg-[1250px_0];
+         background-position: 1250px 0;
      }
  }
```

If your custom `app.css` or theme file has similar `@apply` calls inside `@keyframes`, `@font-face`, or other non-selector blocks, inline the raw CSS.

#### Tailwind Migration Steps

If you maintain a custom Bagisto theme, extension, or admin package with its own Tailwind assets, do the following:

1. **Update `package.json`** — remove `postcss`, `autoprefixer`, and `tailwindcss@^3`; add `tailwindcss@^4.0.0` and `@tailwindcss/vite@^4.0.0`.

2. **Update `vite.config.js`** — import `tailwindcss` from `@tailwindcss/vite` and add `tailwindcss()` to the `plugins` array.

3. **Delete `postcss.config.*` and `tailwind.config.js`** from your package.

4. **Rewrite `app.css`** — replace `@tailwind` directives with `@import "tailwindcss" source("...");`, pointing at the directory your class names are written under, and translate any `theme.extend.*` values from your old JS config into `@theme` blocks. If you overrode Bagisto's colors, breakpoints, or fonts, register them in `@theme` with `--color-*`, `--breakpoint-*`, `--font-*` variables.

5. **Rebuild frontend assets** as shown in [The Upgrade Itself](#the-upgrade-itself-2).

6. **Visually verify** the storefront, admin panel, and installer flow. Common regression spots after a v4 upgrade:

   - Missing icons — if custom icon classes drop out, safelist them with `@source inline("icon-name-a icon-name-b ...");` in your `app.css`.
   - The wrong icon in the right place — check any use of `icon-customer` or `icon-sort` against the renames above.
   - Elements with bare `border` render the wrong color — confirm the base-layer compat rule (see the "v3 Compatibility Base Layer" section above) is present.
   - Custom buttons without a `cursor-pointer` class show the arrow cursor — confirm the same base-layer rule.
   - The whole page in a different typeface — see "The Default Font Stack Changed" above.

   For any additional utility-class-level breaking changes in your custom Blade templates, refer to the official [Tailwind CSS v4 upgrade guide](https://tailwindcss.com/docs/upgrade-guide).

---

### Product Image Size and Placeholder Settings Removed

**Impact Probability: Low**

Admin → Configuration → Catalog → Products no longer carries the Small, Medium and Large Image sections. The dimensions they held are fixed in the image templates, and the placeholder is the one the theme ships:

| Removed setting | Now |
|---|---|
| `catalog.products.cache_small_image.width` / `.height` | 100 × 100 |
| `catalog.products.cache_medium_image.width` / `.height` | 350 × 360 |
| `catalog.products.cache_large_image.width` / `.height` | 560 × 610 |
| `catalog.products.cache_*_image.url` | the theme's placeholder, falling back to the one Bagisto ships |

A migration deletes the stored rows. A store that had set its own dimensions or uploaded its own placeholder now gets the defaults above, so check your product listings after upgrading. To keep a custom size or placeholder, register an image template in your theme's `customize.image_cache` in `config/themes.php`.

---

### Snake_case Methods Renamed on the Core Helper

**Impact Probability: Low**

Two methods on `Webkul\Core\Core` — the helper reached through `core()` — were the only snake_case names among some sixty camelCase ones:

| Before | After |
|---|---|
| `core()->country_name($code)` | `core()->countryName($code)` |
| `core()->is_empty_date($date)` | `core()->isEmptyDate($date)` |

Both are widely reachable, so a module or a theme that calls either — `country_name()` is common in address templates — has to use the new name. The behaviour and the arguments are unchanged.

---

### CoreConfigRepository Helpers Renamed

**Impact Probability: Low**

Two public helpers on `Webkul\Core\Repositories\CoreConfigRepository` were named after how they worked rather than what they produced:

| Before | After |
|---|---|
| `recursiveArray($formData, $method)` | `flattenToConfigValues($formData, $prefix)` |
| `countDim($array)` | `depthOf($array)` |

Both are internal to saving a configuration form — nothing in Bagisto calls them from outside the repository — but they are public, so a module that calls one has to use the new name. The behaviour and the argument order are unchanged.

---

### Catalog Rule Jobs No Longer Declare a Batch Size

**Impact Probability: Low**

`Webkul\CatalogRule\Jobs\UpdateCreateCatalogRuleIndex` and `DeleteCatalogRuleIndex` no longer carry a `protected const BATCH_SIZE`. Both jobs now hand their product ids to `Webkul\Product\Helpers\Indexers\Price::reindexProducts()`, which batches the reindex itself with the indexer's own `BATCH_SIZE` and loads every relation the type indexers read up front. A subclass of either job that referenced `self::BATCH_SIZE` should call `reindexProducts()` instead of paging through the product repository itself.

The full page cache's price listener now drops every cached page when a reindex touches more than `Webkul\FPC\Listeners\Price::PER_PRODUCT_FORGET_LIMIT` products, rather than resolving each product's pages one by one, so a catalog rule that matches most of the catalogue no longer walks it inside the save request.

---

### Magic AI Model Lists Follow the Providers' Current Models

**Impact Probability: Low**

The model enums under `Webkul\MagicAI\Enums\Models` now list each provider's current models and drop the ones the provider has retired or no longer offers, among them GPT-5.2, Claude Sonnet 4, Gemini 2.5, Imagen, `deepseek-chat` and the Groq-hosted LLaMA models. A migration moves a storefront feature (image search, review translation, checkout message) that was saved on a dropped model onto the replacement its provider recommends, so no manual database work is needed.

Custom code that references a removed enum case, such as `OpenAiModel::GPT52` or `GeminiModel::Imagen4`, must switch to a current case, and a model id passed to `MagicAI::generateContent()` or `MagicAI::generateImage()` must be one the enums still offer, or the request falls back to the SDK's default provider without the key stored in the admin.
