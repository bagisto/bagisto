# CHANGELOG for v2.5

This changelog consists of the bug & security fixes and new features being included in the releases listed below.

## Unreleased

- Disabling or deleting a catalog rule, or saving a new one as inactive, no longer takes the discounts of the other catalog rules off the products until the nightly reindex, and neither does saving a configurable product without variants.

- A customer's email verification link now works only while the account is unverified and its email unchanged, and verifying an account no longer moves orders that already belong to another customer.

- The Last Month, Last 3 Months and Last 6 Months date ranges in the reports, the dashboard and the datagrid filters now cover the right months on the 29th, 30th and 31st too.

- The minimum order amount is now compared with the cart in the base currency it is set in, and the cart page shows it converted to the shopper's currency.

- Copying a bundle product now also copies the names and the products of its options, and copying an event booking product the names and descriptions of its tickets.

- Validating a customer import now reports a row whose phone number already belongs to another customer, instead of failing on it later while importing.

- A cart rule that applies to shipping now discounts the shipping only when an item in the cart meets its conditions, so a rule or coupon limited to some products no longer discounts the shipping of a cart without them.

- A cart rule with a condition on the country, state or postcode is now checked against the address of a shipping estimate, instead of the one saved on the cart, for the discount on the items and for free shipping too.

- In a store with several channels, the category and search listings now read the status, price and per-channel attribute values of the channel being browsed, so they no longer show a product that is disabled on it or filter and sort by the price of another channel.

- A product with no status saved for a channel now appears in that channel's category and search listings, as its product page already opened there.

- A product, category or CMS page given a URL key that another one used before now opens at that key, instead of redirecting to the one that left it.

- Updating existing customers through an import no longer moves them to the default channel, so they can still sign in on the channel they registered on. When the same email is registered on several channels, the import updates or deletes the customer of the current one.

- The abandoned carts report now covers every day of a past period instead of leaving out its last two.

- The top selling products of the dashboard and the reports now list a product once with all of its sales, also when it was sold at several prices, in several currencies or under several names.

- A PayU callback is now refused unless the store has saved its own merchant key and salt and PayU is active, and the payment is confirmed with PayU itself before an order is placed.

- The purchase funnel now counts every guest cart without an email as a visitor of its own, instead of all of them together as one, so its purchase rate is no longer too high.

- The total of the unpaid invoices on the dashboard is now added up in the base currency it is shown in, and counts the invoices awaiting payment or overdue as well.

- The reports and the dashboard now compare a date range with the whole period before it, so a single-day report no longer always shows a 100% change.

- A CSV import now reads a row longer than 4096 bytes as one row, so a product with a long unquoted description no longer fails validation.

- #11677 [enhancement] - The test suite reuses the loaded configuration across tests, so each test boots faster.

- #11758 [fixed] - Removing or replacing the photo of an admin user, or deleting the user, now deletes the previous file from the storage.

- #11720 [fixed] - Removing the logo of a locale, or replacing it with an image of another type, now deletes the previous file from the storage.

- #11719 [fixed] - Canceling the rest of a partly invoiced order no longer lowers the stock of its products or frees the stock reserved for its invoiced units.

- #11718 [fixed] - Refunding a shipped item no longer frees stock reserved by other open orders, and a partial refund of a configurable product returns only the refunded units to stock.

- #11717 [fixed] - A rental can no longer be booked inside a period that is already taken, and an hourly rental can be booked right before or after another booking.

- #11700 [fixed] - Messages, emails and labels in several languages no longer show raw placeholders such as `:name` or `:total` instead of the value.

## **v2.5.3 (21st of December 2026)** - *Release*

- The graph of the sold quantities now counts the sold units, like the total above it, instead of the order lines.

- The graphs and tables of the reports now count every order, customer and product of the selected dates exactly once, also for ranges that cross a new year or start in the middle of a month.

- A refund of a discounted shipping amount is limited to what the customer paid for it and returns all of its tax.

- A coupon that only makes the shipping free now counts its usage, so its limits apply.

- A refund can again carry an adjustment on top of its items, up to what is left of the invoiced amount, and a fee can no longer turn a refund negative.

- The unit price including tax on an invoice no longer contains the tax of the whole invoiced quantity.

- Checking whether a customer has active orders no longer loads their entire order history before deletion.

- An order with a shipping discount that is invoiced in three or more parts no longer adds up to more than the order.

- A fixed discount to the whole cart no longer breaks the cart when all of its items are free.

- A cart rule with a maximum quantity no longer reduces the discount that earlier cart rules gave to the rest of the item's quantity.

