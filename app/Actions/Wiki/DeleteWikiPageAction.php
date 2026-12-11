<?php

declare(strict_types=1);

namespace App\Actions\Wiki;

use App\Models\WikiPage;

final class DeleteWikiPageAction
{
    /**
     * Delete the page, promoting its direct children to the deleted page's parent
     * so nested subpages are never orphaned or lost.
     */
    public function execute(WikiPage $page): void
    {
        WikiPage::query()
            ->where('parent_id', $page->getKey())
            ->update(['parent_id' => $page->parent_id]);

        $page->delete();
    }
}
