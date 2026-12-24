<?php

namespace Database\Factories;

use App\Models\ChatVisitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChatVisitor>
 */
class ChatVisitorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'token' => fake()->unique()->uuid(),
            'locale' => 'uk',
        ];
    }
}
