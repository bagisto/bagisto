<?php

use Illuminate\Support\Facades\Storage;
use Webkul\Core\Models\CoreConfig;

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

// ============================================================================
// Index
// ============================================================================

it('should return the configuration page of a known section', function (): void {
    $this->loginAsAdmin();

    get(route('admin.configuration.index', ['general', 'design']))
        ->assertOk();
});

it('should not find a section whose group is unknown', function (): void {
    $this->loginAsAdmin();

    get(route('admin.configuration.index', ['general-test', 'general']))
        ->assertNotFound();
});

it('should not find a section unknown within a known group', function (): void {
    $this->loginAsAdmin();

    get(route('admin.configuration.index', ['general', 'general-test']))
        ->assertNotFound();
});

it('should list every section when no section is asked for', function (): void {
    $this->loginAsAdmin();

    get(route('admin.configuration.index'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.configuration.index.title'));
});

it('should deny guest access to the configuration page', function (): void {
    get(route('admin.configuration.index'))
        ->assertRedirect(route('admin.session.create'));
});

// ============================================================================
// Store — Shipping And Payment Guards
// ============================================================================

it('should refuse a shipping configuration that disables every carrier', function (): void {
    $this->loginAsAdmin();

    $title = fake()->unique()->sentence();

    postJson(route('admin.configuration.store', ['sales', 'carriers']), [
        'sales' => [
            'carriers' => [
                'flatrate' => ['active' => 0, 'title' => $title],
                'free' => ['active' => 0],
            ],
        ],
    ])
        ->assertRedirect()
        ->assertSessionHas('error', trans('admin::app.configuration.index.enable-at-least-one-shipping'));

    $this->assertDatabaseMissing('core_config', [
        'code' => 'sales.carriers.flatrate.title',
        'value' => $title,
    ]);
});

it('should save a shipping configuration that keeps one carrier enabled', function (): void {
    $this->loginAsAdmin();

    $title = fake()->unique()->sentence();

    postJson(route('admin.configuration.store', ['sales', 'carriers']), [
        'sales' => [
            'carriers' => [
                'flatrate' => ['active' => 1, 'title' => $title],
                'free' => ['active' => 0],
            ],
        ],
    ])
        ->assertRedirect()
        ->assertSessionHas('success', trans('admin::app.configuration.index.save-message'));

    $this->assertDatabaseHas('core_config', [
        'code' => 'sales.carriers.flatrate.title',
        'value' => $title,
    ]);
});

it('should refuse a payment configuration that disables every method', function (): void {
    $this->loginAsAdmin();

    $title = fake()->unique()->sentence();

    postJson(route('admin.configuration.store', ['sales', 'payment_methods']), [
        'sales' => [
            'payment_methods' => [
                'cashondelivery' => ['active' => 0, 'title' => $title],
                'moneytransfer' => ['active' => 0],
            ],
        ],
    ])
        ->assertRedirect()
        ->assertSessionHas('error', trans('admin::app.configuration.index.enable-at-least-one-payment'));

    $this->assertDatabaseMissing('core_config', [
        'code' => 'sales.payment_methods.cashondelivery.title',
        'value' => $title,
    ]);
});

it('should save a payment configuration that keeps one method enabled', function (): void {
    $this->loginAsAdmin();

    $title = fake()->unique()->sentence();

    postJson(route('admin.configuration.store', ['sales', 'payment_methods']), [
        'sales' => [
            'payment_methods' => [
                'cashondelivery' => ['active' => 1, 'title' => $title],
                'moneytransfer' => ['active' => 0],
            ],
        ],
    ])
        ->assertRedirect()
        ->assertSessionHas('success', trans('admin::app.configuration.index.save-message'));

    $this->assertDatabaseHas('core_config', [
        'code' => 'sales.payment_methods.cashondelivery.title',
        'value' => $title,
    ]);
});

// ============================================================================
// Download
// ============================================================================

it('should download an uploaded configuration file', function (): void {
    Storage::fake();

    Storage::put('configurations/logo.png', 'file-contents');

    CoreConfig::factory()->create([
        'code' => 'general.design.admin_logo.logo_image',
        'value' => 'configurations/logo.png',
    ]);

    $this->loginAsAdmin();

    get(route('admin.configuration.download', ['general', 'design', 'logo.png']))
        ->assertOk()
        ->assertDownload('logo.png');
});

it('should not find a configuration file that was never uploaded', function (): void {
    $this->loginAsAdmin();

    get(route('admin.configuration.download', ['general', 'general', 'wffe']))
        ->assertNotFound();
});

it('should not find a configuration file missing from the disk', function (): void {
    Storage::fake();

    CoreConfig::factory()->create([
        'code' => 'general.design.admin_logo.logo_image',
        'value' => 'configurations/missing.png',
    ]);

    $this->loginAsAdmin();

    get(route('admin.configuration.download', ['general', 'design', 'missing.png']))
        ->assertNotFound();
});

// ============================================================================
// Dependent Fields
// ============================================================================

it('should save a dependent field while its depend condition is met', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.configuration.index', ['general', 'gdpr']), [
        'general' => [
            'gdpr' => [
                'agreement' => [
                    'enabled' => '1',
                    'agreement_label' => 'I agree, truly.',
                ],
            ],
        ],
    ])->assertRedirect();

    $this->assertDatabaseHas('core_config', [
        'code' => 'general.gdpr.agreement.agreement_label',
        'value' => 'I agree, truly.',
    ]);
});

it('should not save a dependent field while its depend condition is off', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.configuration.index', ['general', 'gdpr']), [
        'general' => [
            'gdpr' => [
                'agreement' => [
                    'enabled' => '0',
                    'agreement_label' => '',
                ],
            ],
        ],
    ])->assertRedirect();

    $this->assertDatabaseMissing('core_config', [
        'code' => 'general.gdpr.agreement.agreement_label',
    ]);
});

// ============================================================================
// Multiselect Fields
// ============================================================================

it('should save the chosen options of a multiselect joined by commas', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.configuration.index', ['magic_ai', 'admin_features']), [
        'magic_ai' => [
            'admin_features' => [
                'text_generation' => [
                    'enabled' => '1',
                    'providers' => ['anthropic', 'openai'],
                ],
            ],
        ],
    ])->assertRedirect();

    $this->assertDatabaseHas('core_config', [
        'code' => 'magic_ai.admin_features.text_generation.providers',
        'value' => 'anthropic,openai',
    ]);
});

it('should clear a multiselect posted with nothing chosen', function (): void {
    $this->loginAsAdmin();

    CoreConfig::query()->create([
        'code' => 'magic_ai.admin_features.text_generation.providers',
        'value' => 'anthropic,openai',
    ]);

    postJson(route('admin.configuration.index', ['magic_ai', 'admin_features']), [
        'magic_ai' => [
            'admin_features' => [
                'text_generation' => [
                    'enabled' => '1',
                    'providers' => '',
                ],
            ],
        ],
    ])->assertRedirect();

    $this->assertDatabaseHas('core_config', [
        'code' => 'magic_ai.admin_features.text_generation.providers',
        'value' => '',
    ]);
});