- Pages and emails from a payment gateway's return, such as the order and invoice emails after a Stripe payment, now use the store's theme, locale and currency.

- Invoice and other PDFs no longer raise a PHP deprecation for each document generated, and render the same characters as before.

- Reading a product attribute now finds the attribute by its code directly instead of searching the product family's attribute list each time.

- A product attribute with no value is now worked out once per product, like any other value, instead of again on every read.

- The product page's attribute table now loads its attribute names and option labels in a few queries, instead of several for each attribute it shows.

- A setting read through `core()->getConfigData()` is now looked up once per request and channel and locale, instead of on every read; saving or deleting a setting, or a new request or queue job, reads it afresh.

- Invoice statuses now appear in the admin's language, and the invoice list labels a refunded invoice instead of showing its raw state.

- Campaign emails now carry an unsubscribe link, and unsubscribing stops every newsletter to that email, customer group campaigns included.

- Order statuses now appear in the admin's language across the admin, and on the customer's order page on phones.

- Admin return requests can no longer claim more of an item than earlier requests have left.

- Guest newsletter campaigns no longer go to guests who unsubscribed, and an unsubscribe link that no longer works now says so.

- The storefront no longer waits for Google Fonts before its first paint, and screen readers now name the image search control "Search".

- A translated value, such as an attribute, category or product name, no longer reloads every locale each time it is read; the locales are read once per request.

- A queue worker or Octane worker now picks up locales, configuration and other cached settings changed elsewhere when its next job or request starts, instead of keeping its own copy until it restarts.

- A storefront path that is not a product or category slug, such as `/wp-login.php`, now answers 404 instead of showing the home page.

- Added `PageRepository::isUrlKeyUniqueInChannels()`, which checks a CMS page's URL key only among the given channels. `isUrlKeyUnique()` still works and is deprecated.

- #11498 [feature] - Configuration > Catalog > Products > Category View Page can now show the category description below the products, and collapse a long one behind a Read More button. Both are set per channel, and the defaults keep the current layout.

- #11495 [feature] - CMS pages on different channels can now share a URL key, so each channel can have its own page at the same path. A URL key is still refused when another page already uses it on one of the same channels.

- #9834 [feature] - Customers can now leave an order note at checkout, such as delivery instructions, once Configuration > Sales > Checkout > Shopping Cart > Order Note is on for the channel. It shows on the admin order page, in the admin's new order mail and on the customer's order page.

- #11482 [enhancement] - The admin exchange rate list now shows each rate as `1 USD = 90.56 INR` instead of `90.560000000000`, and filtering by a decimal rate such as `90.56` finds it.

- #11672 [fixed] - The WebMCP add-to-wishlist tool now posts its form, so a link on another site can no longer add products to a signed-in customer's wishlist.

- #11669 [fixed] - Changing a return request's status in the admin can no longer move the request onto another order.

- #11668 [fixed] - The page cache no longer serves one guest's chosen sort, page size or view on a category page to every guest after them.

- #11653 [fixed] - Rejecting the cookie notice is now remembered, so the notice no longer comes back on the next page.

- #11652 [fixed] - Canceling an order while orders for the same products are being placed no longer fails with a server error on MySQL.

- #11634 [fixed] - Reorder no longer works by direct URL while it is turned off, in the admin or on the storefront.

- #11633 [fixed] - Paying a partly shipped order's invoice in full no longer marks the order Completed.

- #11632 [fixed] - The invoice list's Update Status no longer moves a refunded invoice, or one paid through its transactions, back to Pending or Overdue.

- #11628 [fixed] - Requests arriving at the same moment no longer give two orders one number, place an order twice, oversell stock or a booking, raise an invoice, shipment or refund twice, or store a cart line, coupon use, wishlist item, subscriber or compare item twice.

- #11627 [fixed] - The admin order view page now shows "Pending Payment" as the status of an order awaiting payment, instead of the raw translation key.

- #11609 [fixed] - A valid Indian GSTIN is now accepted at checkout and in address forms, where one ending in a digit was refused. The Vat ID field is now labelled Tax ID (VAT, GSTIN, etc.).

- #11607 [fixed] - Saving a configurable product that added two or more variants at once, or added back a variant it was removing, failed with a 500. A new variant also now keeps the SKU entered for it.

- #11606 [fixed] - A Razorpay payment whose browser never came back to the store, as in Facebook and Instagram's in-app browsers, left no order. An order.paid webhook now places it, and a returning browser no longer needs its session.

- #11601 [fixed] - The dashboard's Stock Threshold list no longer shows products whose stock management is turned off, and each row now names its inventory source.

