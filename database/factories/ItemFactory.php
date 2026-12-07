<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Roadmap;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'roadmap_id' => Roadmap::factory(),
            'parent_id' => null,
            'title' => fake()->sentence(3),
            'notes' => null,
            'sort' => 0,
            'due_date' => null,
            'color' => null,
            'estimate_minutes' => null,
            'done_at' => null,
        ];
    }

    public function done(): static
    {
        return $this->state(fn (): array => ['done_at' => now()]);
    }

    public function forParent(Item $parent): static
    {
        return $this->state(fn (): array => [
            'roadmap_id' => $parent->roadmap_id,
            'parent_id' => $parent->id,
        ]);
    }
}
