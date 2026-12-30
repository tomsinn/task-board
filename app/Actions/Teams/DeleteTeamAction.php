<?php

declare(strict_types=1);

namespace App\Actions\Teams;

use App\Models\Team;

final class DeleteTeamAction
{
    /**
     * Delete the team, detaching its pivot rows before deletion.
     */
    public function execute(Team $team): void
    {
        $team->users()->detach();
        $team->projects()->detach();

        $team->delete();
    }
}
