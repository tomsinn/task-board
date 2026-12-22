<?php

declare(strict_types=1);

namespace App\Actions\TimeTracking;

use App\Http\Resources\TimeEntryResource;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as SupportCollection;

final class BuildTimeTrackingPropsAction
{
    /**
     * Build the Inertia page props for the time tracking overview.
     *
     * @return array{
     *     entries: array<int, array<string, mixed>>,
     *     week_start: string,
     *     week_end: string,
     *     summary: array{total_seconds: int, billable_seconds: int, daily_breakdown: list<array{date: string, total_seconds: int, billable_seconds: int}>},
     *     projects: array<int, array{id: int, name: string, key: string}>,
     *     tasks: array<int, array{id: int, project_id: int, key: string|null, title: string}>,
     *     filters: array{project_id: int|null, billable: bool|null},
     * }
     */
    public function execute(
        Request $request,
        User $user,
        ?string $weekStart = null,
        ?int $projectId = null,
        ?bool $billable = null,
    ): array {
        $weekStartDate = $this->resolveWeekStart($weekStart);
        $weekEndDate = $weekStartDate->copy()->endOfWeek();

        $entries = $this->weeklyEntries($user, $weekStartDate, $weekEndDate, $projectId, $billable);
        $projects = $this->projectOptions($user);
        $tasks = $this->taskOptions($projects->pluck('id'), $projectId);

        return [
            'entries' => TimeEntryResource::collection($entries)->resolve($request),
            'week_start' => $weekStartDate->toDateString(),
            'week_end' => $weekEndDate->toDateString(),
            'summary' => $this->summarize($entries, $weekStartDate, $weekEndDate),
            'projects' => $this->serializeProjectOptions($projects),
            'tasks' => $this->serializeTaskOptions($tasks),
            'filters' => [
                'project_id' => $projectId,
                'billable' => $billable,
            ],
        ];
    }

    /**
     * Fetch the user's time entries within the given week, optionally
     * filtered by project and billable flag.
     *
     * @return Collection<int, TimeEntry>
     */
    private function weeklyEntries(
        User $user,
        CarbonInterface $weekStart,
        CarbonInterface $weekEnd,
        ?int $projectId,
        ?bool $billable,
    ): Collection {
        return TimeEntry::query()
            ->with(['project', 'task', 'user'])
            ->where('user_id', $user->getKey())
            ->whereBetween('started_at', [$weekStart, $weekEnd])
            ->whereHas('project', fn (Builder $query): Builder => $query->visibleTo($user))
            ->when($projectId !== null, fn (Builder $query): Builder => $query->where('project_id', $projectId))
            ->when($billable !== null, fn (Builder $query): Builder => $query->where('is_billable', $billable))
            ->orderByDesc('started_at')
            ->get();
    }

    /**
     * Fetch the projects visible to the user as time tracking options.
     *
     * @return Collection<int, Project>
     */
    private function projectOptions(User $user): Collection
    {
        return Project::query()
            ->visibleTo($user)
            ->orderBy('name')
            ->get(['id', 'name', 'key']);
    }

    /**
     * Fetch the selectable tasks for the given project IDs, optionally
     * narrowed to a single project.
     *
     * @param  SupportCollection<int, int>  $projectIds
     * @return Collection<int, Task>
     */
    private function taskOptions(SupportCollection $projectIds, ?int $projectId): Collection
    {
        return Task::query()
            ->select(['id', 'project_id', 'key', 'title'])
            ->whereIn('project_id', $projectIds)
            ->when($projectId !== null, fn (Builder $query): Builder => $query->where('project_id', $projectId))
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('board_column_id')
                ->orWhereHas('boardColumn', fn (Builder $columnQuery): Builder => $columnQuery->where('is_completed', false)))
            ->orderBy('title')
            ->get();
    }

    /**
     * Serialize the projects as time tracking option rows.
     *
     * @param  Collection<int, Project>  $projects
     * @return array<int, array{id: int, name: string, key: string}>
     */
    private function serializeProjectOptions(Collection $projects): array
    {
        return $projects
            ->map(fn (Project $project): array => [
                'id' => (int) $project->getKey(),
                'name' => $project->name,
                'key' => $project->key,
            ])
            ->values()
            ->all();
    }

    /**
     * Serialize the tasks as time tracking option rows.
     *
     * @param  Collection<int, Task>  $tasks
     * @return array<int, array{id: int, project_id: int, key: string|null, title: string}>
     */
    private function serializeTaskOptions(Collection $tasks): array
    {
        return $tasks
            ->map(fn (Task $task): array => [
                'id' => (int) $task->getKey(),
                'project_id' => (int) $task->project_id,
                'key' => $task->key,
                'title' => $task->title,
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve the Monday of the requested week, defaulting to the current week.
     */
    private function resolveWeekStart(?string $weekStart): CarbonInterface
    {
        if ($weekStart !== null && strtotime($weekStart) !== false) {
            return Carbon::parse($weekStart)->startOfWeek();
        }

        /** @var CarbonInterface $currentWeekStart */
        $currentWeekStart = now()->startOfWeek();

        return $currentWeekStart;
    }

    /**
     * Summarize the tracked seconds and per-day breakdown for the given entries.
     *
     * @param  Collection<int, TimeEntry>  $entries
     * @return array{total_seconds: int, billable_seconds: int, daily_breakdown: list<array{date: string, total_seconds: int, billable_seconds: int}>}
     */
    private function summarize(Collection $entries, CarbonInterface $weekStart, CarbonInterface $weekEnd): array
    {
        $byDay = $entries->groupBy(fn (TimeEntry $entry): string => $entry->started_at->toDateString());

        $dailyBreakdown = [];
        $day = $weekStart->copy()->startOfDay();
        $lastDay = $weekEnd->copy()->startOfDay();

        while ($day <= $lastDay) {
            $dayKey = $day->toDateString();
            $dayEntries = $byDay->get($dayKey) ?? collect();

            $dailyBreakdown[] = [
                'date' => $dayKey,
                'total_seconds' => (int) $dayEntries->sum('duration_seconds'),
                'billable_seconds' => (int) $dayEntries->where('is_billable', true)->sum('duration_seconds'),
            ];

            $day = $day->addDay();
        }

        return [
            'total_seconds' => (int) $entries->sum('duration_seconds'),
            'billable_seconds' => (int) $entries->where('is_billable', true)->sum('duration_seconds'),
            'daily_breakdown' => $dailyBreakdown,
        ];
    }
}
