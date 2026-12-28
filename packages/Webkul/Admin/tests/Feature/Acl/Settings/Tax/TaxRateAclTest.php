<?php

use function Pest\Laravel\get;

// ============================================================================
// Access Granted
// ============================================================================

it('should allow access to tax rates with settings.taxes.tax_rates permission', function (): void {
    $this->loginAsAdminWithPermissions(['settings', 'settings.taxes', 'settings.taxes.tax_rates']);

    get(route('admin.settings.taxes.rates.index'))
        ->assertOk();
});

// ============================================================================
// Access Denied
// ============================================================================

it('should deny access to tax rates without settings.taxes.tax_rates permission', function (): void {
    $this->loginAsAdminWithPermissions(['dashboard']);

    get(route('admin.settings.taxes.rates.index'))
        ->assertUnauthorized();
});
