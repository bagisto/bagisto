<?php

use Illuminate\Support\Facades\Storage;
use Webkul\Core\Helpers\Locales;
use Webkul\Core\Models\Locale;
use Webkul\Core\Repositories\LocaleRepository;
use Webkul\Installer\Database\Seeders\Core\LocalesTableSeeder;

// ============================================================================
// Locale Readers
// ============================================================================

it('should hand the locales it seeds to the readers the same process already used', function (): void {
    Storage::fake();

    $probe = app(LocaleRepository::class)->create(Locale::factory()->make(['code' => 'xx'])->only(['code', 'name', 'direction']));

    expect(app(Locales::class)->has($probe->code))->toBeTrue()
        ->and(app(LocaleRepository::class)->all()->pluck('code'))->toContain($probe->code);

    (new LocalesTableSeeder)->run(['default_locale' => 'en', 'allowed_locales' => ['en', 'fr']]);

    expect(app(Locales::class)->has($probe->code))->toBeFalse()
        ->and(app(Locales::class)->has('fr'))->toBeTrue()
        ->and(app(LocaleRepository::class)->all()->pluck('code')->sort()->values()->all())->toBe(['en', 'fr']);
});
