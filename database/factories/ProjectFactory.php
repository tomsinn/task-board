<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'key' => null,
        ];
    }

    /**
     * Indicate that the project has the given key.
     */
    public function withKey(string $key): static
    {
        return $this->state(fn (array $attributes): array => [
            'key' => $key,
        ]);
    }
}
