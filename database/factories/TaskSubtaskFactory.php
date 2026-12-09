<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskSubtask;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskSubtask>
 */
class TaskSubtaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'title' => fake()->sentence(4),
            'is_completed' => false,
            'position' => null,
        ];
    }

    /**
     * Indicate that the subtask is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_completed' => true,
        ]);
    }
}
