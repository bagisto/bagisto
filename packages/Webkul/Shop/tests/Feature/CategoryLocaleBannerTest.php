<?php

use Illuminate\Support\Facades\Storage;
use Webkul\Category\Models\Category;
use Webkul\Shop\Http\Resources\CategoryResource;

/**
 * Create a category translated in English and French, with a banner file in each of the given locales.
 */
function categoryWithBannerIn(array $localeCodes): Category
{
    $category = Category::factory()->create();

    foreach (['en', 'fr'] as $localeCode) {
        $category->translateOrNew($localeCode)->fill([
            'name' => 'Banner '.$localeCode,
            'slug' => 'banner-'.$category->id,
        ]);
    }

    foreach ($localeCodes as $localeCode) {
        $path = 'categories/'.$category->id.'/'.$localeCode.'.webp';

        Storage::put($path, 'banner-contents');

        $category->translate($localeCode)->banner_path = $path;
    }

    $category->save();

    return $category->fresh();
}

beforeEach(function (): void {
    Storage::fake();
});

// ============================================================================
// Locale Banner
// ============================================================================

it('should show the banner of the current locale', function (string $localeCode): void {
    $category = categoryWithBannerIn(['en', 'fr']);

    app()->setLocale($localeCode);

    $path = 'categories/'.$category->id.'/'.$localeCode.'.webp';

    expect($category->banner_url)->toBe(Storage::url($path))
        ->and((new CategoryResource($category))->resolve(request())['banner']['original_image_url'])->toEndWith($path);
})->with(['en', 'fr']);

it('should fall back to the banner of the default locale when the current one has none', function (): void {
    $category = categoryWithBannerIn([core()->getDefaultLocaleCodeFromDefaultChannel()]);

    app()->setLocale('fr');

    expect($category->banner_path)->toBe('categories/'.$category->id.'/en.webp');
});

it('should leave the banner out when no locale has one', function (): void {
    $category = categoryWithBannerIn([]);

    expect($category->banner_url)->toBeNull()
        ->and((new CategoryResource($category))->resolve(request()))->not->toHaveKey('banner');
});
