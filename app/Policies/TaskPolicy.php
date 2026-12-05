<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user) || $user->can('tasks.view');
    }

    public function view(User $user, Task $task): bool
    {
        return $this->isAdmin($user) || ($user->can('tasks.view') && $task->project->hasMember($user));
    }

    public function create(User $user, ?Project $project = null): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        if (! $user->can('tasks.create')) {
            return false;
        }

        return $project === null || $project->hasMember($user);
    }

    public function update(User $user, Task $task): bool
    {
        return $this->isAdmin($user) || ($user->can('tasks.update') && $task->project->hasMember($user));
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->isAdmin($user) || ($user->can('tasks.delete') && $task->project->hasMember($user));
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole(['super-admin', 'admin']);
    }
}