- #11593 [fixed] - The admin two-factor QR code is now drawn with `bacon/bacon-qr-code` directly instead of `simplesoftwareio/simple-qrcode`. simple-qrcode stays installed for modules that use the `QrCode` facade; a store without such modules can remove it, which moves Bacon to 3 and clears its PHP 8.4 deprecations.

- #11592 [fixed] - A bundle with an optional option left on None could not be added to the cart or to an admin order, failing with "field must be at least 1". The product import also now refuses a bundle option quantity below 1.

- #11591 [fixed] - A Razorpay payment carrying the convenience fee Razorpay charges the shopper was refused, so no order was created. It is now accepted, and the order is recorded at the cart total.

- #11590 [fixed] - Product cards loaded images smaller than they are shown on phones and high-density screens, so photos looked soft. They now load a large enough image, and category icons are sharp on high-density screens.

- #11589 [fixed] - Search engines crawling the review and booking slot URLs printed on product pages got a 500, as did any non-numeric product, review, attribute or booking product id. These now answer 404.

## **v2.5.2 (18th of November 2026)** - *Release*

- The admin customer address forms and Create Order now follow the street lines and allowed countries of the customer's channel, not the default channel's.

- Fixed the extra street address lines looking detached and unlabelled, and being emptied when an address was edited at checkout or in admin Create Order.

- Reworked admin notifications into a feed any package can add to, filtered by type and read per admin, covering orders, customers, reviews, returns, GDPR requests and imports.

- Moved `core()->isCountryRequired()`, `isStateRequired()` and `isPostCodeRequired()` to `Webkul\Customer\Facades\AddressSettings`. The `core()` methods still work and are deprecated.

- #11580 [feature] - Attribute groups can now be named in each locale from the attribute family screen, with existing names carried over. The group's admin name is kept in a new `attribute_groups.admin_name` column, and `name` stays.

- #11500 [feature] - Customer > Address > Countries now limits the countries the storefront offers, per channel. The address forms, the country and state lists the storefront loads, and the address and shipping estimate validation all follow it, and leaving it empty keeps every country.

- #11343 [feature] - Admin notifications now report system problems, such as a stopped queue worker or scheduler and unconfigured mail, and say when each is resolved. A System Health page under Configure → About lists every check.

- #11575 [fixed] - An order for a product that does not manage its stock could not be shipped, so it never completed. It now ships whatever the inventory source holds.

- #11574 [fixed] - Content written in the editor lost its formatting on the storefront, with lists showing no bullets or numbers and headings, tables and rules flattened. Product, category, CMS and GDPR pages now show it as the editor did, floated images, column widths and new-tab links included.

## **v2.5.1 (6th of November 2026)** - *Release*

- Fixed the nginx production image answering every resized image with a 404 status, though the image itself was served.

- Image urls now follow the path set in `imagecache.route` instead of always `cache/`, and setting it to null or empty turns the image cache off rather than breaking the images it serves; product, category and section images then link their full-size stored files.

- Fixed an entry in `config/imagecache.php` naming a missing class, or one without `applyFilter()`, silently serving full-size originals. It is now logged, and `small`, `medium` and `large`, broken or left out, fall back to the image cache's own 100, 300 and 600 pixel square crops.

- Image cache templates are now built by the container, so a template may type-hint what its constructor needs; an object listed in `imagecache.templates` is no longer applied, so list its class name instead.

- The image cache now logs, at most once an hour each, a remote storage disk it cannot read or reach, as with wrong credentials, and a stored image it fails to resize.

- The Appearance preview now cuts the images its sections show as the previewed theme does, including templates only that theme registers, rather than as the theme of the channel the admin domain resolves to.

- The new `search-images:prune` command, which Laravel's scheduler runs daily at 00:05, deletes every image search upload from before today, along with the `product-search/` folder earlier releases kept them in.

- Fixed storefront paths that merely begin with the admin URL, such as `/admin-tools`, staying open during maintenance.

- Fixed storefront pages whose url held the admin URL and a slash anywhere but at the start of the path answering not found, and an `APP_ADMIN_URL` ending in a slash breaking the admin panel.

- A path under the admin URL naming a storefront category, such as `/admin/shoes`, now answers not found instead of redirecting to `/shoes`.

- While the store is down with `php artisan down --redirect` or `--render`, a request expecting JSON now gets the 503 instead of the redirect or page. With `APP_DEBUG` off, the 503 page and JSON now also carry the `Retry-After` and `Refresh` headers `--retry` and `--refresh` set.

