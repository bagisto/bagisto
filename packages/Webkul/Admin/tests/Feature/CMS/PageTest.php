<?php

use Webkul\CMS\Models\Page;
use Webkul\CMS\Models\PageTranslation;
use Webkul\Core\Models\Channel;
use Webkul\Core\Models\ChannelTranslation;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

/**
 * Create a CMS page with its translation and channel assignment.
 */
function createCmsPage(array $overrides = []): Page
{
    $page = Page::factory()->create();

    PageTranslation::factory()->create(array_merge([
        'cms_page_id' => $page->id,
    ], $overrides));

    $page->channels()->sync([1]);

    return $page->fresh();
}

// ============================================================================
// Index
// ============================================================================

it('should return the CMS pages index page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.cms.index'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.cms.index.title'));
});

it('should list the CMS page channels by their names in the current locale', function (): void {
    $channel = Channel::factory()->create();

    $channel->translations()->update(['name' => $name = 'Zeta '.fake()->unique()->lexify('??????')]);

    ChannelTranslation::factory()->create([
        'channel_id' => $channel->id,
        'locale' => 'fr',
        'name' => 'Canal '.fake()->unique()->lexify('??????'),
    ]);

    $page = createCmsPage(['locale' => 'en']);

    $page->channels()->sync([core()->getDefaultChannel()->id, $channel->id]);

    $this->loginAsAdmin();

    getJson(route('admin.cms.index', [
        'filters' => ['id' => [$page->id]],
    ]), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->assertJsonCount(1, 'records')
        ->assertJsonPath('records.0.channel', core()->getDefaultChannel()->name.', '.$name);
});

it('should deny guest access to the CMS pages index page', function (): void {
    get(route('admin.cms.index'))
        ->assertRedirect(route('admin.session.create'));
});

// ============================================================================
// Create
// ============================================================================

it('should return the CMS page create page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.cms.create'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.cms.create.title'));
});

// ============================================================================
// Store
// ============================================================================

it('should store a newly created CMS page', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.cms.store'), [
        'page_title' => $title = fake()->sentence(),
        'url_key' => $urlKey = fake()->unique()->slug(),
        'html_content' => '<p>Test content</p>',
        'channels' => [1],
        'meta_title' => fake()->sentence(),
        'meta_keywords' => fake()->words(3, true),
        'meta_description' => fake()->sentence(),
    ])
        ->assertRedirect(route('admin.cms.index'));

    $this->assertDatabaseHas('cms_page_translations', [
        'page_title' => $title,
        'url_key' => $urlKey,
    ]);
});

it('should fail validation when required fields are missing on store', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.cms.store'))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('url_key')
        ->assertJsonValidationErrorFor('page_title')
        ->assertJsonValidationErrorFor('html_content')
        ->assertJsonValidationErrorFor('channels');
});

