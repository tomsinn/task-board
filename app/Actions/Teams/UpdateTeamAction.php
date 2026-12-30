<?php

declare(strict_types=1);

namespace App\Actions\Teams;

use App\Models\Team;

final class UpdateTeamAction
{
    /**
     * Update the team name and, when member ids are provided, sync its members.
     *
     * @param  array<int, int>|null  $memberIds
     */
    public function execute(Team $team, string $name, ?array $memberIds = null): Team
    {
        $team->update(['name' => $name]);

        if ($memberIds !== null) {
            $team->users()->sync(array_values(array_unique(array_map('intval', $memberIds))));
        }

        return $team;
    }
}
