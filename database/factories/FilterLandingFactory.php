<?php

namespace Database\Factories;

use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\FilterLanding;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FilterLanding>
 */
class FilterLandingFactory extends Factory
{
    /**
     * An active landing with a Ukrainian version only.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $heading = rtrim(fake()->unique()->sentence(3), '.');

        return [
            'category_id' => Category::factory(),
            'attribute_value_id' => AttributeValue::factory(),
            'h1' => ['uk' => $heading],
            'slug' => ['uk' => Str::slug($heading)],
            'is_active' => true,
        ];
    }
}
