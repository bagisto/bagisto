<?php

use Webkul\Attribute\Models\Attribute;
use Webkul\Category\Models\Category;
use Webkul\CMS\Models\Page;
use Webkul\CMS\Models\PageTranslation;
use Webkul\Core\Models\Locale;
use Webkul\Marketing\Models\URLRewrite;
use Webkul\Product\Models\Product;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\get;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

/**
 * Create a simple product with a url key in the current locale.
 */
function productWithURLKey(string $urlKey): Product
{
    return test()->createSimpleProduct([
        'url_key' => ['text_value' => $urlKey, 'locale' => app()->getLocale()],
    ]);
}

/**
 * Save the admin product form with a new url key.
 */
function saveProductURLKey(Product $product, string $urlKey): void
{
    putJson(route('admin.catalog.products.update', $product->id), [
        'sku' => $product->sku,
        'url_key' => $urlKey,
        'name' => $product->name,
        'short_description' => 'Short description.',
        'description' => 'Description.',
        'price' => 10,
        'weight' => 1,
        'channel' => core()->getDefaultChannelCode(),
        'locale' => app()->getLocale(),
        'status' => 1,
        'visible_individually' => 1,
        'new' => 0,
        'featured' => 0,
        'guest_checkout' => 1,
    ])->assertRedirect(route('admin.catalog.products.index'));
}

/**
 * Save the admin category form with a name and a new slug.
 */
function saveCategorySlug(Category $category, string $name, string $slug): void
{
    $locale = app()->getLocale();

    putJson(route('admin.catalog.categories.update', $category->id), [
        $locale => [
            'name' => $name,
            'description' => 'Description.',
            'slug' => $slug,
        ],
        'locale' => $locale,
        'attributes' => Attribute::query()->where('is_filterable', 1)->pluck('id')->toArray(),
        'position' => 1,
    ])->assertRedirect(route('admin.catalog.categories.index'));
}

/**
 * Create a page of the default channel with a url key and a text of its own in one locale.
 */
function pageWithURLKey(string $urlKey, string $content, string $locale = 'en'): Page
{
    $page = Page::factory()->create();

    PageTranslation::factory()->create([
        'cms_page_id' => $page->id,
        'url_key' => $urlKey,
        'html_content' => '<p>'.$content.'</p>',
        'locale' => $locale,
    ]);

    $page->channels()->sync([core()->getDefaultChannel()->id]);

    return $page->fresh();
}

/**
 * Save the admin page form in one locale with a text and a new url key.
 */
function savePageURLKey(Page $page, string $content, string $urlKey, string $locale = 'en'): void
{
    putJson(route('admin.cms.update', ['id' => $page->id, 'locale' => $locale]), [
        $locale => [
            'page_title' => 'Page',
            'url_key' => $urlKey,
            'html_content' => '<p>'.$content.'</p>',
        ],
        'channels' => [core()->getDefaultChannel()->id],
        'locale' => $locale,
    ])->assertRedirect(route('admin.cms.index'));
}

// ============================================================================
// Index
// ============================================================================

it('should return the URL rewrites index page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.marketing.search_seo.url_rewrites.index'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.marketing.search-seo.url-rewrites.index.title'))
        ->assertSeeText(trans('admin::app.marketing.search-seo.url-rewrites.index.create-btn'));
});

it('should deny guest access to the URL rewrites index page', function (): void {
    get(route('admin.marketing.search_seo.url_rewrites.index'))
        ->assertRedirect(route('admin.session.create'));
});

// ============================================================================
// Store
// ============================================================================

it('should store a newly created URL rewrite', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.marketing.search_seo.url_rewrites.store'), [
        'entity_type' => $entityType = fake()->randomElement(['product', 'category', 'cms_page']),
        'request_path' => $requestPath = fake()->url(),
        'target_path' => $targetPath = fake()->url(),
        'redirect_type' => $redirectType = fake()->randomElement([301, 302]),
        'locale' => $locale = core()->getCurrentLocale()->code,
    ])
        ->assertOk()
        ->assertSeeText(trans('admin::app.marketing.search-seo.url-rewrites.index.create.success'));

    $this->assertDatabaseHas('url_rewrites', [
        'entity_type' => $entityType,
        'request_path' => $requestPath,
        'target_path' => $targetPath,
        'redirect_type' => $redirectType,
        'locale' => $locale,
    ]);
});

