<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Team;
use App\Models\User;
use App\Models\WikiPage;
use App\Policies\Concerns\ChecksWorkspaceAccess;

class WikiPagePolicy
{
    use ChecksWorkspaceAccess;

    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user) || $user->can('wiki.view');
    }

    public function view(User $user, WikiPage $page): bool
    {
        return $this->isAdmin($user)
            || ($user->can('wiki.view') && $this->isMemberOfTeam($user, (int) $page->team_id));
    }

    public function create(User $user, ?Team $team = null): bool
    {
        return $this->isAdmin($user)
            || ($user->can('wiki.create') && $team !== null && $this->isMemberOfTeam($user, (int) $team->getKey()));
    }

    public function update(User $user, WikiPage $page): bool
    {
        return $this->isAdmin($user)
            || ($user->can('wiki.update') && $this->isMemberOfTeam($user, (int) $page->team_id));
    }

    public function delete(User $user, WikiPage $page): bool
    {
        return $this->isAdmin($user)
            || ($user->can('wiki.delete') && $this->isMemberOfTeam($user, (int) $page->team_id));
    }
}
