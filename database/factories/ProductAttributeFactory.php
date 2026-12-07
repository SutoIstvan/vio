<?php

namespace Database\Factories;

use App\Models\ProductAttribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductAttribute>
 */
class ProductAttributeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'code' => Str::snake($name),
            'name' => ['uk' => Str::ucfirst($name), 'ru' => Str::ucfirst($name)],
            'is_filterable' => true,
        ];
    }

    public function country(): static
    {
        return $this->state([
            'code' => ProductAttribute::COUNTRY,
            'name' => ['uk' => 'Країна', 'ru' => 'Страна'],
            'is_landing_allowed' => true,
        ]);
    }

    public function brand(): static
    {
        return $this->state([
            'code' => ProductAttribute::BRAND,
            'name' => ['uk' => 'Бренд', 'ru' => 'Бренд'],
            'is_landing_allowed' => true,
        ]);
    }
}
