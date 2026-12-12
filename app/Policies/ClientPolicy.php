<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Client;
use App\Models\Team;
use App\Models\User;

class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user)
            || ($user->can('clients.view') && $user->teams()->exists());
    }

    public function view(User $user, Client $client): bool
    {
        return $this->isAdmin($user)
            || ($user->can('clients.view') && $this->isMemberOfTeam($user, (int) $client->team_id));
    }

    public function create(User $user, ?Team $team = null): bool
    {
        return $this->isAdmin($user)
            || ($user->can('clients.create') && $team !== null && $this->isMemberOfTeam($user, (int) $team->getKey()));
    }

    public function update(User $user, Client $client): bool
    {
        return $this->isAdmin($user)
            || ($user->can('clients.update') && $this->isMemberOfTeam($user, (int) $client->team_id));
    }

    public function delete(User $user, Client $client): bool
    {
        return $this->isAdmin($user)
            || ($user->can('clients.delete') && $this->isMemberOfTeam($user, (int) $client->team_id));
    }

    private function isMemberOfTeam(User $user, int $teamId): bool
    {
        return $this->isAdmin($user) || $user->teams()->whereKey($teamId)->exists();
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin']);
    }
}
