<?php

declare(strict_types=1);

namespace App\Actions\Teams;

use App\Models\Team;
use App\Models\User;

final class CreateTeamAction
{
    /**
     * Create a team and sync its members, ensuring the creator remains a
     * member unless they are an admin.
     *
     * @param  array<int, int>|null  $memberIds
     */
    public function execute(User $user, string $name, ?array $memberIds = null): Team
    {
        $team = Team::query()->create(['name' => $name]);

        $team->users()->sync($this->memberIdsWithCreator($user, $memberIds));

        return $team;
    }

    /**
     * Normalize the given member ids, ensuring non-admin creators remain members.
     *
     * @param  array<int, int>|null  $memberIds
     * @return array<int, int>
     */
    private function memberIdsWithCreator(User $user, ?array $memberIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $memberIds ?? [])));
        $creatorId = (int) $user->getKey();

        if (! $user->hasAnyRole(['super-admin', 'admin']) && ! in_array($creatorId, $ids, true)) {
            $ids[] = $creatorId;
        }

        return $ids;
    }
}
