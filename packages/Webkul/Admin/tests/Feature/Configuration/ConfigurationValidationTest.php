<?php

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

/**
 * The payload saving the header offer's redirection title, over its length limit, with any extra request fields.
 */
function overlongHeaderOfferPayload(array $extra = []): array
{
    return [
        'locale' => core()->getDefaultLocaleCodeFromDefaultChannel(),
        'channel' => core()->getDefaultChannel()->code,
        'general' => [
            'content' => [
                'header_offer' => [
                    'redirection_title' => str_repeat('a', 30),
                ],
            ],
        ],
        ...$extra,
    ];
}

// ============================================================================
// Validation
// ============================================================================

it('should validate a submitted configuration field against its own rules when the request describes none', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.configuration.store', ['general', 'content']), overlongHeaderOfferPayload())
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('general.content.header_offer.redirection_title');

    $this->assertDatabaseMissing('core_config', [
        'code' => 'general.content.header_offer.redirection_title',
        'value' => str_repeat('a', 30),
    ]);
});

it('should ignore the rules a request describes for a configuration field', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.configuration.store', ['general', 'content']), overlongHeaderOfferPayload([
        'keys' => [
            json_encode([
                'key' => 'general.content.header_offer',
                'fields' => [['name' => 'redirection_title', 'validation' => 'nullable']],
            ]),
        ],
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('general.content.header_offer.redirection_title');

    $this->assertDatabaseMissing('core_config', [
        'code' => 'general.content.header_offer.redirection_title',
        'value' => str_repeat('a', 30),
    ]);
});

// ============================================================================
// Storefront
// ============================================================================

it('should strip script from the footer copyright content on the storefront', function (): void {
    $this->setConfig(
        'general.content.footer.copyright_content',
        '<a href="/page/about-us">About Us</a><script>alert(document.domain)</script>',
    );

    get(route('shop.home.index'))
        ->assertOk()
        ->assertSee('<a href="/page/about-us">About Us</a>', false)
        ->assertDontSee('alert(document.domain)', false);
});

// ============================================================================
// Search Query Length
// ============================================================================
/**
 * The payload saving the storefront search box's query length bounds.
 *
 * @return array<string, mixed>
 */
function queryLengthPayload(string $min, string $max): array
{
    return [
        'locale' => core()->getDefaultLocaleCodeFromDefaultChannel(),
        'channel' => core()->getDefaultChannel()->code,
        'search_engines' => [
            'elastic' => [
                'settings' => [
                    'min_query_length' => $min,
                    'max_query_length' => $max,
                ],
            ],
        ],
    ];
}

it('should refuse a search query length whose maximum is below its minimum', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.configuration.store', ['search_engines', 'elastic']), queryLengthPayload('10000', '0'))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('search_engines.elastic.settings.max_query_length');

    $this->assertDatabaseMissing('core_config', [
        'code' => 'search_engines.elastic.settings.max_query_length',
        'value' => '0',
    ]);
});

it('should refuse a search query length that lets no character through', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.configuration.store', ['search_engines', 'elastic']), queryLengthPayload('0', '0'))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('search_engines.elastic.settings.max_query_length');
});

it('should accept a search query length the storefront can use', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.configuration.store', ['search_engines', 'elastic']), queryLengthPayload('3', '128'))
        ->assertRedirect();

    $this->assertDatabaseHas('core_config', [
        'code' => 'search_engines.elastic.settings.max_query_length',
        'value' => '128',
    ]);
});
