<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use App\Models\WikiPage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WikiPage>
 */
class WikiPageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(3);

        return [
            'team_id' => Team::factory(),
            'project_id' => null,
            'parent_id' => null,
            'author_id' => User::factory(),
            'updated_by_id' => null,
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 999999),
            'content' => fake()->optional()->paragraph(),
            'icon' => null,
            'position' => 0,
            'is_pinned' => false,
        ];
    }

    /**
     * Indicate that the page is pinned.
     */
    public function pinned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_pinned' => true,
        ]);
    }

    /**
     * Indicate that the page belongs to the given project, inheriting its first team.
     */
    public function forProject(Project $project): static
    {
        return $this->state(fn (array $attributes): array => [
            'team_id' => $project->teams()->first()?->getKey() ?? Team::factory(),
            'project_id' => $project->getKey(),
        ]);
    }

    /**
     * Indicate that the page is a child of the given page, inheriting its team.
     */
    public function childOf(WikiPage $parent): static
    {
        return $this->state(fn (array $attributes): array => [
            'team_id' => $parent->team_id,
            'parent_id' => $parent->getKey(),
        ]);
    }
}
