<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BoardController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display the Kanban board for the given or first visible project.
     */
    public function show(Request $request, ?Project $project = null): Response
    {
        $user = $request->user();
        $projects = $this->visibleProjects($user);

        if ($project === null) {
            abort_if($projects->isEmpty(), 404);

            $project = $projects->first();
        } else {
            $this->authorize('view', $project);
        }

        $currentProject = $projects->firstWhere('id', $project->getKey()) ?? $project;

        return Inertia::render('board/show', [
            'projects' => $projects->map(fn (Project $project): array => [
                'id' => $project->getKey(),
                'name' => $project->name,
                'key' => $project->key,
            ])->values(),
            'currentProject' => $currentProject,
            'canEdit' => $user->can('updateBoard', $project),
        ]);
    }

    /**
     * Move a task to a board column at the given position and re-sequence positions.
     */
    public function reorderTasks(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('updateBoard', $project);

        $validated = $request->validate([
            'task_id' => ['required', 'integer', Rule::exists('tasks', 'id')->where('project_id', $project->getKey())],
            'board_column_id' => ['required', 'integer', Rule::exists('board_columns', 'id')->where('project_id', $project->getKey())],
            'position' => ['required', 'integer', 'min:1'],
        ]);

        $task = $project->tasks()->whereKey($validated['task_id'])->firstOrFail();
        $sourceColumnId = $task->board_column_id;
        $targetColumnId = (int) $validated['board_column_id'];
        $position = (int) $validated['position'];

        DB::transaction(function () use ($project, $task, $sourceColumnId, $targetColumnId, $position): void {
            $targetIds = $project->tasks()
                ->where('board_column_id', $targetColumnId)
                ->whereKeyNot($task->getKey())
                ->orderBy('position')
                ->orderBy('id')
                ->pluck('id')
                ->all();

            array_splice($targetIds, min($position - 1, count($targetIds)), 0, [(int) $task->getKey()]);

            foreach (array_values($targetIds) as $index => $taskId) {
                $project->tasks()
                    ->whereKey($taskId)
                    ->update(['board_column_id' => $targetColumnId, 'position' => $index + 1]);
            }

            if ($sourceColumnId !== null && $sourceColumnId !== $targetColumnId) {
                $this->resequenceColumn($project, (int) $sourceColumnId);
            }
        });

        return to_route('board.show', $project);
    }

    /**
     * Re-sequence board column positions based on the given order.
     */
    public function reorderColumns(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('updateBoard', $project);

        $validated = $request->validate([
            'column_ids' => ['required', 'array'],
            'column_ids.*' => ['integer', Rule::exists('board_columns', 'id')->where('project_id', $project->getKey())],
        ]);

        DB::transaction(function () use ($project, $validated): void {
            foreach (array_values($validated['column_ids']) as $index => $columnId) {
                $project->boardColumns()
                    ->whereKey($columnId)
                    ->update(['position' => $index + 1]);
            }
        });

        return to_route('board.show', $project);
    }

    /**
     * Get the projects visible to the given user, with board data eager loaded.
     *
     * @return Collection<int, Project>
     */
    private function visibleProjects(User $user): Collection
    {
        $query = Project::query();

        if (! $user->hasAnyRole(['super-admin', 'admin'])) {
            $projectIds = $user->teams()
                ->with('projects')
                ->get()
                ->pluck('projects')
                ->flatten()
                ->pluck('id');

            $query->whereIn('projects.id', $projectIds);
        }

        return $query
            ->with('boardColumns.tasks.assignee', 'boardColumns.tasks.epic', 'boardColumns.tasks.team')
            ->orderBy('name')
            ->get();
    }

    /**
     * Re-sequence task positions (1..N) within a single column.
     */
    private function resequenceColumn(Project $project, int $columnId): void
    {
        $taskIds = $project->tasks()
            ->where('board_column_id', $columnId)
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('id');

        foreach ($taskIds as $index => $taskId) {
            $project->tasks()
                ->whereKey($taskId)
                ->update(['position' => $index + 1]);
        }
    }
}
