<?php

namespace Database\Factories;

use App\Models\NotFoundLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotFoundLog>
 */
class NotFoundLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'path' => '/'.fake()->unique()->slug(3),
            'referer' => fake()->optional()->url(),
            'hits' => fake()->numberBetween(1, 50),
            'last_seen_at' => now()->subDays(fake()->numberBetween(0, 30)),
        ];
    }
}
