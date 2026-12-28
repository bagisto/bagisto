<?php

use Webkul\Theme\Models\Section;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

// ============================================================================
// Customize Screen
// ============================================================================

it('should render the customize screen at its new location', function (): void {
    $this->loginAsAdmin();

    get(route('admin.appearance.sections.index', ['code' => core()->getDefaultChannel()->theme]))
        ->assertOk()
        ->assertSee(trans('admin::app.components.layouts.sidebar.sections'));
});

it('should say which theme the listing is scoped to', function (): void {
    $this->loginAsAdmin();

    get(route('admin.appearance.sections.index', ['code' => 'default']))
        ->assertOk()
        ->assertSee(config('themes.shop.default.name'));
});

// ============================================================================
// Retired Routes
// ============================================================================

it('should no longer answer on the settings theme urls', function (): void {
    $routes = app('router')->getRoutes();

    foreach (['index', 'store', 'edit', 'update', 'delete'] as $action) {
        expect($routes->getByName('admin.settings.themes.'.$action))->toBeNull();
    }

    $this->loginAsAdmin();

    get('/'.config('app.admin_url').'/themes')->assertNotFound();
});

it('should no longer offer a section picker on the channel form', function (): void {
    $channel = core()->getDefaultChannel();

    $this->loginAsAdmin();

    get(route('admin.settings.channels.edit', $channel->id))
        ->assertOk()
        ->assertSee(route('admin.appearance.themes.index'))
        ->assertDontSee('id="theme"', false);
});

// ============================================================================
// Theme Scoping
// ============================================================================

it('should scope the section listing to a theme when one is requested', function (): void {
    $channel = core()->getDefaultChannel();

    Section::factory()->create([
        'channel_id' => $channel->id,
        'theme_code' => 'default',
        'name' => 'Belongs To Default',
    ]);

    Section::factory()->create([
        'channel_id' => $channel->id,
        'theme_code' => 'some-other-theme',
        'name' => 'Belongs To Another',
    ]);

    $this->loginAsAdmin();

    getJson(route('admin.appearance.sections.index', ['code' => 'default']), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->assertSee('Belongs To Default')
        ->assertDontSee('Belongs To Another');
});

it('should list the sections of the channel current theme', function (): void {
    $channel = core()->getDefaultChannel();

    Section::factory()->create([
        'channel_id' => $channel->id,
        'theme_code' => $channel->theme,
        'name' => 'Belongs To Current Theme',
    ]);

    $this->loginAsAdmin();

    get(route('admin.appearance.sections.index', ['code' => core()->getDefaultChannel()->theme]))
        ->assertOk()
        ->assertSee('Belongs To Current Theme');
});

it('should not found a theme this installation does not have', function (): void {
    $this->loginAsAdmin();

    get(route('admin.appearance.sections.index', ['code' => 'not-a-theme']))
        ->assertNotFound();
});

// ============================================================================
// Navigation
// ============================================================================

it('should nest the section listing under its theme', function (): void {
    expect(route('admin.appearance.sections.index', ['code' => 'default'], false))
        ->toBe('/admin/appearance/themes/default/sections');
});

it('should not offer sections in the sidebar', function (): void {
    $keys = collect(config('menu.admin'))->pluck('key');

    expect($keys)->toContain('appearance.themes');

    expect($keys)->not->toContain('appearance.sections');
});
