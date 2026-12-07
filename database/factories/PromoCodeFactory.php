<?php

namespace Database\Factories;

use App\Enums\PromoCodeType;
use App\Models\PromoCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PromoCode>
 */
class PromoCodeFactory extends Factory
{
    /**
     * An active 10% code without limits.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('VIO-####'),
            'type' => PromoCodeType::Percent,
            'value' => 10,
        ];
    }

    /**
     * A fixed discount in kopecks.
     */
    public function fixed(int $kopecks): static
    {
        return $this->state(['type' => PromoCodeType::Fixed, 'value' => $kopecks]);
    }

    public function expired(): static
    {
        return $this->state(['ends_at' => now()->subDay()]);
    }
}