- Added the currencies of the East African Community — the Tanzanian, Kenyan, Ugandan and Somali shillings, the Rwandan, Burundian and Congolese francs, and the South Sudanese pound — to the installer.

- Added Swahili (Kiswahili) as a supported locale, translated across the admin, the storefront and the installer.

- Refined the admin form for a downloadable product's links.

- Media already on the site can be copied onto Amazon S3 or Cloudflare R2, from a Sync button in Configuration → File Management or with `php artisan bagisto:storage:sync`. A file the target already holds is passed over, so an interrupted run is resumed by running it again.

- Adding a product to the cart without a quantity no longer fails with an error and is taken as one.

- Fixed a Configuration → File Management page failing with an exception when a remote storage driver was chosen and one of its settings had never been saved.

- Fixed Buy Now emptying the cart it was started from. A Buy Now now checks out on its own cart and mirrors the item into the main cart, so an unfinished or abandoned Buy Now stays in the cart and a completed one is taken back out.

- Fixed the shipping estimate quoting a total it then threw away, leaving the cart with a chosen shipping method and no shipping in the grand total.

- Fixed a product added beside one already in the cart in the same request going untaxed, which understated the tax and total on an admin reorder.

- Fixed a guest login with items in both carts ending up with no cart at all, and starting a second one on the next add.

- Fixed a cart emptied of its last item lingering until the next request, which reported a minimum-order error instead of an empty cart.

- Hardened the remove-selected-items request to reject a missing, non-array, or duplicate selection with a validation error instead of silently accepting it.

- Refactored internals for clearer responsibilities.

- Carried across every fix released on the 2.4 line, which the v2.4 changelog lists in full.

- #11547 [fixed] - A missing cached image showed the default theme's error page on a store running its own channel theme. The error page now uses the channel's theme.

- #11546 [fixed] - A route parameter sharing its name with a Bagisto model, such as `{template}` or `{product}`, was silently looked up as that model and answered 404. Such a parameter is now a plain value unless the route type-hints a model.

- #11531 [fixed] - A PayPal Standard buyer who paid but never returned to the store got no order, and every retry of PayPal's notification failed. The notification now places the order itself.

- #11527 [fixed] - An invoice could not be saved again after being created, failing with an unknown column error.

## **v2.5.0 (6th of October 2026)** - *Release*

- Added PostgreSQL support with database grammar abstraction layer, model boolean casts, and cross-database query compatibility.

- Upgraded to Laravel 13 on PHP 8.4 with Pest 5 / PHPUnit 13, refreshed config and skeleton files, and major bumps across `nestedset`, `l5-repository`, `concord`, `tinker` and `debugbar`.

- Upgraded the Admin, Shop and Installer frontends to Tailwind CSS 4, moving configuration into each `app.css` under `@theme` and replacing the JavaScript config and PostCSS pipeline.

- Moved image processing onto Laravel's `Illuminate\Image` component, dropping the Intervention wrapper and moving the driver setting from `config/image.php` to `config/images.php`.

- Reworked the icon fonts as Tailwind utilities declared in `@theme`, renaming number-named glyphs (`icon-cancel-1` → `icon-close`), dropping unused ones, and adding a test that guards every icon.

- Refactored core search architecture to engine-agnostic design using Strategy + Manager patterns.

- Added a command palette to the admin, opened with Ctrl + K, which searches menus, configuration settings, actions and records from one place, or is walked from a section to a page to a record to what may be done with it, showing only what the signed-in admin may reach.

- Added real-time admin notifications, so the notification bell updates as orders are placed instead of only on a page load. Broadcasting stays off until `BROADCAST_CONNECTION` is set, and needs a worker on the `broadcastable` queue.

- Added Amazon S3 and Cloudflare R2 as storage drivers, chosen in Configuration → File Management; the local disk stays the default.

- Added a Search Engines configuration section, gathering the engine, the per-context search modes and the Elasticsearch host, credentials and index prefix — which had been settable only in the environment file — into one place with a connection test, and a migration carrying the stored values over.

- Enhanced the Admin → Configuration sections, reordered into General, Magic AI, Sales, Catalog, Customer, Email, Search Engines, File Management and Cache Management with a clean sort sequence, and moved the Buy Now toggle and the My Cart settings to the pages they belong to, with a migration carrying the stored values over.

- Added a `layout` key to configuration items, hiding the describing column, the save button, the channel switcher or the locale switcher on that page. The About section uses it, and a save now resolves its own channel and locale rather than expecting the switchers to post them.

- Reworked every image and file setting in Admin → Configuration onto one upload tile carrying its own replace, download and delete actions, replacing the bare file input and delete checkbox whose preview sat sixty pixels low over the field beneath it. Deleting a setting now removes the stored file along with the value.

