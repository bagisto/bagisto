<?php

namespace Webkul\Attribute\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Attribute\Models\AttributeFamily;

class AttributeFamilyFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<AttributeFamily>
     */
    protected $model = AttributeFamily::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->word(),
            'code' => $this->faker->unique()->lexify('family_??????????'),
            'is_user_defined' => random_int(0, 1),
            'status' => 0,
        ];
    }
}
