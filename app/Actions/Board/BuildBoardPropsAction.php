<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Http\Resources\BoardColumnResource;
use App\Models\Epic;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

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
    public function execute(Request $request, User $user, Collection $visibleProjects, ?Project $project): array
    {
        $projectsList = $visibleProjects
            ->map(fn (Project $item): array => [
                'id' => (int) $item->getKey(),
                'name' => $item->name,
                'key' => $item->key,
            ])
            ->values()
            ->all();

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

        $isAdmin = $user->hasAnyRole(['super-admin', 'admin']);
        $isMember = $isAdmin || $project->hasMember($user);

        $canCreateTask = $user->can('create', [Task::class, $project]);
        $canUpdateTask = $isAdmin || ($user->can('tasks.update') && $isMember);
        $canDeleteTask = $isAdmin || ($user->can('tasks.delete') && $isMember);
        $canManageBoard = $user->can('updateBoard', $project);

        return [
            'projects' => $projectsList,
            'currentProject' => [
                'id' => (int) $project->getKey(),
                'name' => $project->name,
                'key' => $project->key,
                'board_columns' => BoardColumnResource::collection($project->boardColumns)->resolve($request),
                'active_sprint' => $project->activeSprint !== null ? [
                    'id' => (int) $project->activeSprint->getKey(),
                    'name' => $project->activeSprint->name,
                    'goal' => $project->activeSprint->goal,
                    'status' => $project->activeSprint->status->value,
                    'starts_at' => $project->activeSprint->starts_at?->toDateString(),
                    'ends_at' => $project->activeSprint->ends_at?->toDateString(),
                ] : null,
            ],
            'epics' => $project->epics
                ->map(fn (Epic $epic): array => [
                    'id' => (int) $epic->getKey(),
                    'name' => $epic->name,
                ])
                ->values()
                ->all(),
            'members' => $this->extractMembers($project),
            'canEdit' => $canCreateTask || $canUpdateTask || $canDeleteTask || $canManageBoard,
            'can' => [
                'createTask' => $canCreateTask,
                'updateTask' => $canUpdateTask,
                'deleteTask' => $canDeleteTask,
                'manageBoard' => $canManageBoard,
            ],
        ];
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
