<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskSubtaskRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskSubtask;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;

class TaskSubtaskController extends Controller
{
    use AuthorizesRequests;

    /**
     * Store a subtask on a task displayed on the board.
     */
    public function store(StoreTaskSubtaskRequest $request, Project $project, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $task->subtasks()->create([
            'title' => $request->validated()['title'],
        ]);

        return back();
    }

    /**
     * Toggle the completion status of a subtask on the board.
     */
    public function toggle(Project $project, Task $task, TaskSubtask $subtask): RedirectResponse
    {
        $this->authorize('update', $task);

        $subtask->update(['is_completed' => ! $subtask->is_completed]);

        return back();
    }

    /**
     * Delete a subtask on a task displayed on the board.
     */
    public function destroy(Project $project, Task $task, TaskSubtask $subtask): RedirectResponse
    {
        $this->authorize('update', $task);

        $subtask->delete();

        return back();
    }
}
