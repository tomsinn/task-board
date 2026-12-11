<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'name' => fake()->company(),
            'email' => fake()->unique()->safeEmail(),
            'company_name' => fake()->company(),
            'address' => fake()->optional()->address(),
            'default_hourly_rate_cents' => 10000,
            'currency' => 'USD',
            'notes' => null,
        ];
    }

    /**
     * Indicate that the client has the given default hourly rate in cents.
     */
    public function withRate(int $rateCents): static
    {
        return $this->state(fn (array $attributes): array => [
            'default_hourly_rate_cents' => $rateCents,
        ]);
    }
}
