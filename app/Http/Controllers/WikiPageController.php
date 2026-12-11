<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Wiki\BuildWikiPropsAction;
use App\Actions\Wiki\CreateWikiPageAction;
use App\Actions\Wiki\DeleteWikiPageAction;
use App\Actions\Wiki\UpdateWikiPageAction;
use App\Http\Requests\Wiki\StoreWikiPageRequest;
use App\Http\Requests\Wiki\UpdateWikiPageRequest;
use App\Http\Requests\Wiki\WikiIndexRequest;
use App\Models\Team;
use App\Models\WikiPage;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class WikiPageController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display the wiki knowledge base for a team.
     */
    public function index(WikiIndexRequest $request, BuildWikiPropsAction $buildWikiProps): Response
    {
        $this->authorize('viewAny', WikiPage::class);

        $validated = $request->validated();

        return Inertia::render(
            'wiki/index',
            $buildWikiProps->execute(
                $request,
                $request->user(),
                isset($validated['team_id']) ? (int) $validated['team_id'] : null,
                isset($validated['project_id']) ? (int) $validated['project_id'] : null,
                isset($validated['page']) ? (string) $validated['page'] : null,
            ),
        );
    }

    /**
     * Create a wiki page within the given team.
     */
    public function store(StoreWikiPageRequest $request, CreateWikiPageAction $createWikiPage): RedirectResponse
    {
        $team = Team::findOrFail($request->integer('team_id'));

        $this->authorize('create', [WikiPage::class, $team]);

        $createWikiPage->execute($request->user(), $request->validated());

        return back();
    }

    /**
     * Update the given wiki page.
     */
    public function update(UpdateWikiPageRequest $request, WikiPage $wikiPage, UpdateWikiPageAction $updateWikiPage): RedirectResponse
    {
        $this->authorize('update', $wikiPage);

        $updateWikiPage->execute($wikiPage, $request->user(), $request->validated());

        return back();
    }

    /**
     * Delete the given wiki page, promoting its children to its parent.
     */
    public function destroy(WikiPage $wikiPage, DeleteWikiPageAction $deleteWikiPage): RedirectResponse
    {
        $this->authorize('delete', $wikiPage);

        $deleteWikiPage->execute($wikiPage);

        return back();
    }
}
