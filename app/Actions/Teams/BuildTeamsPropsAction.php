<?php

declare(strict_types=1);

namespace App\Actions\Teams;

use App\Http\Resources\TeamResource;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final class BuildTeamsPropsAction
{
    /**
     * Build the Inertia page props for the teams management page.
     *
     * @return array{
     *     teams: array<int, array<string, mixed>>,
     *     availableUsers: array<int, array{id: int, name: string, email: string}>,
     *     can: array{create: bool},
     * }
     */
    public function execute(User $user): array
    {
        $teams = $this->visibleTeams($user);

        return [
            'teams' => TeamResource::collection($teams)->resolve(),
            'availableUsers' => $this->availableUsers($user),
            'can' => ['create' => $user->can('create', Team::class)],
        ];
    }

    /**
     * Fetch the teams visible to the user with their counts and relations.
     *
     * @return Collection<int, Team>
     */
    private function visibleTeams(User $user): Collection
    {
        return Team::query()
            ->visibleTo($user)
            ->withCount(['users', 'projects'])
            ->with(['users:id,name,email', 'projects:id,name'])
            ->orderBy('name')
            ->get();
    }

    /**
     * Fetch the workspace users selectable as team members, when the user
     * may create or manage teams.
     *
     * @return array<int, array{id: int, name: string, email: string}>
     */
    private function availableUsers(User $user): array
    {
        if (! $this->canManageTeams($user)) {
            return [];
        }

        return User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $member): array => [
                'id' => (int) $member->getKey(),
                'name' => $member->name,
                'email' => $member->email,
            ])
            ->all();
    }

    /**
     * Determine whether the user may create teams or update any visible team.
     */
    private function canManageTeams(User $user): bool
    {
        return $user->can('create', Team::class)
            || Team::query()->visibleTo($user)->exists();
    }
}
