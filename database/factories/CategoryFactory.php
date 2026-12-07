<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * An active top-level category with a Ukrainian version only.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = rtrim(fake()->unique()->sentence(2), '.');

        return [
            'name' => ['uk' => $name],
            'slug' => ['uk' => Str::slug($name)],
            'is_active' => true,
        ];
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

    public function childOf(Category $parent): static
    {
        return $this->state(['parent_id' => $parent->id]);
    }
}
