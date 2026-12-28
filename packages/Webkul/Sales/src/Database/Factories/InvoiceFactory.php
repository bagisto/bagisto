<?php

namespace Webkul\Sales\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Sales\Models\Invoice;

class InvoiceFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Invoice>
     */
    protected $model = Invoice::class;

    /**
     * The states the factory defines.
     *
     * @var array
     */
    protected $states = [
        'pending',
        'paid',
        'refunded',
    ];

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [];
    }

    /**
     * Indicate that the invoice is pending.
     */
    public function pending(): InvoiceFactory
    {
        return $this->state(function (array $attributes): array {
            return [
                'status' => 'pending',
            ];
        });
    }

    /**
     * Indicate that the invoice is paid.
     */
    public function paid(): InvoiceFactory
    {
        return $this->state(function (array $attributes): array {
            return [
                'status' => 'paid',
            ];
        });
    }

    /**
     * Indicate that the invoice is refunded.
     */
    public function refunded(): InvoiceFactory
    {
        return $this->state(function (array $attributes): array {
            return [
                'status' => 'refunded',
            ];
        });
    }
}
