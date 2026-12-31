<?php

use Webkul\Category\Models\Category;
use Webkul\Product\Helpers\Toolbar;

use function Pest\Laravel\get;

/**
 * The storefront path of a new category under the current channel root.
 */
function listingPath(): string
{
    $category = Category::factory()
        ->hasTranslations()
        ->create(['parent_id' => core()->getCurrentChannel()->root_category_id]);

    return route('shop.product_or_category.index', $category->translate('en')->slug, false);
}

/**
 * The sort, page size and view a category page renders as the visitor's choice.
 */
function renderedListingChoice(string $path): array
{
    preg_match(
        "/applied:\s*\{\s*sort:\s*'([^']*)',\s*limit:\s*'([^']*)',\s*mode:\s*'([^']*)'/",
        get($path)->assertOk()->getContent(),
        $match
    );

    return array_slice($match, 1);
}

/**
 * The sort, page size and view a category page shows a visitor who asks for none.
 *
 * @return array<int, mixed>
 */
function defaultListingChoice(): array
{
    $toolbar = app(Toolbar::class);

    return [$toolbar->getOrder([])['value'], (string) $toolbar->getLimit([]), $toolbar->getMode([])];
}

beforeEach(function (): void {
    $this->useIsolatedPageCache();
});

// ============================================================================
// Listing Choices In The Query String
// ============================================================================

it('should not serve the plain listing with the choices another visitor asked for', function (): void {
    $path = listingPath();

    renderedListingChoice($path.'?mode=list&limit=24&sort=price-desc');

    expect(renderedListingChoice($path))->toBe(defaultListingChoice());
});

it('should serve a visitor the choices they asked for when the plain listing is already cached', function (): void {
    $path = listingPath();

    renderedListingChoice($path);

    expect(renderedListingChoice($path.'?mode=list&limit=24&sort=price-desc'))->toBe(['price-desc', '24', 'list']);
});

it('should cache choices the store does not offer under the plain listing', function (): void {
    $path = listingPath();

    expect(renderedListingChoice($path.'?mode=poster&limit=9999&sort=rank'))->toBe(defaultListingChoice());

    $this->assertPageCached($this->pageRequest($path));
});
