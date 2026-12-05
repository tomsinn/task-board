<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user) || $user->can('teams.view');
    }

    public function view(User $user, Team $team): bool
    {
        return $this->isAdmin($user) || ($user->can('teams.view') && $this->isMember($user, $team));
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user) || $user->can('teams.create');
    }

    public function update(User $user, Team $team): bool
    {
        return $this->isAdmin($user) || ($user->can('teams.update') && $this->isMember($user, $team));
    }

    public function delete(User $user, Team $team): bool
    {
        return $this->isAdmin($user) || ($user->can('teams.delete') && $this->isMember($user, $team));
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole(['super-admin', 'admin']);
    }

    private function isMember(User $user, Team $team): bool
    {
        return $team->users()->whereKey($user->getKey())->exists();
    }
}
