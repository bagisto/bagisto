<?php

use Illuminate\Support\Facades\DB;
use Webkul\Core\Models\Channel;
use Webkul\Core\Models\Locale;

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

// ============================================================================
// Configuration Page
// ============================================================================

it('should return the captcha configuration page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.configuration.index', ['customer', 'captcha']))
        ->assertOk()
        ->assertSeeText(trans('admin::app.configuration.index.customer.captcha.title'))
        ->assertSeeText(trans('admin::app.configuration.index.customer.captcha.credentials.title'));
});

it('should display captcha configuration form fields', function (): void {
    $this->loginAsAdmin();

    get(route('admin.configuration.index', ['customer', 'captcha']))
        ->assertOk()
        ->assertSee('customer[captcha][credentials][status]', false)
        ->assertSee('customer[captcha][credentials][project_id]', false)
        ->assertSee('customer[captcha][credentials][api_key]', false)
        ->assertSee('customer[captcha][credentials][site_key]', false)
        ->assertSee('customer[captcha][credentials][score_threshold]', false);
});

it('should display existing captcha configuration values', function (): void {
    $credentials = [
        'status' => '1',
        'project_id' => 'display-test-project',
        'site_key' => '6LeIxAcTAAAAAJcZVRqyHh71DISPLAY',
    ];

    $this->setConfig([
        'customer.captcha.credentials.status' => $credentials['status'],
        'customer.captcha.credentials.project_id' => $credentials['project_id'],
        'customer.captcha.credentials.site_key' => $credentials['site_key'],
    ]);

    $this->loginAsAdmin();

    get(route('admin.configuration.index', ['customer', 'captcha']))
        ->assertOk()
        ->assertSee($credentials['project_id'])
        ->assertSee($credentials['site_key']);
});

// ============================================================================
// Saving
// ============================================================================

it('should save captcha configuration with all required fields', function (): void {
    $channel = Channel::factory()->create();

    $locale = Locale::factory()->create();

    $credentials = [
        'status' => '1',
        'project_id' => 'test-project-123',
        'api_key' => 'AIzaSyD-test-api-key-123',
        'site_key' => '6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI',
        'score_threshold' => '0.7',
    ];

    $this->loginAsAdmin();

    postJson(route('admin.configuration.store', ['customer', 'captcha']), [
        'locale' => $locale->code,
        'channel' => $channel->code,
        'customer' => [
            'captcha' => [
                'credentials' => $credentials,
            ],
        ],
    ])
        ->assertRedirect()
        ->assertSessionHas('success', trans('admin::app.configuration.index.save-message'));

    $this->assertDatabaseHas('core_config', [
        'code' => 'customer.captcha.credentials.status',
        'value' => $credentials['status'],
    ]);

    $this->assertDatabaseHas('core_config', [
        'code' => 'customer.captcha.credentials.project_id',
        'value' => $credentials['project_id'],
    ]);

    $this->assertDatabaseHas('core_config', [
        'code' => 'customer.captcha.credentials.api_key',
        'value' => $credentials['api_key'],
    ]);

    $this->assertDatabaseHas('core_config', [
        'code' => 'customer.captcha.credentials.site_key',
        'value' => $credentials['site_key'],
    ]);

    $this->assertDatabaseHas('core_config', [
        'code' => 'customer.captcha.credentials.score_threshold',
        'value' => $credentials['score_threshold'],
    ]);
});

it('should update existing captcha configuration', function (): void {
    $channel = Channel::factory()->create();

    $locale = Locale::factory()->create();

    $oldCredentials = [
        'status' => '0',
        'project_id' => 'old-project-id',
    ];

    $newCredentials = [
        'status' => '1',
        'project_id' => 'new-project-456',
        'api_key' => 'AIzaSyD-new-api-key',
        'site_key' => '6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_NEW',
        'score_threshold' => '0.8',
    ];

    $this->setConfig([
        'customer.captcha.credentials.status' => $oldCredentials['status'],
        'customer.captcha.credentials.project_id' => $oldCredentials['project_id'],
    ]);

    $this->loginAsAdmin();

    postJson(route('admin.configuration.store', ['customer', 'captcha']), [
        'locale' => $locale->code,
        'channel' => $channel->code,
        'customer' => [
            'captcha' => [
                'credentials' => $newCredentials,
            ],
        ],
    ])
        ->assertRedirect()
        ->assertSessionHas('success', trans('admin::app.configuration.index.save-message'));

    $this->assertDatabaseHas('core_config', [
        'code' => 'customer.captcha.credentials.status',
        'value' => $newCredentials['status'],
    ]);

    $this->assertDatabaseHas('core_config', [
        'code' => 'customer.captcha.credentials.project_id',
        'value' => $newCredentials['project_id'],
    ]);
});

