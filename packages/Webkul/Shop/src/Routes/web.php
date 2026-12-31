<?php

/**
 * WebMCP navigation routes. Declared before the store-front fallback so the
 * concrete `webmcp/*` paths are matched ahead of the slug catch-all.
 */
require __DIR__.'/webmcp-routes.php';

/**
 * Store front routes.
 */
require __DIR__.'/store-front-routes.php';

/**
 * Customer routes. All routes related to customer
 * in storefront will be placed here.
 */
require __DIR__.'/customer-routes.php';

/**
 * Checkout routes. All routes related to checkout like
 * cart, coupons, etc will be placed here.
 */
require __DIR__.'/checkout-routes.php';
