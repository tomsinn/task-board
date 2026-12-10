<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;

class TimeEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, TimeEntry $entry): bool
    {
        return $this->isAdmin($user) || (int) $entry->user_id === (int) $user->getKey();
    }

    public function create(User $user, Project $project): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return Project::query()
            ->visibleTo($user)
            ->whereKey($project)
            ->exists();
    }

    public function update(User $user, TimeEntry $entry): bool
    {
        return $this->isAdmin($user) || (int) $entry->user_id === (int) $user->getKey();
    }

    public function delete(User $user, TimeEntry $entry): bool
    {
        return $this->isAdmin($user) || (int) $entry->user_id === (int) $user->getKey();
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin']);
    }
}
