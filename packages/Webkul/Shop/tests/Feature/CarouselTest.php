<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FilesystemAdapter;

// ============================================================================
// Slides
// ============================================================================

it('should server-render the first carousel image so the LCP image is discoverable', function (): void {
    $html = Blade::render('<x-shop::carousel :options="$options" />', [
        'options' => [
            'images' => [
                ['image' => 'themes/default/sections/1/hero.webp', 'title' => 'Hero banner', 'link' => ''],
            ],
        ],
    ]);

    expect($html)
        ->toContain('fetchpriority="high"')
        ->toContain('src="'.Storage::url('themes/default/sections/1/hero.webp').'"')
        ->toContain('cache/medium/themes/default/sections/1/hero.webp')
        ->toContain('alt="Hero banner"')
        ->not->toContain('loading="lazy"');
});

it('should resolve a stored carousel path against the disk rather than assuming a storage url', function (): void {
    $html = Blade::render('<x-shop::carousel :options="$options" />', [
        'options' => [
            'images' => [
                ['image' => 'themes/default/sections/1/hero.webp', 'title' => 'Hero', 'link' => ''],
            ],
        ],
    ]);

    expect($html)
        ->toContain(Storage::url('themes/default/sections/1/hero.webp'))
        ->not->toContain('src="themes/default/sections/1/hero.webp"');
});

it('should still render a path recorded with the old storage prefix', function (): void {
    $html = Blade::render('<x-shop::carousel :options="$options" />', [
        'options' => [
            'images' => [
                ['image' => 'storage/themes/default/sections/1/hero.webp', 'title' => 'Hero', 'link' => ''],
            ],
        ],
    ]);

    expect($html)
        ->toContain(Storage::url('themes/default/sections/1/hero.webp'))
        ->toContain('cache/medium/themes/default/sections/1/hero.webp')
        ->not->toContain('cache/medium/storage/');
});

it('should skip a carousel entry that records no image', function (): void {
    $html = Blade::render('<x-shop::carousel :options="$options" />', [
        'options' => [
            'images' => [
                ['image' => '', 'title' => 'Empty', 'link' => ''],
                ['image' => 'themes/default/sections/1/hero.webp', 'title' => 'Hero', 'link' => ''],
            ],
        ],
    ]);

    expect($html)
        ->toContain('alt="Hero"')
        ->not->toContain('alt="Empty"');
});

it('should fall back to a shimmer placeholder when the carousel has no images', function (): void {
    $html = Blade::render('<x-shop::carousel :options="$options" />', [
        'options' => ['images' => []],
    ]);

    expect($html)
        ->toContain('shimmer')
        ->not->toContain('fetchpriority="high"');
});

// ============================================================================
// Slide Links
// ============================================================================

it('should resolve a slide link recorded as a path against the site serving the request', function (): void {
    $html = Blade::render('<x-shop::carousel :options="$options" />', [
        'options' => [
            'images' => [
                ['image' => 'themes/default/sections/1/hero.webp', 'title' => 'Hero', 'link' => 'formal-wear-female'],
            ],
        ],
    ]);

    expect($html)
        ->toContain(e(json_encode(url('formal-wear-female')), false))
        ->not->toContain('&quot;link&quot;:&quot;formal-wear-female&quot;');
});

it('should leave a slide link to somewhere else exactly as it was entered', function (): void {
    $html = Blade::render('<x-shop::carousel :options="$options" />', [
        'options' => [
            'images' => [
                ['image' => 'themes/default/sections/1/hero.webp', 'title' => 'Hero', 'link' => 'https://facebook.com/bagisto'],
            ],
        ],
    ]);

    expect($html)->toContain(e(json_encode('https://facebook.com/bagisto'), false));
});

it('should leave a slide with no link unclickable', function (string $link): void {
    $html = Blade::render('<x-shop::carousel :options="$options" />', [
        'options' => [
            'images' => [
                ['image' => 'themes/default/sections/1/hero.webp', 'title' => 'Hero', 'link' => $link],
            ],
        ],
    ]);

    expect($html)
        ->toContain('&quot;link&quot;:null')
        ->not->toContain(e(json_encode(url('/')), false).',');
})->with([
    'empty' => '',
    'whitespace' => '   ',
]);

// ============================================================================
// Image Sizes
// ============================================================================

it('should size every slide through the image cache templates rather than rewriting its path', function (): void {
    $html = Blade::render('<x-shop::carousel :options="$options" />', [
        'options' => [
            'images' => [
                ['image' => 'storage/themes/default/sections/1/storage-hero.webp', 'title' => 'Hero', 'link' => ''],
            ],
        ],
    ]);

    $original = Storage::url('themes/default/sections/1/storage-hero.webp');

    expect($html)->toContain('srcset="'.$original.' 1920w, '
        .url('cache/large/themes/default/sections/1/storage-hero.webp').' 1280w, '
        .url('cache/medium/themes/default/sections/1/storage-hero.webp').' 1024w, '
        .url('cache/small/themes/default/sections/1/storage-hero.webp').' 768w"');
});

it('should serve the original slide from a disk that is not local and its sizes through the image cache', function (): void {
    Storage::shouldReceive('getAdapter')->andReturn(Mockery::mock(FilesystemAdapter::class));

    Storage::shouldReceive('url')->andReturnUsing(fn ($path): string => 'https://cdn.example.com/'.$path);

    $html = Blade::render('<x-shop::carousel :options="$options" />', [
        'options' => [
            'images' => [
                ['image' => 'themes/default/sections/1/hero.webp', 'title' => 'Hero', 'link' => ''],
            ],
        ],
    ]);

    expect($html)
        ->toContain('src="https://cdn.example.com/themes/default/sections/1/hero.webp"')
        ->toContain(url('cache/large/themes/default/sections/1/hero.webp'))
        ->not->toContain('https://cdn.example.com/cache/');
});
