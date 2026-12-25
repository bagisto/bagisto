<?php

namespace Webkul\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Core\Models\Locale;

class LocaleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Locale>
     */
    protected $model = Locale::class;

    /**
     * The states the factory defines.
     *
     * @var array
     */
    protected $states = [
        'rtl',
    ];

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        do {
            $languageCode = $this->faker->languageCode;
        } while (Locale::query()
            ->where('code', $languageCode)
            ->exists());

        return [
            'code' => $languageCode,
            'name' => $this->faker->country,
            'direction' => 'ltr',
        ];
    }

    /**
     * Indicate that the locale is written right to left.
     */
    public function rtl(): LocaleFactory
    {
        return $this->state(function (array $attributes): array {
            return [
                'direction' => 'rtl',
            ];
        });
    }
}
