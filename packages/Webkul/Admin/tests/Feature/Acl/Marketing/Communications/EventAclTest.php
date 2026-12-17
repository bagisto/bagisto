<?php

use function Pest\Laravel\get;

// ============================================================================
// Access Granted
// ============================================================================

it('should allow access to events with marketing.communications.events permission', function (): void {
    $this->loginAsAdminWithPermissions(['marketing', 'marketing.communications', 'marketing.communications.events']);

    get(route('admin.marketing.communications.events.index'))
        ->assertOk();
});

// ============================================================================
// Access Denied
// ============================================================================

it('should deny access to events without marketing.communications.events permission', function (): void {
    $this->loginAsAdminWithPermissions(['dashboard']);

    get(route('admin.marketing.communications.events.index'))
        ->assertUnauthorized();
});
