<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// ============================================================================
// Media Cleanup
// ============================================================================

it('should keep a deleted product media when the deletion is rolled back', function (): void {
    $product = $this->createSimpleProduct();

    Storage::put("products/{$product->id}/front.webp", 'front');

    try {
        DB::transaction(function () use ($product): never {
            $product->delete();

            throw new RuntimeException('The save failed after the product was deleted.');
        });
    } catch (RuntimeException) {
    }

    Storage::assertExists("products/{$product->id}/front.webp");

    $this->assertDatabaseHas('products', ['id' => $product->id]);
});

it('should remove a deleted product media once the deletion is committed', function (): void {
    $product = $this->createSimpleProduct();

    Storage::put("products/{$product->id}/front.webp", 'front');

    DB::transaction(fn () => $product->delete());

    Storage::assertMissing("products/{$product->id}");
});

it('should remove a deleted product media straight away outside a transaction', function (): void {
    $product = $this->createSimpleProduct();

    Storage::put("products/{$product->id}/front.webp", 'front');

    $product->delete();

    Storage::assertMissing("products/{$product->id}");
});
