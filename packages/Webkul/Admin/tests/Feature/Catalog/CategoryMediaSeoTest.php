<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Webkul\Attribute\Models\Attribute;
use Webkul\Category\Models\Category;
use Webkul\Core\Models\Locale;
use Webkul\Faker\Helpers\Category as CategoryFaker;

use function Pest\Laravel\get;
use function Pest\Laravel\putJson;

/**
 * Create a category whose logo and banner files exist on the storage disk.
 */
function makeCategoryWithLogo(): Category
{
    $category = (new CategoryFaker)->factory()->create();

    $category->logo_path = 'categories/'.$category->id.'/kd83nfhs.webp';

    $category->banner_path = 'categories/'.$category->id.'/pw81mcka.webp';

    $category->save();

    Storage::put($category->logo_path, 'logo-contents');

    Storage::put($category->banner_path, 'banner-contents');

    return $category;
}

/**
 * The payload that updates a category, with the given fields overriding the defaults.
 */
function categoryUpdatePayload(Category $category, array $extra = []): array
{
    return array_merge([
        'en' => [
            'name' => fake()->name(),
            'description' => substr(fake()->paragraph(), 0, 50),
            'slug' => $category->slug,
        ],
        'locale' => config('app.locale'),
        'attributes' => Attribute::query()->where('is_filterable', 1)->pluck('id')->toArray(),
        'position' => 1,
    ], $extra);
}

// ============================================================================
// Edit Page
// ============================================================================

it('should render the seo drawer on the category edit page', function (): void {
    Storage::fake();

    $category = makeCategoryWithLogo();

    $this->loginAsAdmin();

    get(route('admin.catalog.categories.edit', $category->id))
        ->assertOk()
        ->assertSee('logo_meta')
        ->assertSee('banner_meta')
        ->assertSee(trans('admin::app.components.media.images.seo.alt-text'));
});

it('should show the logo alt text of the locale being edited', function (?string $frenchAltText): void {
    Storage::fake();

    if (! Locale::query()->where('code', 'fr')->exists()) {
        Locale::factory()->create(['code' => 'fr', 'name' => 'French']);
    }

    $category = makeCategoryWithLogo();

    $category->translateOrNew('en')->logo_alt = 'EnglishLogoAlt';

    $category->translateOrNew('fr')->fill([
        'name' => 'Hiver',
        'slug' => $category->slug,
        'logo_alt' => $frenchAltText,
    ]);

    $category->save();

    $this->loginAsAdmin();

    $response = get(route('admin.catalog.categories.edit', ['id' => $category->id, 'locale' => 'fr']))
        ->assertOk()
        ->assertDontSee('EnglishLogoAlt');

    if ($frenchAltText) {
        $response->assertSee($frenchAltText);
    }
})->with([
    'translated' => 'FrenchLogoAlt',
    'not translated' => null,
]);

// ============================================================================
// Saving Image Meta
// ============================================================================

it('should save the alt text of the category logo and banner', function (): void {
    Storage::fake();

    $category = makeCategoryWithLogo();

    $this->loginAsAdmin();

    putJson(route('admin.catalog.categories.update', $category->id), categoryUpdatePayload($category, [
        'logo_path' => ['logo_path' => ''],
        'logo_meta' => ['logo_path' => ['alt_text' => 'Winter collection logo']],
        'banner_path' => ['banner_path' => ''],
        'banner_meta' => ['banner_path' => ['alt_text' => 'Winter collection banner']],
    ]))->assertRedirect(route('admin.catalog.categories.index'));

    $category = $category->fresh();

    expect($category->logo_alt)->toBe('Winter collection logo');

    expect($category->banner_alt)->toBe('Winter collection banner');
});

it('should rename the category logo file', function (): void {
    Storage::fake();

    $category = makeCategoryWithLogo();

    $originalPath = $category->logo_path;

    $this->loginAsAdmin();

    putJson(route('admin.catalog.categories.update', $category->id), categoryUpdatePayload($category, [
        'logo_path' => ['logo_path' => ''],
        'logo_meta' => ['logo_path' => ['file_name' => 'Winter Collection Logo']],
        'banner_path' => ['banner_path' => ''],
    ]))->assertRedirect(route('admin.catalog.categories.index'));

    $expected = 'categories/'.$category->id.'/winter-collection-logo.webp';

    expect($category->fresh()->logo_path)->toBe($expected);

    Storage::assertExists($expected);

    Storage::assertMissing($originalPath);
});

// ============================================================================
// Uploads
// ============================================================================

it('should name a newly uploaded category logo after the requested file name', function (): void {
    Storage::fake();

    $category = (new CategoryFaker)->factory()->create();

    $this->loginAsAdmin();

    putJson(route('admin.catalog.categories.update', $category->id), categoryUpdatePayload($category, [
        'logo_path' => ['image_0' => UploadedFile::fake()->image('DSC_0002.png', 20, 20)],
        'logo_meta' => ['image_0' => ['alt_text' => 'Winter collection logo', 'file_name' => 'Winter Collection Logo']],
    ]))->assertRedirect(route('admin.catalog.categories.index'));

    $category = $category->fresh();

    expect($category->logo_path)->toBe('categories/'.$category->id.'/winter-collection-logo.webp');

    expect($category->logo_alt)->toBe('Winter collection logo');

    Storage::assertExists($category->logo_path);
});

// ============================================================================
// Validation And Removal
// ============================================================================

it('should reject a category alt text longer than the column allows', function (): void {
    Storage::fake();

    $category = makeCategoryWithLogo();

    $this->loginAsAdmin();

    putJson(route('admin.catalog.categories.update', $category->id), categoryUpdatePayload($category, [
        'logo_path' => ['logo_path' => ''],
        'logo_meta' => ['logo_path' => ['alt_text' => str_repeat('a', 256)]],
    ]))->assertUnprocessable();
});

it('should drop the alt text when the category image is removed', function (): void {
    Storage::fake();

    $category = makeCategoryWithLogo();

    $category->translateOrNew('en')->logo_alt = 'Winter collection logo';

    $category->save();

    $this->loginAsAdmin();

    putJson(route('admin.catalog.categories.update', $category->id), categoryUpdatePayload($category, [
        'banner_path' => ['banner_path' => ''],
    ]))->assertRedirect(route('admin.catalog.categories.index'));

    $category = $category->fresh();

    expect($category->logo_path)->toBeNull();

    expect($category->logo_alt)->toBeNull();
});
