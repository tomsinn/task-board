<?php

declare(strict_types=1);

namespace App\Actions\Task\Concerns;

use App\Models\BoardColumn;
use Illuminate\Support\Facades\Auth;

trait FormatsTaskActivity
{
    /**
     * Resolve the acting user id, falling back to the authenticated user.
     */
    protected function resolveActorId(?int $actorId): ?int
    {
        if ($actorId !== null) {
            return $actorId;
        }

        return Auth::check() ? (int) Auth::id() : null;
    }

    /**
     * Resolve the display name of a board column id, or null when unset
     * or already deleted.
     */
    protected function columnName(mixed $value): ?string
    {
        return $value !== null ? BoardColumn::find((int) $value)?->name : null;
    }
}