it('should save captcha configuration with status disabled', function (): void {
    $channel = Channel::factory()->create();

    $locale = Locale::factory()->create();

    $this->setConfig('customer.captcha.credentials.status', '1');

    $this->loginAsAdmin();

    postJson(route('admin.configuration.store', ['customer', 'captcha']), [
        'locale' => $locale->code,
        'channel' => $channel->code,
        'customer' => [
            'captcha' => [
                'credentials' => [
                    'status' => '0',
                ],
            ],
        ],
    ])
        ->assertRedirect();

    $this->assertDatabaseHas('core_config', [
        'code' => 'customer.captcha.credentials.status',
        'value' => '0',
    ]);
});

it('should save captcha configuration with different score thresholds', function (): void {
    $channel = Channel::factory()->create();

    $locale = Locale::factory()->create();

    $this->loginAsAdmin();

    $threshold = '0.7';

    postJson(route('admin.configuration.store', ['customer', 'captcha']), [
        'locale' => $locale->code,
        'channel' => $channel->code,
        'customer' => [
            'captcha' => [
                'credentials' => [
                    'score_threshold' => $threshold,
                ],
            ],
        ],
    ])
        ->assertRedirect();

    $this->assertDatabaseHas('core_config', [
        'code' => 'customer.captcha.credentials.score_threshold',
        'value' => $threshold,
    ]);

    $threshold = '0.9';

    postJson(route('admin.configuration.store', ['customer', 'captcha']), [
        'locale' => $locale->code,
        'channel' => $channel->code,
        'customer' => [
            'captcha' => [
                'credentials' => [
                    'score_threshold' => $threshold,
                ],
            ],
        ],
    ])
        ->assertRedirect();

    $this->assertDatabaseHas('core_config', [
        'code' => 'customer.captcha.credentials.score_threshold',
        'value' => $threshold,
    ]);
});

it('should handle special characters in API keys and site keys', function (): void {
    $channel = Channel::factory()->create();

    $locale = Locale::factory()->create();

    $specialApiKey = 'AIzaSyD-9_8a7b6c5d4e3f2g1h0_SPECIAL-CHARS';

    $specialSiteKey = '6LeIxAcTAAAAAJcZVRqyHh71-_SPECIAL';

    $this->loginAsAdmin();

    postJson(route('admin.configuration.store', ['customer', 'captcha']), [
        'locale' => $locale->code,
        'channel' => $channel->code,
        'customer' => [
            'captcha' => [
                'credentials' => [
                    'api_key' => $specialApiKey,
                    'site_key' => $specialSiteKey,
                ],
            ],
        ],
    ])
        ->assertRedirect();

    $this->assertDatabaseHas('core_config', [
        'code' => 'customer.captcha.credentials.api_key',
        'value' => $specialApiKey,
    ]);

    $this->assertDatabaseHas('core_config', [
        'code' => 'customer.captcha.credentials.site_key',
        'value' => $specialSiteKey,
    ]);
});

// ============================================================================
// Hidden Fields
// ============================================================================

it('should not store a blank over a hidden field, so its default still applies', function (): void {
    DB::table('core_config')->where('code', 'customer.captcha.credentials.score_threshold')->delete();

    $this->loginAsAdmin();

    postJson(route('admin.configuration.index', ['customer', 'captcha']), [
        'customer' => [
            'captcha' => [
                'credentials' => [
                    'status' => '0',
                    'project_id' => '',
                    'api_key' => '',
                    'site_key' => '',
                    'score_threshold' => '',
                ],
            ],
        ],
    ])->assertRedirect();

    $this->assertDatabaseMissing('core_config', [
        'code' => 'customer.captcha.credentials.score_threshold',
    ]);

    expect(core()->getConfigData('customer.captcha.credentials.score_threshold'))->toBe('0.5');
});
