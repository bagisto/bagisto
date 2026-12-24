<?php

namespace Webkul\CatalogRule\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Event;
use Webkul\CatalogRule\Models\CatalogRule;

class CatalogRuleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<CatalogRule>
     */
    protected $model = CatalogRule::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        $startsFrom = $this->faker->dateTimeBetween('now', '+30 days');
        $endsTill = $this->faker->dateTimeBetween($startsFrom, $startsFrom->format('Y-m-d').' +30 days');

        return [
            'starts_from' => $this->faker->dateTimeThisMonth,
            'ends_till' => $this->faker->dateTimeBetween($startsFrom, $endsTill),
            'status' => $this->faker->boolean(),
            'name' => $this->faker->words(3, true),
            'description' => $this->faker->sentence(),
            'action_type' => 'by_percent',
            'discount_amount' => random_int(1, 50),
        ];
    }

    /**
     * Sync channels and customer groups, then trigger the catalog rule indexer.
     * The event fires after the sync, or the indexing job finds no relationships and skips the product.
     */
    public function withIndex(array $channelIds = [1], array $customerGroupIds = [1, 2, 3]): static
    {
        return $this->afterCreating(function (CatalogRule $catalogRule) use ($channelIds, $customerGroupIds): void {
            $catalogRule->channels()->sync($channelIds);
            $catalogRule->customer_groups()->sync($customerGroupIds);

            Event::dispatch('promotions.catalog_rule.update.after', $catalogRule);
        });
    }
}
