<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Teams\BuildTeamsPropsAction;
use App\Actions\Teams\CreateTeamAction;
use App\Actions\Teams\DeleteTeamAction;
use App\Actions\Teams\UpdateTeamAction;
use App\Http\Requests\Teams\StoreTeamRequest;
use App\Http\Requests\Teams\UpdateTeamRequest;
use App\Models\Team;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display the teams management page for the authenticated user.
     */
    public function index(Request $request, BuildTeamsPropsAction $buildTeamsProps): Response
    {
        $this->authorize('viewAny', Team::class);

        return Inertia::render('teams/index', $buildTeamsProps->execute($request->user()));
    }

    /**
     * Create a new team and sync its members.
     */
    public function store(StoreTeamRequest $request, CreateTeamAction $createTeam): RedirectResponse
    {
        $this->authorize('create', Team::class);

        $validated = $request->validated();

        $createTeam->execute(
            $request->user(),
            (string) $validated['name'],
            $this->memberIds($validated),
        );

        return back();
    }

    /**
     * Update the given team's name and members.
     */
    public function update(UpdateTeamRequest $request, Team $team, UpdateTeamAction $updateTeam): RedirectResponse
    {
        $this->authorize('update', $team);

        $validated = $request->validated();

        $updateTeam->execute(
            $team,
            isset($validated['name']) ? (string) $validated['name'] : (string) $team->name,
            $this->memberIds($validated),
        );

        return back();
    }

    /**
     * Delete the given team, detaching its pivot rows.
     */
    public function destroy(Team $team, DeleteTeamAction $deleteTeam): RedirectResponse
    {
        $this->authorize('delete', $team);

        $deleteTeam->execute($team);

        return back();
    }

    /**
     * Extract the validated member ids from the request payload.
     *
     * @param  array<string, mixed>  $validated
     * @return array<int, int>|null
     */
    private function memberIds(array $validated): ?array
    {
        if (! isset($validated['member_ids'])) {
            return null;
        }

        return array_values(array_map(static fn (mixed $id): int => (int) $id, $validated['member_ids']));
    }
}
