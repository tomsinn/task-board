<?php

declare(strict_types=1);

namespace App\Actions\Wiki;

use App\Models\User;
use App\Models\WikiPage;

final class CreateWikiPageAction
{
    public function __construct(private readonly GenerateUniqueWikiSlugAction $generateUniqueWikiSlug) {}

    /**
     * Create a wiki page, computing its position within the parent and a unique team slug.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): WikiPage
    {
        $teamId = (int) $data['team_id'];
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
        $title = (string) $data['title'];

        $nextPosition = (int) WikiPage::query()
            ->where('team_id', $teamId)
            ->where('parent_id', $parentId)
            ->max('position') + 1;

        return WikiPage::query()->create([
            'team_id' => $teamId,
            'project_id' => isset($data['project_id']) ? (int) $data['project_id'] : null,
            'parent_id' => $parentId,
            'title' => $title,
            'slug' => $this->generateUniqueWikiSlug->execute($teamId, $title),
            'content' => $data['content'] ?? null,
            'icon' => $data['icon'] ?? null,
            'position' => $nextPosition,
            'is_pinned' => (bool) ($data['is_pinned'] ?? false),
            'author_id' => (int) $user->getKey(),
            'updated_by_id' => (int) $user->getKey(),
        ]);
    }
}
