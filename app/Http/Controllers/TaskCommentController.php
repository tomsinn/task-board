<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskCommentRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;

class TaskCommentController extends Controller
{
    use AuthorizesRequests;

    /**
     * Store a comment on a task displayed on the board.
     */
    public function store(StoreTaskCommentRequest $request, Project $project, Task $task): RedirectResponse
    {
        $this->authorize('updateBoard', $project);

        $task->comments()->create([
            'user_id' => $request->user()->getKey(),
            'body' => $request->validated()['body'],
        ]);

        return back();
    }

    /**
     * Delete a comment on a task displayed on the board.
     */
    public function destroy(Project $project, Task $task, TaskComment $comment): RedirectResponse
    {
        $this->authorize('updateBoard', $project);
        $this->authorize('delete', $comment);

        $comment->delete();

        return back();
    }
}
