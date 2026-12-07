<?php

namespace Database\Factories;

use App\Models\DashboardLayout;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DashboardLayout>
 */
class DashboardLayoutFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'orientation' => DashboardLayout::LANDSCAPE,
            'layout' => [],
        ];
    }
}
