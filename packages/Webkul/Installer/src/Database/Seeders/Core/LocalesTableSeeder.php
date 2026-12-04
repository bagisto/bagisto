<?php

namespace Webkul\Installer\Database\Seeders\Core;

use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Webkul\Core\Concerns\SyncsPostgresSequences;
use Webkul\Core\Helpers\CacheGeneration;
use Webkul\Core\Helpers\Locales;
use Webkul\Core\Helpers\SupportedLocales;
use Webkul\Core\Repositories\LocaleRepository;

class LocalesTableSeeder extends Seeder
{
    use SyncsPostgresSequences;

    /**
     * Base path for the images.
     */
    const BASE_PATH = 'packages/Webkul/Installer/src/Resources/assets/images/seeders/locales/';

    /**
     * Seed the application's database.
     *
     * @param  array  $parameters
     * @return void
     */
    public function run($parameters = [])
    {
        DB::table('channels')->delete();

        DB::table('locales')->delete();

        $defaultLocale = $parameters['default_locale'] ?? config('app.locale');

        $locales = $parameters['allowed_locales'] ?? [$defaultLocale];

        foreach ($locales as $key => $locale) {
            $logoPath = null;

            if (file_exists(base_path(self::BASE_PATH.$locale.'.png'))) {
                $logoPath = Storage::putFile('locales', new File(base_path(self::BASE_PATH.$locale.'.png')));
            }

            DB::table('locales')->insert([
                [
                    'id' => $key + 1,
                    'code' => $locale,
                    'name' => trans('installer::app.seeders.core.locales.'.$locale, [], $defaultLocale),
                    'direction' => SupportedLocales::direction($locale),
                    'logo_path' => $logoPath,
                ],
            ]);
        }

        $this->syncPostgresSequences(['locales']);

        $this->refreshLocaleReaders();
    }

    /**
     * Point the locale repository's cache and the translation locales helper at the locales written here,
     * which bypass the model events that would otherwise refresh them.
     */
    protected function refreshLocaleReaders(): void
    {
        CacheGeneration::bump(LocaleRepository::class);

        app()->forgetInstance(Locales::class);
    }
}
