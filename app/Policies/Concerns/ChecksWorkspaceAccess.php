<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Models\User;

trait ChecksWorkspaceAccess
{
    protected function isAdmin(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin']);
    }

    protected function isMemberOfTeam(User $user, int $teamId): bool
    {
        return $user->teams()->whereKey($teamId)->exists();
    }

    protected function isMemberOfAnyTeam(User $user): bool
    {
        return $user->teams()->exists();
    }
}
