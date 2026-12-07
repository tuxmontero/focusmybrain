<?php

namespace Database\Factories;

use App\Models\ParkedIdea;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ParkedIdea>
 */
class ParkedIdeaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'text' => fake()->sentence(),
            'resolved_at' => null,
        ];
    }
}
