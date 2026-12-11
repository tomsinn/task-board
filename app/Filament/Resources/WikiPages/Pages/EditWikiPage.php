<?php

declare(strict_types=1);

namespace App\Filament\Resources\WikiPages\Pages;

use App\Actions\Wiki\GenerateUniqueWikiSlugAction;
use App\Filament\Resources\WikiPages\WikiPageResource;
use App\Models\WikiPage;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWikiPage extends EditRecord
{
    protected static string $resource = WikiPageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * Regenerate the slug when the title changes and track the editor.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();

        if ($record instanceof WikiPage) {
            $title = (string) ($data['title'] ?? $record->title);

            if ($title !== $record->title) {
                $data['slug'] = app(GenerateUniqueWikiSlugAction::class)->execute(
                    (int) $record->team_id,
                    $title,
                    (int) $record->getKey(),
                );
            }
        }

        $data['updated_by_id'] = auth()->id();

        return $data;
    }
}
