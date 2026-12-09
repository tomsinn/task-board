<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SprintStatus;
use App\Models\Project;
use App\Models\Sprint;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sprint>
 */
class SprintFactory extends Factory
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
            'name' => fake()->words(3, true),
            'goal' => fake()->optional()->sentence(),
            'status' => SprintStatus::Planning,
            'starts_at' => null,
            'ends_at' => null,
        ];
    }

    /**
     * Indicate that the sprint is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SprintStatus::Active,
            'starts_at' => now()->toDateString(),
        ]);
    }

    /**
     * Indicate that the sprint is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SprintStatus::Completed,
        ]);
    }
}
