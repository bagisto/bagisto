<?php

use Webkul\Customer\Models\Wishlist;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

/**
 * Whether the customer's wishlist holds the product.
 */
function wishlistHolds(int $customerId, int $productId): bool
{
    return Wishlist::query()
        ->where('customer_id', $customerId)
        ->where('product_id', $productId)
        ->exists();
}

// ============================================================================
// Adding To The Wishlist
// ============================================================================

it('should add a product to the signed in customer wishlist from the agent form', function (): void {
    $customer = $this->loginAsCustomer();

    $product = $this->createSimpleProduct();

    post(route('shop.webmcp.wishlist.add'), ['query' => $product->url_key])
        ->assertRedirect(route('shop.customers.account.wishlist.index'));

    expect(wishlistHolds($customer->id, $product->id))->toBeTrue();
});

it('should not add a product to the wishlist from a link', function (): void {
    $customer = $this->loginAsCustomer();

    $product = $this->createSimpleProduct();

    get('/webmcp/wishlist/add?query='.$product->url_key)->assertNotFound();

    expect(wishlistHolds($customer->id, $product->id))->toBeFalse();
});

it('should declare the agent wishlist form as a post carrying the form token', function (): void {
    preg_match(
        '/(<form[^>]*toolname="add_to_wishlist"[^>]*>)(.*?)<\/form>/s',
        get(route('shop.home.index'))->assertOk()->getContent(),
        $form
    );

    expect($form[1] ?? '')->toContain('method="POST"')
        ->and($form[2] ?? '')->toContain('name="_token"');
});
