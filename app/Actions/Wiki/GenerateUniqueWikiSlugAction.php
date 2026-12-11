<?php

declare(strict_types=1);

namespace App\Actions\Wiki;

use App\Models\WikiPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

final class GenerateUniqueWikiSlugAction
{
    /**
     * Generate a URL-safe slug from the given title, unique within the team.
     *
     * Appends "-2", "-3", ... until the slug does not collide within the team.
     */
    public function execute(int $teamId, string $title, ?int $excludePageId = null): string
    {
        $base = Str::slug($title);

        if ($base === '') {
            $base = 'page';
        }

        $slug = $base;
        $suffix = 2;

        while (WikiPage::query()
            ->where('team_id', $teamId)
            ->where('slug', $slug)
            ->when(
                $excludePageId !== null,
                fn (Builder $query): Builder => $query->whereKeyNot($excludePageId),
            )
            ->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
