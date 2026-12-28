<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Webkul\Attribute\Models\Attribute;
use Webkul\Category\Models\Category;
use Webkul\Core\Models\Locale;

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

/**
 * Create a category translated in English and French, with the given banner file name per locale.
 */
function categoryWithBanners(array $banners = []): Category
{
    $category = Category::factory()->create();

    foreach (['en', 'fr'] as $localeCode) {
        $category->translateOrNew($localeCode)->fill([
            'name' => 'Banner '.$localeCode,
            'slug' => 'banner-'.$category->id,
            'description' => 'Banner description.',
            'locale_id' => Locale::query()->where('code', $localeCode)->value('id'),
        ]);

        if (! isset($banners[$localeCode])) {
            continue;
        }

        $path = 'categories/'.$category->id.'/'.$banners[$localeCode].'.webp';

        Storage::put($path, 'banner-contents');

        $translation = $category->translate($localeCode);

        $translation->banner_path = $path;

        $translation->banner_alt = 'Alt '.$localeCode;
    }

    $category->save();

    return $category;
}

/**
 * Update a category in one locale through the admin panel, with the given banner fields.
 */
function updateCategoryBanner(Category $category, string $localeCode, array $banner = []): TestResponse
{
    return putJson(route('admin.catalog.categories.update', $category->id), array_merge([
        $localeCode => [
            'name' => 'Banner '.$localeCode,
            'description' => 'Banner description.',
            'slug' => 'banner-'.$category->id,
        ],
        'locale' => $localeCode,
        'attributes' => Attribute::query()->where('is_filterable', 1)->pluck('id')->all(),
        'position' => 1,
    ], $banner))->assertRedirect(route('admin.catalog.categories.index'));
}

beforeEach(function (): void {
    Storage::fake();

    if (! Locale::query()->where('code', 'fr')->exists()) {
        Locale::factory()->create(['code' => 'fr', 'name' => 'French']);
    }

    $this->loginAsAdmin();
});

// ============================================================================
// Create
// ============================================================================

it('should give every locale the banner a category is created with', function (): void {
    $slug = fake()->unique()->slug();

    postJson(route('admin.catalog.categories.store'), [
        'locale' => 'all',
        'slug' => $slug,
        'name' => 'Banner Category',
        'position' => 1,
        'description' => 'Banner description.',
        'attributes' => Attribute::query()->where('is_filterable', 1)->pluck('id')->all(),
        'banner_path' => ['image_0' => UploadedFile::fake()->image('banner.png', 20, 20)],
    ])->assertRedirect(route('admin.catalog.categories.index'));

    $category = Category::query()->whereTranslation('slug', $slug)->firstOrFail();

    expect($category->translate('en')->banner_path)->not->toBeNull()
        ->and($category->translate('fr')->banner_path)->toBe($category->translate('en')->banner_path);

    Storage::assertExists($category->translate('en')->banner_path);
});

// ============================================================================
// Upload
// ============================================================================

it('should replace the banner of the requested locale only', function (): void {
    $category = categoryWithBanners(['en' => 'english', 'fr' => 'french']);

    updateCategoryBanner($category, 'fr', [
        'banner_path' => ['image_0' => UploadedFile::fake()->image('new.png', 20, 20)],
        'banner_meta' => ['image_0' => ['file_name' => 'Soldes', 'alt_text' => 'Soldes']],
    ]);

    $directory = 'categories/'.$category->id;

    $category = $category->fresh();

    expect($category->translate('en')->banner_path)->toBe($directory.'/english.webp')
        ->and($category->translate('en')->banner_alt)->toBe('Alt en')
        ->and($category->translate('fr')->banner_path)->toBe($directory.'/soldes.webp')
        ->and($category->translate('fr')->banner_alt)->toBe('Soldes');

    Storage::assertExists([$directory.'/english.webp', $directory.'/soldes.webp']);

    Storage::assertMissing($directory.'/french.webp');
});

it('should keep the file of a replaced banner while another locale shows it', function (): void {
    $category = categoryWithBanners(['en' => 'shared', 'fr' => 'shared']);

    updateCategoryBanner($category, 'fr', [
        'banner_path' => ['image_0' => UploadedFile::fake()->image('new.png', 20, 20)],
    ]);

    $category = $category->fresh();

    expect($category->translate('en')->banner_path)->toBe('categories/'.$category->id.'/shared.webp')
        ->and($category->translate('fr')->banner_path)->not->toBe($category->translate('en')->banner_path);

    Storage::assertExists([$category->translate('en')->banner_path, $category->translate('fr')->banner_path]);
});

it('should not take a banner path from the locale fields of the request', function (): void {
    $category = categoryWithBanners();

    updateCategoryBanner($category, 'fr', [
        'fr' => [
            'name' => 'Banner fr',
            'description' => 'Banner description.',
            'slug' => 'banner-'.$category->id,
            'banner_path' => 'channels/1/logo.webp',
        ],
        'banner_path' => ['banner_path' => ''],
    ]);

    expect($category->fresh()->translate('fr')->banner_path)->toBeNull();
});

// ============================================================================
// Rename
// ============================================================================

it('should follow a renamed banner in every locale that shows the same file', function (): void {
    $category = categoryWithBanners(['en' => 'shared', 'fr' => 'shared']);

    updateCategoryBanner($category, 'fr', [
        'banner_path' => ['banner_path' => ''],
        'banner_meta' => ['banner_path' => ['file_name' => 'Winter Sale']],
    ]);

    $renamed = 'categories/'.$category->id.'/winter-sale.webp';

    $category = $category->fresh();

    expect($category->translate('en')->banner_path)->toBe($renamed)
        ->and($category->translate('fr')->banner_path)->toBe($renamed);

    Storage::assertExists($renamed);
});

// ============================================================================
// Removal
// ============================================================================

it('should remove the banner and its alt text from the requested locale only', function (): void {
    $category = categoryWithBanners(['en' => 'english', 'fr' => 'french']);

    updateCategoryBanner($category, 'fr');

    $category = $category->fresh();

    expect($category->translate('fr')->banner_path)->toBeNull()
        ->and($category->translate('fr')->banner_alt)->toBeNull()
        ->and($category->translate('en')->banner_path)->toBe('categories/'.$category->id.'/english.webp')
        ->and($category->translate('en')->banner_alt)->toBe('Alt en');

    Storage::assertExists('categories/'.$category->id.'/english.webp');

    Storage::assertMissing('categories/'.$category->id.'/french.webp');
});

it('should delete a shared banner file once the last locale drops it', function (): void {
    $category = categoryWithBanners(['en' => 'shared', 'fr' => 'shared']);

    $path = 'categories/'.$category->id.'/shared.webp';

    updateCategoryBanner($category, 'fr');

    Storage::assertExists($path);

    updateCategoryBanner($category, 'en');

    Storage::assertMissing($path);
});

// ============================================================================
// Edit Page
// ============================================================================

it('should show the banner of the locale being edited', function (): void {
    $category = categoryWithBanners(['en' => 'english', 'fr' => 'french']);

    get(route('admin.catalog.categories.edit', ['id' => $category->id, 'locale' => 'fr']))
        ->assertOk()
        ->assertSee('french.webp')
        ->assertDontSee('english.webp');
});

it('should not show the banner of another locale on a locale that has none', function (): void {
    $category = categoryWithBanners(['en' => 'english']);

    get(route('admin.catalog.categories.edit', ['id' => $category->id, 'locale' => 'fr']))
        ->assertOk()
        ->assertDontSee('english.webp');
});
