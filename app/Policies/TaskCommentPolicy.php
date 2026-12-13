<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TaskComment;
use App\Models\User;
use App\Policies\Concerns\ChecksWorkspaceAccess;

class TaskCommentPolicy
{
    use ChecksWorkspaceAccess;

    /**
     * Determine whether the user can delete the task comment.
     */
    public function delete(User $user, TaskComment $comment): bool
    {
        return $comment->user_id === $user->getKey()
            || $this->isAdmin($user);
    }
}
