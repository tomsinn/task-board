<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Team;
use App\Models\User;
use App\Policies\Concerns\ChecksWorkspaceAccess;

class TeamPolicy
{
    use ChecksWorkspaceAccess;

    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user)
            || ($user->can('teams.view') && $this->isMemberOfAnyTeam($user));
    }

    public function view(User $user, Team $team): bool
    {
        return $this->isAdmin($user)
            || ($user->can('teams.view') && $this->isMemberOfTeam($user, (int) $team->getKey()));
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user) || $user->can('teams.create');
    }

    public function update(User $user, Team $team): bool
    {
        return $this->isAdmin($user)
            || ($user->can('teams.update') && $this->isMemberOfTeam($user, (int) $team->getKey()));
    }

    public function delete(User $user, Team $team): bool
    {
        return $this->isAdmin($user)
            || ($user->can('teams.delete') && $this->isMemberOfTeam($user, (int) $team->getKey()));
    }
}
