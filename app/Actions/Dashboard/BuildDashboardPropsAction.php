<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as SupportCollection;

final class BuildDashboardPropsAction
{
    /**
     * Build the Inertia props for the user's Kanban dashboard.
     *
     * @return array{
     *     stats: array{
     *         myOpenCount: int,
     *         highPriorityCount: int,
     *         overdueCount: int,
     *         dueSoonCount: int,
     *         completedCount: int,
     *         totalCount: int,
     *     },
     *     myTasks: array<int, array<string, mixed>>,
     *     projects: array<int, array<string, mixed>>,
     * }
     */
    public function execute(User $user): array
    {
        $visibleProjectIds = $this->visibleProjectIds($user);

        $today = Carbon::today();
        $nextWeek = $today->copy()->addDays(7);

        $tasks = Task::query()
            ->whereIn('project_id', $visibleProjectIds)
            ->with(['project:id,name,key', 'boardColumn:id,name,color,is_completed'])
            ->get();

        $incompleteTasks = $tasks->filter(
            fn (Task $task): bool => ! (bool) $task->boardColumn?->is_completed,
        );

        $myOpenTasks = $incompleteTasks->where('assignee_id', $user->getKey());

        return [
            'stats' => $this->buildStats($tasks, $incompleteTasks, $myOpenTasks, $today, $nextWeek),
            'myTasks' => $this->assignedTaskQueue($myOpenTasks, $today),
            'projects' => $this->projectCards($visibleProjectIds),
        ];
    }

    /**
     * Pluck the IDs of all projects visible to the user.
     *
     * @return SupportCollection<int, int>
     */
    private function visibleProjectIds(User $user): SupportCollection
    {
        return Project::query()
            ->visibleTo($user)
            ->pluck('id');
    }

    /**
     * Build the dashboard KPI stats for the user.
     *
     * @param  Collection<int, Task>  $tasks
     * @param  Collection<int, Task>  $incompleteTasks
     * @param  Collection<int, Task>  $myOpenTasks
     * @return array{
     *     myOpenCount: int,
     *     highPriorityCount: int,
     *     overdueCount: int,
     *     dueSoonCount: int,
     *     completedCount: int,
     *     totalCount: int,
     * }
     */
    private function buildStats(
        Collection $tasks,
        Collection $incompleteTasks,
        Collection $myOpenTasks,
        Carbon $today,
        Carbon $nextWeek,
    ): array {
        return [
            'myOpenCount' => $myOpenTasks->count(),
            'highPriorityCount' => $myOpenTasks->filter(
                fn (Task $task): bool => in_array($task->priority->value, ['high', 'urgent'], true),
            )->count(),
            'overdueCount' => $myOpenTasks
                ->filter(fn (Task $task): bool => $this->isOverdue($task, $today))
                ->count(),
            'dueSoonCount' => $myOpenTasks->filter(
                fn (Task $task): bool => $task->due_date !== null
                    && $task->due_date->gte($today)
                    && $task->due_date->lte($nextWeek),
            )->count(),
            'completedCount' => $tasks->count() - $incompleteTasks->count(),
            'totalCount' => $tasks->count(),
        ];
    }

    /**
     * Serialize the user's open tasks as the priority queue, capped at eight
     * entries sorted by earliest due date.
     *
     * @param  Collection<int, Task>  $myOpenTasks
     * @return array<int, array<string, mixed>>
     */
    private function assignedTaskQueue(Collection $myOpenTasks, Carbon $today): array
    {
        return $myOpenTasks
            ->sortBy([
                fn (Task $a, Task $b): int => $this->dueDateSortKey($a) <=> $this->dueDateSortKey($b),
                fn (Task $a, Task $b): int => $a->id <=> $b->id,
            ])
            ->take(8)
            ->map(fn (Task $task): array => $this->serializeDashboardTask($task, $today))
            ->values()
            ->all();
    }

    /**
     * Resolve the sort key for a task's due date, pushing undated tasks last.
     */
    private function dueDateSortKey(Task $task): int
    {
        if ($task->due_date === null) {
            return PHP_INT_MAX;
        }

        return $task->due_date->getTimestamp();
    }

    /**
     * Serialize a single task for the dashboard queue.
     *
     * @return array<string, mixed>
     */
    private function serializeDashboardTask(Task $task, Carbon $today): array
    {
        return [
            'id' => (int) $task->getKey(),
            'key' => $task->key,
            'title' => $task->title,
            'priority' => $task->priority->value,
            'type' => $task->type->value,
            'due_date' => $task->due_date?->format('Y-m-d'),
            'is_overdue' => $this->isOverdue($task, $today),
            'project' => [
                'id' => (int) $task->project->getKey(),
                'name' => $task->project->name,
                'key' => $task->project->key,
            ],
            'column' => $task->boardColumn !== null ? [
                'name' => $task->boardColumn->name,
                'color' => $task->boardColumn->color,
            ] : null,
        ];
    }

    /**
     * Determine whether a task is past its due date.
     */
    private function isOverdue(Task $task, Carbon $today): bool
    {
        return $task->due_date !== null && $task->due_date->lt($today);
    }

    /**
     * Build the per-project progress cards for the dashboard.
     *
     * @param  SupportCollection<int, int>  $visibleProjectIds
     * @return array<int, array<string, mixed>>
     */
    private function projectCards(SupportCollection $visibleProjectIds): array
    {
        return Project::query()
            ->whereIn('id', $visibleProjectIds)
            ->with(['boardColumns' => fn ($query) => $query->withCount('tasks')])
            ->orderBy('name')
            ->get()
            ->map(function (Project $project): array {
                $total = $project->boardColumns->sum('tasks_count');
                $completed = $project->boardColumns
                    ->where('is_completed', true)
                    ->sum('tasks_count');

                return [
                    'id' => (int) $project->getKey(),
                    'name' => $project->name,
                    'key' => $project->key,
                    'total_tasks' => (int) $total,
                    'completed_tasks' => (int) $completed,
                    'columns' => $project->boardColumns
                        ->map(fn (BoardColumn $column): array => $this->serializeBoardColumn($column))
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Serialize a board column for a dashboard project card.
     *
     * @return array<string, mixed>
     */
    private function serializeBoardColumn(BoardColumn $column): array
    {
        return [
            'id' => (int) $column->getKey(),
            'name' => $column->name,
            'color' => $column->color,
            'tasks_count' => (int) $column->tasks_count,
            'wip_limit' => $column->wip_limit,
        ];
    }
}
