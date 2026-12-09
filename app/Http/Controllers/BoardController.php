<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Board\BuildBoardPropsAction;
use App\Actions\Board\ReorderBoardColumnsAction;
use App\Actions\Board\ReorderBoardTasksAction;
use App\Http\Requests\StoreBoardTaskRequest;
use App\Http\Requests\UpdateBoardTaskRequest;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BoardController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display the Kanban board for the given or first visible project.
     */
    public function show(
        Request $request,
        BuildBoardPropsAction $buildBoardProps,
        ?Project $project = null,
    ): Response {
        $user = $request->user();
        $visibleProjects = Project::query()
            ->visibleTo($user)
            ->orderBy('name')
            ->get(['id', 'name', 'key']);

        if ($project !== null && $project->exists) {
            $this->authorize('view', $project);
        } else {
            $project = $visibleProjects->first();
        }

        return Inertia::render(
            'board/show',
            $buildBoardProps->execute($request, $user, $visibleProjects, $project),
        );
    }

    /**
     * Move a task to a board column at the given position and re-sequence positions.
     */
    public function reorderTasks(
        Request $request,
        Project $project,
        ReorderBoardTasksAction $reorderTasks,
    ): RedirectResponse {
        $this->authorize('updateBoard', $project);

        $validated = $request->validate([
            'task_id' => ['required', 'integer', Rule::exists('tasks', 'id')->where('project_id', $project->getKey())],
            'board_column_id' => ['required', 'integer', Rule::exists('board_columns', 'id')->where('project_id', $project->getKey())],
            'position' => ['required', 'integer', 'min:1'],
        ]);

        $task = $project->tasks()->whereKey($validated['task_id'])->firstOrFail();

        $reorderTasks->execute(
            project: $project,
            task: $task,
            targetColumnId: (int) $validated['board_column_id'],
            position: (int) $validated['position'],
        );

        return to_route('board.show', $project);
    }

    /**
     * Re-sequence board column positions based on the given order.
     */
    public function reorderColumns(
        Request $request,
        Project $project,
        ReorderBoardColumnsAction $reorderColumns,
    ): RedirectResponse {
        $this->authorize('updateBoard', $project);

        $validated = $request->validate([
            'column_ids' => ['required', 'array'],
            'column_ids.*' => ['integer', Rule::exists('board_columns', 'id')->where('project_id', $project->getKey())],
        ]);

        $reorderColumns->execute($project, $validated['column_ids']);

        return to_route('board.show', $project);
    }

    /**
     * Create a task directly from the board.
     */
    public function store(StoreBoardTaskRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('updateBoard', $project);

        $project->tasks()->create($request->validated());

        return back();
    }

    /**
     * Update a task displayed on the board.
     */
    public function update(
        UpdateBoardTaskRequest $request,
        Project $project,
        Task $task,
        ReorderBoardTasksAction $reorderTasks,
    ): RedirectResponse {
        $this->authorize('updateBoard', $project);

        $validated = $request->validated();
        $sourceColumnId = $task->board_column_id !== null ? (int) $task->board_column_id : null;
        $targetColumnId = (int) $validated['board_column_id'];

        $task->update($validated);

        if ($sourceColumnId !== $targetColumnId) {
            $reorderTasks->execute(
                project: $project,
                task: $task,
                targetColumnId: $targetColumnId,
                position: null,
            );
        }

        return back();
    }

    /**
     * Delete a task displayed on the board.
     */
    public function destroy(Project $project, Task $task): RedirectResponse
    {
        $this->authorize('updateBoard', $project);

        $task->delete();

        return back();
    }
}
