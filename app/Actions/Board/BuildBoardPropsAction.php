<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Http\Resources\BoardColumnResource;
use App\Models\Epic;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final class BuildBoardPropsAction
{
    /**
     * Build the Inertia page props for the Kanban board view.
     *
     * @param  Collection<int, Project>  $visibleProjects
     * @return array{
     *     projects: array<int, array{id: int, name: string, key: string}>,
     *     currentProject: array<string, mixed>|null,
     *     epics: array<int, array{id: int, name: string}>,
     *     members: array<int, array{id: int, name: string}>,
     *     canEdit: bool,
     *     can: array{
     *         createTask: bool,
     *         updateTask: bool,
     *         deleteTask: bool,
     *         manageBoard: bool,
     *     },
     * }
     */
    public function execute(User $user, Collection $visibleProjects, ?Project $project): array
    {
        $projectsList = $this->projectOptions($visibleProjects);

        if ($project === null) {
            return [
                'projects' => $projectsList,
                'currentProject' => null,
                'epics' => [],
                'members' => [],
                'canEdit' => false,
                'can' => [
                    'createTask' => false,
                    'updateTask' => false,
                    'deleteTask' => false,
                    'manageBoard' => false,
                ],
            ];
        }

        $project->loadMissing([
            'boardColumns.tasks.assignee',
            'boardColumns.tasks.reporter',
            'boardColumns.tasks.epic',
            'boardColumns.tasks.team',
            'boardColumns.tasks.comments.author',
            'boardColumns.tasks.subtasks',
            'boardColumns.tasks.activities.actor',
            'boardColumns.tasks.timeEntries.user',
            'boardColumns.tasks.timeEntries.project',
            'boardColumns.tasks.timeEntries.task',
            'epics',
            'teams.users',
            'activeSprint',
        ]);

        return [
            'projects' => $projectsList,
            'currentProject' => $this->serializeProject($project),
            'epics' => $this->epicOptions($project),
            'members' => $this->extractMembers($project),
            ...$this->permissions($user, $project),
        ];
    }

    /**
     * Serialize the current project, including board columns and the active sprint, for Inertia props.
     *
     * @return array<string, mixed>
     */
    private function serializeProject(Project $project): array
    {
        return [
            'id' => (int) $project->getKey(),
            'name' => $project->name,
            'key' => $project->key,
            'board_columns' => BoardColumnResource::collection($project->boardColumns)->resolve(),
            'active_sprint' => $this->serializeActiveSprint($project->activeSprint),
        ];
    }

    /**
     * Serialize the project's active sprint for Inertia props.
     *
     * @return array<string, mixed>|null
     */
    private function serializeActiveSprint(?Sprint $sprint): ?array
    {
        if ($sprint === null) {
            return null;
        }

        return [
            'id' => (int) $sprint->getKey(),
            'name' => $sprint->name,
            'goal' => $sprint->goal,
            'status' => $sprint->status->value,
            'starts_at' => $sprint->starts_at?->toDateString(),
            'ends_at' => $sprint->ends_at?->toDateString(),
        ];
    }

    /**
     * Map visible projects to switcher options.
     *
     * @param  Collection<int, Project>  $visibleProjects
     * @return array<int, array{id: int, name: string, key: string}>
     */
    private function projectOptions(Collection $visibleProjects): array
    {
        return $visibleProjects
            ->map(fn (Project $item): array => [
                'id' => (int) $item->getKey(),
                'name' => $item->name,
                'key' => $item->key,
            ])
            ->values()
            ->all();
    }

    /**
     * Map the project's epics to filter options.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function epicOptions(Project $project): array
    {
        return $project->epics
            ->map(fn (Epic $epic): array => [
                'id' => (int) $epic->getKey(),
                'name' => $epic->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve the current user's board permissions for the project.
     *
     * @return array{
     *     canEdit: bool,
     *     can: array{
     *         createTask: bool,
     *         updateTask: bool,
     *         deleteTask: bool,
     *         manageBoard: bool,
     *     },
     * }
     */
    private function permissions(User $user, Project $project): array
    {
        $isAdmin = $user->hasAnyRole(['super-admin', 'admin']);
        $isMember = $isAdmin || $project->hasMember($user);

        $canCreateTask = $user->can('create', [Task::class, $project]);
        $canUpdateTask = $this->memberCan($user, 'tasks.update', $isAdmin, $isMember);
        $canDeleteTask = $this->memberCan($user, 'tasks.delete', $isAdmin, $isMember);
        $canManageBoard = $user->can('updateBoard', $project);

        return [
            'canEdit' => $this->canEditBoard($canCreateTask, $canUpdateTask, $canDeleteTask, $canManageBoard),
            'can' => [
                'createTask' => $canCreateTask,
                'updateTask' => $canUpdateTask,
                'deleteTask' => $canDeleteTask,
                'manageBoard' => $canManageBoard,
            ],
        ];
    }

    /**
     * Check a task permission gated by team membership.
     */
    private function memberCan(User $user, string $permission, bool $isAdmin, bool $isMember): bool
    {
        return $isAdmin || ($user->can($permission) && $isMember);
    }

    /**
     * Whether any board ability is granted.
     */
    private function canEditBoard(bool $canCreateTask, bool $canUpdateTask, bool $canDeleteTask, bool $canManageBoard): bool
    {
        return $canCreateTask || $canUpdateTask || $canDeleteTask || $canManageBoard;
    }

    /**
     * Extract a sorted, unique list of members across all teams assigned to the project.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function extractMembers(Project $project): array
    {
        return $project->teams
            ->flatMap(fn (Team $team): Collection => $team->users)
            ->unique('id')
            ->sortBy('name')
            ->values()
            ->map(fn (User $member): array => [
                'id' => (int) $member->getKey(),
                'name' => $member->name,
            ])
            ->all();
    }
}
