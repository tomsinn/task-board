<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Board\CreateBoardColumnAction;
use App\Actions\Board\DeleteBoardColumnAction;
use App\Actions\Board\UpdateBoardColumnAction;
use App\Http\Requests\Board\StoreBoardColumnRequest;
use App\Http\Requests\Board\UpdateBoardColumnRequest;
use App\Models\BoardColumn;
use App\Models\Project;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;

class BoardColumnController extends Controller
{
    use AuthorizesRequests;

    /**
     * Add a new column to the board.
     */
    public function store(
        StoreBoardColumnRequest $request,
        Project $project,
        CreateBoardColumnAction $createColumn,
    ): RedirectResponse {
        $this->authorize('updateBoard', $project);

        $createColumn->execute($project, $request->validated());

        return back();
    }

    /**
     * Rename or reconfigure a board column.
     */
    public function update(
        UpdateBoardColumnRequest $request,
        Project $project,
        BoardColumn $column,
        UpdateBoardColumnAction $updateColumn,
    ): RedirectResponse {
        $this->authorize('updateBoard', $project);

        $updateColumn->execute($column, $request->validated());

        return back();
    }

    /**
     * Delete an empty board column.
     */
    public function destroy(
        Project $project,
        BoardColumn $column,
        DeleteBoardColumnAction $deleteColumn,
    ): RedirectResponse {
        $this->authorize('updateBoard', $project);

        $deleteColumn->execute($project, $column);

        return back();
    }
}
