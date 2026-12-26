<?php

use Illuminate\Support\Facades\Route;
use Webkul\Admin\Http\Middleware\InspectSystemHealth;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;

/**
 * Auth routes.
 */
require __DIR__.'/web/auth-routes.php';

Route::group(['middleware' => ['admin', NoCacheMiddleware::class, InspectSystemHealth::class], 'prefix' => config('app.admin_url')], function (): void {
    /**
     * Sales routes.
     */
    require __DIR__.'/web/sales-routes.php';

    /**
     * Catalog routes.
     */
    require __DIR__.'/web/catalog-routes.php';

    /**
     * Customers routes.
     */
    require __DIR__.'/web/customers-routes.php';

    /**
     * Marketing routes.
     */
    require __DIR__.'/web/marketing-routes.php';

    /**
     * CMS routes.
     */
    require __DIR__.'/web/cms-routes.php';

    /**
     * Reporting routes.
     */
    require __DIR__.'/web/reporting-routes.php';

    /**
     * Appearance routes.
     */
    require __DIR__.'/web/appearance-routes.php';

    /**
     * Settings routes.
     */
    require __DIR__.'/web/settings-routes.php';

    /**
     * Configuration routes.
     */
    require __DIR__.'/web/configuration-routes.php';

    /**
     * Notification routes.
     */
    require __DIR__.'/web/notification-routes.php';

    /**
     * Help & Resources routes.
     */
    require __DIR__.'/web/help-routes.php';

    /**
     * Remaining routes.
     */
    require __DIR__.'/web/rest-routes.php';
});
