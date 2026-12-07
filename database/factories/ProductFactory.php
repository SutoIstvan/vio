<?php

namespace Database\Factories;

use App\Enums\ProductType;
use App\Enums\RoastLevel;
use App\Enums\Unit;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * An active coffee with a Ukrainian version only and no variants yet
     * (see withVariant()).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = rtrim(fake()->unique()->sentence(2), '.');

        return [
            'type' => ProductType::Coffee,
            'name' => ['uk' => $name],
            'slug' => ['uk' => Str::slug($name)],
            'short_description' => ['uk' => fake()->sentence()],
            'roast_level' => fake()->randomElement(RoastLevel::cases()),
            'is_active' => true,
        ];
    }

    /**
     * Characteristics attached by hasAttached() are saved after the product;
     * rebuild the search text like the admin panel does.
     */
    public function configure(): static
    {
        return $this->afterCreating(fn (Product $product) => $product->refreshSearchText());
    }

    public function withRussian(): static
    {
        return $this->state(function (array $attributes): array {
            $name = rtrim(fake()->unique()->sentence(2), '.');

            return [
                'name' => [...$attributes['name'], 'ru' => $name],
                'slug' => [...$attributes['slug'], 'ru' => Str::slug($name)],
            ];
        });
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
    }

    /**
     * A grocery (no coffee profile), measured in the given unit.
     */
    public function grocery(Unit $unit = Unit::Gram): static
    {
        return $this->state(['type' => ProductType::Grocery, 'unit' => $unit, 'roast_level' => null]);
    }

    /**
     * A default 250 g pack at the given price (in kopecks).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function withVariant(int $price = 42000, array $attributes = []): static
    {
        return $this->has(
            ProductVariant::factory()->state(['price' => $price, 'net_quantity' => 250, 'is_default' => true, ...$attributes]),
            'variants',
        );
    }

    public function inCategory(Category $category): static
    {
        return $this->state(['primary_category_id' => $category->id])
            ->afterCreating(function (Product $product) use ($category): void {
                $product->categories()->attach($category);
                $product->refreshSearchText();
            });
    }
}
