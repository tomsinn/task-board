<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user) || $user->can('projects.view');
    }

    public function view(User $user, Project $project): bool
    {
        return $this->isAdmin($user) || ($user->can('tasks.view') && $project->hasMember($user));
    }

    /**
     * Determine whether the user can reorder board tasks and columns.
     */
    public function updateBoard(User $user, Project $project): bool
    {
        return $this->isAdmin($user) || ($user->can('board.manage') && $project->hasMember($user));
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user) || $user->can('projects.create');
    }

    public function update(User $user, Project $project): bool
    {
        return $this->isAdmin($user) || ($user->can('projects.update') && $project->hasMember($user));
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->isAdmin($user) || ($user->can('projects.delete') && $project->hasMember($user));
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin']);
    }

    public function createSprint(User $user, Project $project): bool
    {
        return $this->isAdmin($user) || ($user->can('sprints.create') && $project->hasMember($user));
    }

    public function manageSprints(User $user, Project $project): bool
    {
        return $this->isAdmin($user) || ($user->can('sprints.manage') && $project->hasMember($user));
    }
}
