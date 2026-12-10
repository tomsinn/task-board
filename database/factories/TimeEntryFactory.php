<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimeEntry>
 */
class TimeEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startedAt = fake()->dateTimeBetween('-1 week', 'now');
        $durationSeconds = fake()->numberBetween(60, 4 * 3600);

        return [
            'user_id' => User::factory(),
            'project_id' => Project::factory(),
            'task_id' => null,
            'description' => fake()->optional()->sentence(),
            'started_at' => $startedAt,
            'ended_at' => (clone $startedAt)->modify("+{$durationSeconds} seconds"),
            'duration_seconds' => $durationSeconds,
            'is_billable' => true,
        ];
    }

    /**
     * Indicate that the timer for the entry is still running.
     */
    public function running(): static
    {
        return $this->state(fn (array $attributes): array => [
            'started_at' => now(),
            'ended_at' => null,
            'duration_seconds' => 0,
        ]);
    }

    /**
     * Indicate that the entry is billable.
     */
    public function billable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_billable' => true,
        ]);
    }

    /**
     * Indicate that the entry is not billable.
     */
    public function nonBillable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_billable' => false,
        ]);
    }
}
