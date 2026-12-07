<?php

namespace Database\Factories;

use App\Enums\Availability;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => 'VIO-'.fake()->unique()->numerify('#####'),
            'net_quantity' => 250,
            'price' => fake()->numberBetween(30, 90) * 1000,
            'availability' => Availability::InStock,
        ];
    }

    public function outOfStock(): static
    {
        return $this->state(['availability' => Availability::OutOfStock]);
    }
}
