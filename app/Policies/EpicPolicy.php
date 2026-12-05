<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Epic;
use App\Models\Project;
use App\Models\User;

class EpicPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user) || $user->can('epics.view');
    }

    public function view(User $user, Epic $epic): bool
    {
        return $this->isAdmin($user) || ($user->can('epics.view') && $epic->project->hasMember($user));
    }

    public function create(User $user, ?Project $project = null): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        if (! $user->can('epics.create')) {
            return false;
        }

        return $project === null || $project->hasMember($user);
    }

    public function update(User $user, Epic $epic): bool
    {
        return $this->isAdmin($user) || ($user->can('epics.update') && $epic->project->hasMember($user));
    }

    public function delete(User $user, Epic $epic): bool
    {
        return $this->isAdmin($user) || ($user->can('epics.delete') && $epic->project->hasMember($user));
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole(['super-admin', 'admin']);
    }
}