it('should fail validation when url_key already exists on store', function (): void {
    $existingPage = createCmsPage(['url_key' => 'existing-slug']);

    $this->loginAsAdmin();

    postJson(route('admin.cms.store'), [
        'page_title' => fake()->sentence(),
        'url_key' => 'existing-slug',
        'html_content' => '<p>Content</p>',
        'channels' => [1],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('url_key');
});

it('should store a CMS page with a url_key another channel already uses', function (): void {
    createCmsPage(['url_key' => 'about-us']);

    $channel = Channel::factory()->create();

    $this->loginAsAdmin();

    postJson(route('admin.cms.store'), [
        'page_title' => fake()->sentence(),
        'url_key' => 'about-us',
        'html_content' => '<p>Content</p>',
        'channels' => [$channel->id],
    ])
        ->assertRedirect(route('admin.cms.index'));

    $page = Page::whereHas('channels', fn ($query) => $query->where('id', $channel->id))->first();

    expect($page->translations()->where('url_key', 'about-us')->exists())->toBeTrue();
});

it('should fail validation when url_key exists on one of the requested channels on store', function (): void {
    createCmsPage(['url_key' => 'about-us']);

    $channel = Channel::factory()->create();

    $this->loginAsAdmin();

    postJson(route('admin.cms.store'), [
        'page_title' => fake()->sentence(),
        'url_key' => 'about-us',
        'html_content' => '<p>Content</p>',
        'channels' => [$channel->id, 1],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('url_key');
});

// ============================================================================
// Edit
// ============================================================================

it('should return the CMS page edit page', function (): void {
    $page = createCmsPage();

    $this->loginAsAdmin();

    get(route('admin.cms.edit', $page->id))
        ->assertOk()
        ->assertSeeText(trans('admin::app.cms.edit.title'));
});

// ============================================================================
// Update
// ============================================================================

it('should update an existing CMS page', function (): void {
    $locale = app()->getLocale();

    $this->loginAsAdmin();

    postJson(route('admin.cms.store'), [
        'page_title' => 'Original Title',
        'url_key' => $originalSlug = fake()->unique()->slug(),
        'html_content' => '<p>Original content</p>',
        'channels' => [1],
    ])
        ->assertRedirect(route('admin.cms.index'));

    $page = Page::whereHas('translations', fn ($q) => $q->where('url_key', $originalSlug))->first();

    putJson(route('admin.cms.update', ['id' => $page->id, 'locale' => $locale]), [
        $locale => [
            'page_title' => $title = fake()->sentence(),
            'url_key' => $originalSlug,
            'html_content' => '<p>Updated content</p>',
        ],
        'channels' => [1],
        'locale' => $locale,
    ])
        ->assertRedirect(route('admin.cms.index'));

    $this->assertDatabaseHas('cms_page_translations', [
        'cms_page_id' => $page->id,
        'page_title' => $title,
        'url_key' => $originalSlug,
        'locale' => $locale,
    ]);
});

it('should check the url_key against the pages of the requested channels on update', function (): void {
    $locale = app()->getLocale();

    createCmsPage(['url_key' => 'about-us', 'locale' => $locale]);

    $channel = Channel::factory()->create();

    $page = createCmsPage(['url_key' => 'about-us', 'locale' => $locale]);

    $page->channels()->sync([$channel->id]);

    $this->loginAsAdmin();

    putJson(route('admin.cms.update', ['id' => $page->id, 'locale' => $locale]), [
        $locale => [
            'page_title' => fake()->sentence(),
            'url_key' => 'about-us',
            'html_content' => '<p>Content</p>',
        ],
        'channels' => [$channel->id],
        'locale' => $locale,
    ])
        ->assertRedirect(route('admin.cms.index'));

    putJson(route('admin.cms.update', ['id' => $page->id, 'locale' => $locale]), [
        $locale => [
            'page_title' => fake()->sentence(),
            'url_key' => 'about-us',
            'html_content' => '<p>Content</p>',
        ],
        'channels' => [$channel->id, 1],
        'locale' => $locale,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor("{$locale}.url_key");
});

it('should fail validation when required fields are missing on update', function (): void {
    $page = createCmsPage();
    $locale = app()->getLocale();

    $this->loginAsAdmin();

    putJson(route('admin.cms.update', $page->id), [
        $locale => [],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor("{$locale}.url_key")
        ->assertJsonValidationErrorFor("{$locale}.page_title")
        ->assertJsonValidationErrorFor("{$locale}.html_content")
        ->assertJsonValidationErrorFor('channels');
});

it('should refuse a page title or url key longer than their columns hold on update', function (): void {
    $page = createCmsPage();
    $locale = app()->getLocale();

    $this->loginAsAdmin();

    putJson(route('admin.cms.update', $page->id), [
        $locale => [
            'page_title' => str_repeat('a', 256),
            'url_key' => str_repeat('b', 256),
            'html_content' => '<p>Content</p>',
        ],
        'channels' => [1],
        'locale' => $locale,
    ])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(["{$locale}.page_title", "{$locale}.url_key"]);
});

// ============================================================================
// Delete
// ============================================================================

it('should delete a CMS page', function (): void {
    $page = createCmsPage();

    $this->loginAsAdmin();

    deleteJson(route('admin.cms.delete', $page->id))
        ->assertOk()
        ->assertJsonPath('message', trans('admin::app.cms.delete-success'));

    $this->assertDatabaseMissing('cms_pages', ['id' => $page->id]);
    $this->assertDatabaseMissing('cms_page_translations', ['cms_page_id' => $page->id]);
});

// ============================================================================
// Mass Delete
// ============================================================================

it('should mass delete CMS pages', function (): void {
    $pages = collect([createCmsPage(), createCmsPage()]);

    $this->loginAsAdmin();

    postJson(route('admin.cms.mass_delete'), [
        'indices' => $pages->pluck('id')->toArray(),
    ])
        ->assertOk()
        ->assertJsonPath('message', trans('admin::app.cms.index.datagrid.mass-delete-success'));

    foreach ($pages as $page) {
        $this->assertDatabaseMissing('cms_pages', ['id' => $page->id]);
    }
});
