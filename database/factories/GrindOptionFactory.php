<?php

namespace Database\Factories;

use App\Models\GrindOption;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GrindOption>
 */
class GrindOptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ['uk' => 'Під '.fake()->unique()->word(), 'ru' => 'Под '.fake()->word()],
        ];
    }
}
