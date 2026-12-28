<?php

use function Pest\Laravel\get;

// ============================================================================
// Access Granted
// ============================================================================

it('should allow access to themes with appearance.themes permission', function (): void {
    $this->loginAsAdminWithPermissions(['appearance', 'appearance.themes']);

    get(route('admin.appearance.themes.index'))
        ->assertOk();
});

// ============================================================================
// Access Denied
// ============================================================================

it('should deny access to themes without appearance.themes permission', function (): void {
    $this->loginAsAdminWithPermissions(['dashboard']);

    get(route('admin.appearance.themes.index'))
        ->assertUnauthorized();
});
