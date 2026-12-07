<?php

namespace Database\Factories;

use App\Models\FocusSession;
use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FocusSession>
 */
class FocusSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'item_id' => Item::factory(),
            'type' => 'focus',
            'minutes_planned' => 25,
            'started_at' => now(),
            'ended_at' => null,
            'completed' => false,
        ];
    }
}
