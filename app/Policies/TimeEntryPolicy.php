<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use App\Policies\Concerns\ChecksWorkspaceAccess;

class TimeEntryPolicy
{
    use ChecksWorkspaceAccess;

    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user) || $user->can('time-entries.view');
    }

    public function view(User $user, TimeEntry $entry): bool
    {
        return $this->isAdmin($user)
            || ($user->can('time-entries.view') && (int) $entry->user_id === (int) $user->getKey());
    }

    public function create(User $user, Project $project): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $user->can('time-entries.create')
            && Project::query()
                ->visibleTo($user)
                ->whereKey($project)
                ->exists();
    }

    public function update(User $user, TimeEntry $entry): bool
    {
        return $this->isAdmin($user)
            || ($user->can('time-entries.update') && (int) $entry->user_id === (int) $user->getKey());
    }

    public function delete(User $user, TimeEntry $entry): bool
    {
        return $this->isAdmin($user)
            || ($user->can('time-entries.delete') && (int) $entry->user_id === (int) $user->getKey());
    }
}
