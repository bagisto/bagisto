<?php

use function Pest\Laravel\get;

// ============================================================================
// Access Granted
// ============================================================================

it('should allow access to currencies with settings.currencies permission', function (): void {
    $this->loginAsAdminWithPermissions(['settings', 'settings.currencies']);

    get(route('admin.settings.currencies.index'))
        ->assertOk();
});

// ============================================================================
// Access Denied
// ============================================================================

it('should deny access to currencies without settings.currencies permission', function (): void {
    $this->loginAsAdminWithPermissions(['dashboard']);

    get(route('admin.settings.currencies.index'))
        ->assertUnauthorized();
});
