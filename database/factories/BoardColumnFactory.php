<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BoardColumn;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BoardColumn>
 */
class BoardColumnFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'name' => fake()->words(2, true),
            'color' => fake()->randomElement(['gray', 'info', 'warning', 'success', 'danger']),
            'position' => null,
            'wip_limit' => null,
            'is_completed' => false,
        ];
    }
}