it('should fail validation when required fields are missing on store', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.marketing.search_seo.url_rewrites.store'))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('entity_type')
        ->assertJsonValidationErrorFor('request_path')
        ->assertJsonValidationErrorFor('target_path')
        ->assertJsonValidationErrorFor('redirect_type')
        ->assertJsonValidationErrorFor('locale');
});

// ============================================================================
// Update
// ============================================================================

it('should update an existing URL rewrite', function (): void {
    $rewrite = URLRewrite::factory()->create();

    $this->loginAsAdmin();

    putJson(route('admin.marketing.search_seo.url_rewrites.update'), [
        'id' => $rewrite->id,
        'entity_type' => $entityType = fake()->randomElement(['product', 'category', 'cms_page']),
        'request_path' => $requestPath = fake()->url(),
        'target_path' => $targetPath = fake()->url(),
        'redirect_type' => $redirectType = fake()->randomElement([301, 302]),
        'locale' => $locale = core()->getCurrentLocale()->code,
    ])
        ->assertOk()
        ->assertSeeText(trans('admin::app.marketing.search-seo.url-rewrites.index.edit.success'));

    $this->assertDatabaseHas('url_rewrites', [
        'id' => $rewrite->id,
        'entity_type' => $entityType,
        'redirect_type' => $redirectType,
    ]);
});

it('should fail validation when required fields are missing on update', function (): void {
    $rewrite = URLRewrite::factory()->create();

    $this->loginAsAdmin();

    putJson(route('admin.marketing.search_seo.url_rewrites.update', $rewrite->id))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('entity_type')
        ->assertJsonValidationErrorFor('request_path')
        ->assertJsonValidationErrorFor('target_path')
        ->assertJsonValidationErrorFor('redirect_type')
        ->assertJsonValidationErrorFor('locale');
});

// ============================================================================
// Delete
// ============================================================================

it('should delete a URL rewrite', function (): void {
    $rewrite = URLRewrite::factory()->create();

    $this->loginAsAdmin();

    deleteJson(route('admin.marketing.search_seo.url_rewrites.delete', $rewrite->id))
        ->assertOk()
        ->assertSeeText(trans('admin::app.marketing.search-seo.url-rewrites.index.edit.delete-success'));

    $this->assertDatabaseMissing('url_rewrites', ['id' => $rewrite->id]);
});

// ============================================================================
// Mass Delete
// ============================================================================

it('should mass delete URL rewrites', function (): void {
    $rewrites = URLRewrite::factory()->count(2)->create();

    $this->loginAsAdmin();

    postJson(route('admin.marketing.search_seo.url_rewrites.mass_delete'), [
        'indices' => $rewrites->pluck('id')->toArray(),
    ])
        ->assertOk()
        ->assertSeeText(trans('admin::app.marketing.search-seo.url-rewrites.index.datagrid.mass-delete-success'));

    foreach ($rewrites as $rewrite) {
        $this->assertDatabaseMissing('url_rewrites', ['id' => $rewrite->id]);
    }
});

// ============================================================================
// Reused URL Keys
// ============================================================================

it('should open a product at the URL key another product used before', function (): void {
    $renamed = productWithURLKey('reused-key');
    $product = productWithURLKey('reused-key-new');

    $this->loginAsAdmin();

    saveProductURLKey($renamed, 'reused-key-old');
    saveProductURLKey($product, 'reused-key');

    get('reused-key')
        ->assertOk()
        ->assertSee($product->name);

    get('reused-key-new')->assertRedirect('reused-key');
});