- Upgraded the product image and file attributes to the media control the configuration screens use, with a preview tile and replace, download and remove actions.

- Updated the Magic AI model lists to each provider's current models, such as GPT-6, Claude Opus 5, Gemini 3.8 and Grok 4.7, and dropped the retired ones. Storefront features saved on a retired model move to its provider's recommended replacement.

- Fixed Magic AI taking its orders from storefront text: a review or customer name could steer what the review translation and the checkout message returned. Shopper-supplied text is now sent as data, apart from the instructions.

- Fixed the generated checkout message rendering as markup on the order success page, and closed the review translation endpoint to anonymous use while the feature is switched off, now rate limited and with a review length cap.

- Fixed Magic AI hiding why a generation failed — the provider's own message, such as a rejected prompt or an invalid API key, now reaches the admin.

- Fixed Magic AI handing a model the store no longer offers to a different provider, which failed with an unrelated error. The unknown model is now reported.

- Theme section media now resolves against the site serving the page, so a store served from a directory below the document root shows its static content and its carousel. An upload is kept in the markup as a reference rather than as a fixed url.

- Removed the two migrations that rewrote theme section paths and urls. Every spelling a section has ever recorded is understood as it is read, so an upgrade converts nothing.

- Reorganised the storage directories into plural, kebab-case names, with each product's downloadable files and each return's attachments kept under the record they belong to. A migration moves them.

- Renamed every hyphenated route name to snake_case, such as `admin.sales.rma.requests.send-message` to `send_message`. URLs are unchanged, but a module calling `route()` with an old name must be updated.

- Renamed the remaining underscored translation keys to kebab-case across all 22 locales, so a module or theme overriding one of them, such as `eu_withdrawal.view.received_at`, must use the new spelling.

- Moved the storefront breadcrumb definitions into the Shop package and removed `routes/breadcrumbs.php`. Delete your copy when upgrading, or the same trails register twice and every page carrying a breadcrumb fails.

- Added MariaDB and PostgreSQL to the Laravel Sail stack, and an optional nginx, apache or OpenLiteSpeed server in front of it. Each is a Compose profile, and the database container follows `DB_CONNECTION`.

- Updated the Laravel Sail setup to build on PHP 8.4, run Elasticsearch and Kibana 8.19 to match the 8.x client, keep Elasticsearch data across restarts and use the official MySQL image.

- Published production Docker images for PostgreSQL alongside MySQL as `<version>-<server>-<database>`, such as `2.5.0-nginx-postgres`; existing MySQL tags are unchanged.

- Updated the production Docker images to build the 2.5.0 release by default, and let the bundled MySQL user take the server's own authentication plugin instead of the deprecated one.

- Applied the security fixes from an AI security audit of the codebase.

- Carried across every fix released on the 2.4 line, which the v2.4 changelog lists in full.

- #11209 [feature] - Added Omnibus package for EU Omnibus Directive compliance, recording per-channel lowest-price snapshots and showing the 30-day historical low for discounted products.

- #11467 [fixed] - Fixed three storefront loading skeletons — the home page View All button under a product carousel, the category Load More button and the checkout shipping method — standing at dimensions that did not match the control they hold the place of.

- #11466 [fixed] - Fixed the category Load More button collapsing to less than half its width the moment it was clicked. Its loading state now keeps the width of the button it replaces.

- #11465 [fixed] - Fixed a stray slash separator rendering after the final crumb on every page carrying breadcrumbs, so a trail now ends on the current page name.

- #11464 [fixed] - Fixed a pair of unused colour circles showing under the price on product listing cards in list view. They came from a placeholder that was never wired to product data, and it has been removed.

- #11447 [fixed] - Fixed a stray pair of arrows sitting in the middle of the storefront account listings. The datagrid footer held a second previous and next control beside the paginator, invisible while its icon classes had no glyphs and revealed by the icon rework; the paginator already carries both arrows and a page number, so it is now the only one.

- #11442 [fixed] - Fixed the blank space below the product view page, caused by a height class that Tailwind 4 resolves and Tailwind 3 ignored.

- #11423 [fixed] - Fixed the storefront order details tabs staying on the loading shimmer, the same discarded slot that left the product page tabs empty.

- #11422 [fixed] - Fixed the product page tabs staying on the loading shimmer. The component emitted a Vue slot in place of the Blade slot holding them, so every tab item was dropped.

- #10816 [fixed] - Fixed theme section images breaking when the store domain changed or a remote disk was used; paths are now stored bare and resolved when rendered.
