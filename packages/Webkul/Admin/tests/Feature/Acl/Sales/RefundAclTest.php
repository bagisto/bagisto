<?php

use function Pest\Laravel\get;

// ============================================================================
// Access Granted
// ============================================================================

it('should allow access to refunds index with sales.refunds permission', function (): void {
    $this->loginAsAdminWithPermissions(['sales', 'sales.refunds']);

    get(route('admin.sales.refunds.index'))
        ->assertOk();
});

// ============================================================================
// Access Denied
// ============================================================================

it('should deny access to refunds index without sales.refunds permission', function (): void {
    $this->loginAsAdminWithPermissions(['dashboard']);

    get(route('admin.sales.refunds.index'))
        ->assertUnauthorized();
});
