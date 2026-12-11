<?php

declare(strict_types=1);

namespace App\Filament\Resources\WikiPages\Pages;

use App\Actions\Wiki\GenerateUniqueWikiSlugAction;
use App\Filament\Resources\WikiPages\WikiPageResource;
use App\Models\WikiPage;
use Filament\Resources\Pages\CreateRecord;

class CreateWikiPage extends CreateRecord
{
    protected static string $resource = WikiPageResource::class;

    /**
     * Compute the unique team slug, the next sibling position, and the
     * author/editor audit fields before the page is persisted.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $teamId = (int) $data['team_id'];
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;

        $data['slug'] = app(GenerateUniqueWikiSlugAction::class)->execute(
            $teamId,
            (string) $data['title'],
        );

        $data['position'] = isset($data['position'])
            ? (int) $data['position']
            : (int) WikiPage::query()
                ->where('team_id', $teamId)
                ->where('parent_id', $parentId)
                ->max('position') + 1;

        $data['author_id'] = auth()->id();
        $data['updated_by_id'] = auth()->id();

        return $data;
    }
}
