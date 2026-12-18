<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Webkul\Customer\Models\Customer;
use Webkul\Product\Models\ProductReview;
use Webkul\Product\Models\ProductReviewAttachment;
use Webkul\Product\Repositories\ProductReviewAttachmentRepository;
use Webkul\Product\Repositories\ProductReviewRepository;

use function Pest\Laravel\postJson;

/**
 * A review for attachments to belong to.
 */
function reviewForAttachments(): ProductReview
{
    $customer = Customer::factory()->create();

    return ProductReview::factory()->create([
        'product_id' => test()->createSimpleProduct()->id,
        'customer_id' => $customer->id,
        'name' => $customer->first_name,
    ]);
}

/**
 * An uploaded SVG attachment carrying the given markup.
 */
function svgAttachment(string $name, string $markup): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'svg');

    file_put_contents($path, $markup);

    return new UploadedFile($path, $name, 'image/svg+xml', null, true);
}

/**
 * Post a guest review of the product carrying the given attachments.
 */
function postReviewWithAttachments(int $productId, array $attachments): TestResponse
{
    test()->setConfig(['catalog.products.review.guest_review' => 1]);

    return postJson(route('shop.api.products.reviews.store', $productId), [
        'title' => 'Looks good',
        'name' => 'Guest',
        'comment' => 'Arrived quickly.',
        'rating' => 5,
        'attachments' => $attachments,
    ]);
}

/**
 * The single attachment recorded against a review of the product.
 */
function soleAttachmentOf(int $productId): ProductReviewAttachment
{
    return ProductReviewAttachment::query()
        ->whereIn('review_id', ProductReview::where('product_id', $productId)->pluck('id'))
        ->sole();
}

beforeEach(fn () => Storage::fake());

// ============================================================================
// Recording A Readable Batch
// ============================================================================

it('should record every attachment when all of them can be sanitized', function (): void {
    $review = reviewForAttachments();

    app(ProductReviewAttachmentRepository::class)->upload([
        svgAttachment('one.svg', '<svg><rect/></svg>'),
        svgAttachment('two.svg', '<svg><circle/></svg>'),
    ], $review);

    expect(ProductReviewAttachment::where('review_id', $review->id)->count())->toBe(2)
        ->and(Storage::files('reviews/'.$review->id))->toHaveCount(2);
});

// ============================================================================
// Refusing A Batch Holding An Unreadable File
// ============================================================================

it('should record nothing and leave no file when one attachment cannot be sanitized', function (): void {
    $review = reviewForAttachments();

    $upload = fn () => app(ProductReviewAttachmentRepository::class)->upload([
        svgAttachment('readable.svg', '<svg><rect/></svg>'),
        svgAttachment('broken.svg', '<svg><rect></svg>'),
    ], $review);

    expect($upload)->toThrow(ValidationException::class)
        ->and(ProductReviewAttachment::where('review_id', $review->id)->count())->toBe(0)
        ->and(Storage::files('reviews/'.$review->id))->toBeEmpty();
});

it('should leave no review behind when an attachment cannot be sanitized', function (): void {
    $product = $this->createSimpleProduct();

    $customer = Customer::factory()->create();

    $create = fn () => app(ProductReviewRepository::class)->createWithAttachments([
        'product_id' => $product->id,
        'customer_id' => $customer->id,
        'name' => $customer->first_name,
        'title' => 'Looks good',
        'comment' => 'Arrived quickly.',
        'rating' => 5,
        'status' => 'pending',
        'attachments' => [svgAttachment('broken.svg', '<svg><rect></svg>')],
    ]);

    expect($create)->toThrow(ValidationException::class)
        ->and(ProductReview::where('product_id', $product->id)->count())->toBe(0);
});

// ============================================================================
// Taking Attachments With A Review
// ============================================================================

it('should take an SVG attachment with a review and store it without its script', function (): void {
    $product = $this->createSimpleProduct();

    postReviewWithAttachments($product->id, [
        svgAttachment('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><rect/></svg>'),
    ])->assertOk();

    $attachment = soleAttachmentOf($product->id);

    expect($attachment->mime_type)->toBe('svg+xml')
        ->and(Storage::get($attachment->path))->not->toContain('<script');
});

it('should take a video attachment with a review', function (): void {
    $product = $this->createSimpleProduct();

    postReviewWithAttachments($product->id, [
        UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4'),
    ])->assertOk();

    expect(soleAttachmentOf($product->id)->type)->toBe('video');
});

it('should refuse an image type a review does not take and name the field attachments', function (): void {
    $product = $this->createSimpleProduct();

    postReviewWithAttachments($product->id, [
        UploadedFile::fake()->create('scan.tiff', 10, 'image/tiff'),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['attachments.0' => 'The Attachments field must be a file of type']);

    expect(ProductReview::where('product_id', $product->id)->exists())->toBeFalse();
});

it('should refuse an HTML page named as an SVG attachment', function (): void {
    $product = $this->createSimpleProduct();

    postReviewWithAttachments($product->id, [
        svgAttachment('logo.svg', '<!doctype html><html><body><script>alert(1)</script></body></html>'),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('attachments.0');

    expect(ProductReview::where('product_id', $product->id)->exists())->toBeFalse();
});
