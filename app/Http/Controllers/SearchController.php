<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Search\SearchWorkspaceAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * Search projects, epics, and tasks visible to the authenticated user.
     */
    public function __invoke(Request $request, SearchWorkspaceAction $search): JsonResponse
    {
        $q = $request->string('q')->toString();

        return response()->json($search->execute($request->user(), $q));
    }
}
