<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreBoardTaskRequest;
use App\Http\Requests\StoreTaskCommentRequest;
use App\Http\Requests\UpdateBoardTaskRequest;
use App\Models\BoardColumn;
use App\Models\Epic;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\Team;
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
            if ($projects->isEmpty()) {
                return Inertia::render('board/show', [
                    'projects' => [],
                    'currentProject' => null,
                    'epics' => [],
                    'members' => [],
                    'canEdit' => false,
                ]);
            }

            $project = $projects->first();
        } else {
            $this->authorize('view', $project);
        }

        $currentProject = $projects->firstWhere('id', $project->getKey()) ?? $project;

        $currentProject->loadMissing([
            'boardColumns.tasks.assignee',
            'boardColumns.tasks.reporter',
            'boardColumns.tasks.epic',
            'boardColumns.tasks.team',
            'boardColumns.tasks.comments.author',
            'epics',
            'teams.users',
        ]);

        return Inertia::render('board/show', [
            'projects' => $projects->map(fn (Project $project): array => [
                'id' => $project->getKey(),
                'name' => $project->name,
                'key' => $project->key,
            ])->values(),
            'currentProject' => [
                'id' => $currentProject->getKey(),
                'name' => $currentProject->name,
                'key' => $currentProject->key,
                'board_columns' => $currentProject->boardColumns
                    ->map(fn (BoardColumn $column): array => $this->serializeColumn($column))
                    ->values()
                    ->all(),
            ],
            'epics' => $currentProject->epics
                ->map(fn (Epic $epic): array => [
                    'id' => $epic->getKey(),
                    'name' => $epic->name,
                ])
                ->values()
                ->all(),
            'members' => $currentProject->teams
                ->flatMap(fn (Team $team): Collection => $team->users)
                ->unique('id')
                ->sortBy('name')
                ->values()
                ->map(fn (User $member): array => [
                    'id' => $member->getKey(),
                    'name' => $member->name,
                ])
                ->all(),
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
    public function update(UpdateBoardTaskRequest $request, Project $project, Task $task): RedirectResponse
    {
        $this->authorize('updateBoard', $project);

        abort_if($task->project_id !== $project->getKey(), 404);

        $validated = $request->validated();
        $sourceColumnId = $task->board_column_id !== null ? (int) $task->board_column_id : null;
        $targetColumnId = (int) $validated['board_column_id'];
        $columnChanged = $sourceColumnId !== $targetColumnId;

        DB::transaction(function () use ($project, $task, $validated, $sourceColumnId, $targetColumnId, $columnChanged): void {
            if ($columnChanged) {
                $validated['position'] = (int) $project->tasks()
                    ->where('board_column_id', $targetColumnId)
                    ->max('position') + 1;
            }

            $task->update($validated);

            if ($columnChanged && $sourceColumnId !== null) {
                $this->resequenceColumn($project, $sourceColumnId);
            }
        });

        return back();
    }

    /**
     * Delete a task displayed on the board.
     */
    public function destroy(Project $project, Task $task): RedirectResponse
    {
        $this->authorize('updateBoard', $project);

        abort_if($task->project_id !== $project->getKey(), 404);

        $task->delete();

        return back();
    }

    /**
     * Store a comment on a task displayed on the board.
     */
    public function storeComment(StoreTaskCommentRequest $request, Project $project, Task $task): RedirectResponse
    {
        $this->authorize('updateBoard', $project);

        abort_if($task->project_id !== $project->getKey(), 404);

        $task->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated()['body'],
        ]);

        return back();
    }

    /**
     * Delete a comment on a task displayed on the board.
     */
    public function destroyComment(Request $request, Project $project, Task $task, TaskComment $comment): RedirectResponse
    {
        $this->authorize('updateBoard', $project);

        abort_if($task->project_id !== $project->getKey(), 404);

        abort_if($comment->task_id !== $task->getKey(), 404);

        $user = $request->user();
        $isAuthor = $comment->user_id === $user->id;
        $isAdministrator = $user->hasAnyRole(['admin', 'super-admin']);

        abort_if(! $isAuthor && ! $isAdministrator, 403);

        $comment->delete();

        return back();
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
            ->with('boardColumns.tasks.assignee', 'boardColumns.tasks.reporter', 'boardColumns.tasks.epic', 'boardColumns.tasks.team', 'boardColumns.tasks.comments.author')
            ->orderBy('name')
            ->get();
    }

    /**
     * Serialize a board column, including its tasks, for the board payload.
     *
     * @return array<string, mixed>
     */
    private function serializeColumn(BoardColumn $column): array
    {
        return [
            'id' => (int) $column->getKey(),
            'name' => $column->name,
            'color' => $column->color,
            'position' => (int) $column->position,
            'wip_limit' => $column->wip_limit,
            'is_completed' => (bool) $column->is_completed,
            'tasks' => $column->tasks
                ->map(fn (Task $task): array => $this->serializeTask($task))
                ->values()
                ->all(),
        ];
    }

    /**
     * Serialize a task for the board payload.
     *
     * @return array<string, mixed>
     */
    private function serializeTask(Task $task): array
    {
        return [
            'id' => (int) $task->getKey(),
            'key' => $task->key,
            'title' => $task->title,
            'description' => $task->description,
            'type' => $task->type->value,
            'priority' => $task->priority->value,
            'due_date' => $task->due_date?->format('Y-m-d'),
            'position' => (int) $task->position,
            'board_column_id' => $task->board_column_id !== null ? (int) $task->board_column_id : null,
            'epic_id' => $task->epic_id !== null ? (int) $task->epic_id : null,
            'team_id' => $task->team_id !== null ? (int) $task->team_id : null,
            'assignee_id' => $task->assignee_id !== null ? (int) $task->assignee_id : null,
            'reporter' => $task->reporter !== null ? [
                'id' => (int) $task->reporter->getKey(),
                'name' => $task->reporter->name,
            ] : null,
            'epic' => $task->epic !== null ? [
                'id' => (int) $task->epic->getKey(),
                'name' => $task->epic->name,
            ] : null,
            'team' => $task->team !== null ? [
                'id' => (int) $task->team->getKey(),
                'name' => $task->team->name,
            ] : null,
            'assignee' => $task->assignee !== null ? [
                'id' => (int) $task->assignee->getKey(),
                'name' => $task->assignee->name,
            ] : null,
            'comments' => $task->relationLoaded('comments') ? $task->comments
                ->map(fn (TaskComment $comment): array => [
                    'id' => (int) $comment->getKey(),
                    'body' => $comment->body,
                    'created_at' => $comment->created_at?->toIso8601String(),
                    'author' => [
                        'id' => (int) $comment->author->getKey(),
                        'name' => $comment->author->name,
                    ],
                ])
                ->values()
                ->all() : [],
        ];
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