it('should open a product at the slug a category used before', function (): void {
    $category = Category::factory()->hasTranslations(['slug' => 'reused-key'])->create();
    $product = productWithURLKey('reused-key-new');

    $this->loginAsAdmin();

    saveCategorySlug($category, 'Renamed category', 'reused-key-old');
    saveProductURLKey($product, 'reused-key');

    get('reused-key')
        ->assertOk()
        ->assertSee($product->name);
});

it('should open a category at the slug another category used before', function (): void {
    $renamed = Category::factory()->hasTranslations(['slug' => 'reused-key'])->create();
    $category = Category::factory()->hasTranslations(['slug' => 'reused-key-new'])->create();

    $this->loginAsAdmin();

    saveCategorySlug($renamed, 'Renamed category', 'reused-key-old');
    saveCategorySlug($category, 'Second category', 'reused-key');

    get('reused-key')
        ->assertOk()
        ->assertSee('Second category');

    get('reused-key-new')->assertRedirect('reused-key');
});

it('should open a category whose first slug in a locale is one another category used before', function (): void {
    $renamed = Category::factory()->hasTranslations(['slug' => 'reused-key'])->create();
    $category = Category::factory()->hasTranslations(['slug' => 'reused-key-fr', 'locale' => 'fr'])->create();

    $this->loginAsAdmin();

    saveCategorySlug($renamed, 'Renamed category', 'reused-key-old');
    saveCategorySlug($category, 'Second category', 'reused-key');

    get('reused-key')
        ->assertOk()
        ->assertSee('Second category');
});

it('should open a page at the URL key another page used before', function (): void {
    $renamed = pageWithURLKey('reused-key', 'Renamed page text');
    $page = pageWithURLKey('reused-key-new', 'Second page text');

    $this->loginAsAdmin();

    savePageURLKey($renamed, 'Renamed page text', 'reused-key-old');
    savePageURLKey($page, 'Second page text', 'reused-key');

    get('page/reused-key')
        ->assertOk()
        ->assertSee('Second page text', false);
});

it('should open a page whose first URL key in a locale is one another page used before', function (): void {
    $renamed = pageWithURLKey('reused-key', 'Renamed page text');
    $page = pageWithURLKey('reused-key-fr', 'French page text', 'fr');

    $this->loginAsAdmin();

    savePageURLKey($renamed, 'Renamed page text', 'reused-key-old');
    savePageURLKey($page, 'Second page text', 'reused-key');

    get('page/reused-key')
        ->assertOk()
        ->assertSee('Second page text', false);
});

it('should open a new page in every locale at the URL key another page used before', function (): void {
    $french = Locale::firstOrCreate(['code' => 'fr'], ['name' => 'French', 'direction' => 'ltr']);

    core()->getDefaultChannel()->locales()->syncWithoutDetaching([$french->id]);

    $renamed = pageWithURLKey('reused-key', 'Renamed page text');

    PageTranslation::factory()->create([
        'cms_page_id' => $renamed->id,
        'url_key' => 'reused-key',
        'locale' => 'fr',
    ]);

    $this->loginAsAdmin();

    savePageURLKey($renamed, 'Renamed page text', 'reused-key-old');
    savePageURLKey($renamed, 'Renamed page text', 'reused-key-old', 'fr');

    postJson(route('admin.cms.store'), [
        'page_title' => 'Page',
        'url_key' => 'reused-key',
        'html_content' => '<p>New page text</p>',
        'channels' => [core()->getDefaultChannel()->id],
    ])->assertRedirect(route('admin.cms.index'));

    foreach (['en', 'fr'] as $locale) {
        get('page/reused-key?locale='.$locale)
            ->assertOk()
            ->assertSee('New page text', false);
    }
});

it('should open a product again at the URL key it had before', function (): void {
    $product = productWithURLKey('reused-key');

    $this->loginAsAdmin();

    saveProductURLKey($product, 'reused-key-new');

    get('reused-key')->assertRedirect('reused-key-new');

    saveProductURLKey($product, 'reused-key');

    get('reused-key')->assertOk();

    get('reused-key-new')->assertRedirect('reused-key');
});
