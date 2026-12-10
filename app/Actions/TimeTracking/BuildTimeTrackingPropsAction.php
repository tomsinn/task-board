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

        $entries = TimeEntry::query()
            ->with(['project', 'task', 'user'])
            ->where('user_id', $user->getKey())
            ->whereBetween('started_at', [$weekStartDate, $weekEndDate])
            ->whereHas('project', fn (Builder $query): Builder => $query->visibleTo($user))
            ->when($projectId !== null, fn (Builder $query): Builder => $query->where('project_id', $projectId))
            ->when($billable !== null, fn (Builder $query): Builder => $query->where('is_billable', $billable))
            ->orderByDesc('started_at')
            ->get();

        $projects = Project::query()
            ->visibleTo($user)
            ->orderBy('name')
            ->get(['id', 'name', 'key']);

        $tasks = Task::query()
            ->select(['id', 'project_id', 'key', 'title'])
            ->whereIn('project_id', $projects->pluck('id'))
            ->when($projectId !== null, fn (Builder $query): Builder => $query->where('project_id', $projectId))
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('board_column_id')
                ->orWhereHas('boardColumn', fn (Builder $columnQuery): Builder => $columnQuery->where('is_completed', false)))
            ->orderBy('title')
            ->get();

        return [
            'entries' => TimeEntryResource::collection($entries)->resolve($request),
            'week_start' => $weekStartDate->toDateString(),
            'week_end' => $weekEndDate->toDateString(),
            'summary' => $this->summarize($entries, $weekStartDate, $weekEndDate),
            'projects' => $projects
                ->map(fn (Project $project): array => [
                    'id' => (int) $project->getKey(),
                    'name' => $project->name,
                    'key' => $project->key,
                ])
                ->values()
                ->all(),
            'tasks' => $tasks
                ->map(fn (Task $task): array => [
                    'id' => (int) $task->getKey(),
                    'project_id' => (int) $task->project_id,
                    'key' => $task->key,
                    'title' => $task->title,
                ])
                ->values()
                ->all(),
            'filters' => [
                'project_id' => $projectId,
                'billable' => $billable,
            ],
        ];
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
