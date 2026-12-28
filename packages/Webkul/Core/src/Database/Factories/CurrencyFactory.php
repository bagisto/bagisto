<?php

namespace Webkul\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Core\Enums\CurrencyPositionEnum;
use Webkul\Core\Models\Currency;

class CurrencyFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Currency>
     */
    protected $model = Currency::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        do {
            $currencyCode = $this->faker->unique()->currencyCode;
        } while (Currency::query()
            ->where('code', $currencyCode)
            ->exists());

        return [
            'code' => $currencyCode,
            'name' => $this->faker->word,
            'decimal' => 2,
            'group_separator' => ',',
            'decimal_separator' => '.',
            'currency_position' => CurrencyPositionEnum::LEFT->value,
        ];
    }
}
