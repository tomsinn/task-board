<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Team;
use App\Models\User;
use App\Models\WikiPage;
use Illuminate\Database\Eloquent\Builder;

class WikiPagePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, WikiPage $page): bool
    {
        return $this->isAdmin($user) || $this->isMember($user, (int) $page->team_id);
    }

    public function create(User $user, ?Team $team = null): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $team !== null && $this->isMember($user, (int) $team->getKey());
    }

    public function update(User $user, WikiPage $page): bool
    {
        return $this->isAdmin($user) || $this->isMember($user, (int) $page->team_id);
    }

    public function delete(User $user, WikiPage $page): bool
    {
        return $this->isAdmin($user) || $this->isMember($user, (int) $page->team_id);
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin']);
    }

    private function isMember(User $user, int $teamId): bool
    {
        return Team::query()
            ->whereKey($teamId)
            ->whereHas('users', fn (Builder $query): Builder => $query->whereKey($user->getKey()))
            ->exists();
    }
}
