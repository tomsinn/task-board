<?php

declare(strict_types=1);

namespace App\Filament\Resources\WikiPages\Schemas;

use App\Models\WikiPage;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class WikiPageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Page Details')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('team_id')
                            ->relationship('team', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),

                        Select::make('project_id')
                            ->label('Project')
                            ->relationship('project', 'name')
                            ->searchable()
                            ->preload(),

                        Select::make('parent_id')
                            ->label('Parent page')
                            ->relationship(
                                name: 'parent',
                                titleAttribute: 'title',
                                modifyQueryUsing: fn (Builder $query, ?WikiPage $record): Builder => $record === null
                                    ? $query
                                    : $query->whereNotIn('id', self::subtreeIds((int) $record->getKey())),
                            )
                            ->searchable()
                            ->preload(),

                        TextInput::make('title')
                            ->required()
                            ->maxLength(200),

                        TextInput::make('icon')
                            ->maxLength(16)
                            ->helperText('Optional emoji shown in the page tree.'),

                        TextInput::make('position')
                            ->label('Sort position')
                            ->numeric()
                            ->minValue(0)
                            ->helperText('Leave empty to append after the existing siblings.'),

                        Toggle::make('is_pinned')
                            ->label('Pinned')
                            ->helperText('Pin the page to the top of the tree.'),

                        Textarea::make('content')
                            ->rows(10)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Collect the IDs of the given page and all of its descendants, so the
     * parent select cannot introduce a circular tree.
     *
     * @return list<int>
     */
    private static function subtreeIds(int $pageId): array
    {
        $ids = [$pageId];
        $queue = [$pageId];

        while ($queue !== []) {
            $parentId = array_shift($queue);

            foreach (WikiPage::query()->where('parent_id', $parentId)->pluck('id') as $childId) {
                $ids[] = (int) $childId;
                $queue[] = (int) $childId;
            }
        }

        return $ids;
    }
}
