<?php

namespace Database\Factories;

use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /**
     * A published page with a Ukrainian version only.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = rtrim(fake()->unique()->sentence(3), '.');

        return [
            'title' => ['uk' => $title],
            'slug' => ['uk' => Str::slug($title)],
            'body' => ['uk' => '<p>'.fake()->paragraph().'</p>'],
            'is_published' => true,
        ];
    }

    public function withRussian(): static
    {
        return $this->state(function (array $attributes): array {
            $title = rtrim(fake()->unique()->sentence(3), '.');

            return [
                'title' => [...$attributes['title'], 'ru' => $title],
                'slug' => [...$attributes['slug'], 'ru' => Str::slug($title)],
                'body' => [...$attributes['body'], 'ru' => '<p>'.fake()->paragraph().'</p>'],
            ];
        });
    }

    public function draft(): static
    {
        return $this->state(['is_published' => false]);
    }
}
