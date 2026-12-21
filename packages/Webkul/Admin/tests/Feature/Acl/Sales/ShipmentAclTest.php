<?php

use function Pest\Laravel\get;

// ============================================================================
// Access Granted
// ============================================================================

it('should allow access to shipments index with sales.shipments permission', function (): void {
    $this->loginAsAdminWithPermissions(['sales', 'sales.shipments']);

    get(route('admin.sales.shipments.index'))
        ->assertOk();
});

// ============================================================================
// Access Denied
// ============================================================================

it('should deny access to shipments index without sales.shipments permission', function (): void {
    $this->loginAsAdminWithPermissions(['dashboard']);

    get(route('admin.sales.shipments.index'))
        ->assertUnauthorized();
});
