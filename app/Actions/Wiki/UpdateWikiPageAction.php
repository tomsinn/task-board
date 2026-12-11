<?php

declare(strict_types=1);

namespace App\Actions\Wiki;

use App\Models\User;
use App\Models\WikiPage;

final class UpdateWikiPageAction
{
    public function __construct(private readonly GenerateUniqueWikiSlugAction $generateUniqueWikiSlug) {}

    /**
     * Update the given wiki page, regenerating its slug when the title changes.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(WikiPage $page, User $user, array $data): WikiPage
    {
        $title = (string) ($data['title'] ?? $page->title);

        if ($title !== $page->title) {
            $data['slug'] = $this->generateUniqueWikiSlug->execute(
                (int) $page->team_id,
                $title,
                (int) $page->getKey(),
            );
        }

        $data['updated_by_id'] = (int) $user->getKey();

        $page->fill($data)->save();

        return $page;
    }
}
