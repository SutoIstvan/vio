<?php

namespace Database\Factories;

use App\Enums\RedirectStatus;
use App\Models\Redirect;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Redirect>
 */
class RedirectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'from_path' => '/'.fake()->unique()->slug(3),
            'to_path' => '/'.fake()->slug(2),
            'status_code' => RedirectStatus::Permanent,
        ];
    }

    public function temporary(): static
    {
        return $this->state(['status_code' => RedirectStatus::Temporary]);
    }
}
