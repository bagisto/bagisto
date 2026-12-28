<?php

use function Pest\Laravel\get;

// ============================================================================
// Access Granted
// ============================================================================

it('should allow access to rma custom fields with sales.rma.custom-fields permission', function (): void {
    $this->loginAsAdminWithPermissions(['sales', 'sales.rma', 'sales.rma.custom-fields']);

    get(route('admin.sales.rma.custom_fields.index'))
        ->assertOk();
});

// ============================================================================
// Access Denied
// ============================================================================

it('should deny access to rma custom fields without sales.rma.custom-fields permission', function (): void {
    $this->loginAsAdminWithPermissions(['dashboard']);

    get(route('admin.sales.rma.custom_fields.index'))
        ->assertUnauthorized();
});
