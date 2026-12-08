<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;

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
        $visibleProjectIds = Project::query()
            ->visibleTo($user)
            ->pluck('id');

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

        $overdueCount = $myOpenTasks->filter(
            fn (Task $task): bool => $task->due_date !== null && $task->due_date->lt($today),
        )->count();

        $dueSoonCount = $myOpenTasks->filter(
            fn (Task $task): bool => $task->due_date !== null
                && $task->due_date->gte($today)
                && $task->due_date->lte($nextWeek),
        )->count();

        $projects = Project::query()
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
                    'columns' => $project->boardColumns->map(fn (BoardColumn $col): array => [
                        'id' => (int) $col->getKey(),
                        'name' => $col->name,
                        'color' => $col->color,
                        'tasks_count' => (int) $col->tasks_count,
                        'wip_limit' => $col->wip_limit,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();

        $sortedMyTasks = $myOpenTasks
            ->sortBy([
                fn (Task $a, Task $b): int => ($a->due_date?->timestamp ?? PHP_INT_MAX) <=> ($b->due_date?->timestamp ?? PHP_INT_MAX),
                fn (Task $a, Task $b): int => $a->id <=> $b->id,
            ])
            ->take(8)
            ->map(fn (Task $task): array => [
                'id' => (int) $task->getKey(),
                'key' => $task->key,
                'title' => $task->title,
                'priority' => $task->priority->value,
                'type' => $task->type->value,
                'due_date' => $task->due_date?->format('Y-m-d'),
                'is_overdue' => $task->due_date !== null && $task->due_date->lt($today),
                'project' => [
                    'id' => (int) $task->project->getKey(),
                    'name' => $task->project->name,
                    'key' => $task->project->key,
                ],
                'column' => $task->boardColumn !== null ? [
                    'name' => $task->boardColumn->name,
                    'color' => $task->boardColumn->color,
                ] : null,
            ])
            ->values()
            ->all();

        return [
            'stats' => [
                'myOpenCount' => $myOpenTasks->count(),
                'highPriorityCount' => $myOpenTasks->filter(
                    fn (Task $task): bool => in_array($task->priority->value, ['high', 'urgent'], true),
                )->count(),
                'overdueCount' => $overdueCount,
                'dueSoonCount' => $dueSoonCount,
                'completedCount' => $tasks->count() - $incompleteTasks->count(),
                'totalCount' => $tasks->count(),
            ],
            'myTasks' => $sortedMyTasks,
            'projects' => $projects,
        ];
    }
}
