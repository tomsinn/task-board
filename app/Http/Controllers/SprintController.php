<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Board\BuildBacklogPropsAction;
use App\Actions\Sprint\AssignTaskSprintAction;
use App\Actions\Sprint\CompleteSprintAction;
use App\Actions\Sprint\StartSprintAction;
use App\Http\Requests\Sprint\AssignTaskSprintRequest;
use App\Http\Requests\Sprint\CompleteSprintRequest;
use App\Http\Requests\Sprint\StoreSprintRequest;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SprintController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display the backlog for the given project.
     */
    public function index(
        Request $request,
        Project $project,
        BuildBacklogPropsAction $buildBacklogProps,
    ): Response {
        $this->authorize('view', $project);

        $user = $request->user();
        $visibleProjects = Project::query()
            ->visibleTo($user)
            ->orderBy('name')
            ->get(['id', 'name', 'key']);

        return Inertia::render(
            'board/backlog',
            $buildBacklogProps->execute($request, $user, $visibleProjects, $project),
        );
    }

    /**
     * Create a sprint for the project.
     */
    public function store(StoreSprintRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('updateBoard', $project);

        $project->sprints()->create($request->validated());

        return back();
    }

    /**
     * Start a planning sprint of the project.
     */
    public function start(Project $project, Sprint $sprint, StartSprintAction $startSprint): RedirectResponse
    {
        $this->authorize('updateBoard', $project);

        $startSprint->execute($project, $sprint);

        return back();
    }

    /**
     * Complete a sprint, rolling unfinished tasks over to the target sprint or backlog.
     */
    public function complete(
        CompleteSprintRequest $request,
        Project $project,
        Sprint $sprint,
        CompleteSprintAction $completeSprint,
    ): RedirectResponse {
        $this->authorize('updateBoard', $project);

        $completeSprint->execute($project, $sprint, $request->integer('target_sprint_id') ?: null);

        return back();
    }

    /**
     * Assign a task to a sprint, or move it to the backlog when no sprint is given.
     */
    public function assignTask(
        AssignTaskSprintRequest $request,
        Project $project,
        Task $task,
        AssignTaskSprintAction $assignTaskSprint,
    ): RedirectResponse {
        $this->authorize('updateBoard', $project);

        $sprintId = $request->input('sprint_id');
        $sprint = $sprintId !== null ? Sprint::find((int) $sprintId) : null;

        $assignTaskSprint->execute($project, $task, $sprint);

        return back();
    }
}
