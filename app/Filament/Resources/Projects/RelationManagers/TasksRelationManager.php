<?php

declare(strict_types=1);

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Enums\TaskType;
use App\Models\Project;
use App\Models\Task;
use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TasksRelationManager extends RelationManager
{
    protected static string $relationship = 'tasks';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),

                Select::make('board_column_id')
                    ->label('Board Column')
                    ->options(function (): array {
                        /** @var Project $project */
                        $project = $this->getOwnerRecord();

                        return $project->boardColumns()
                            ->pluck('name', 'id')
                            ->all();
                    })
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('position')
            ->columns([
                TextColumn::make('key')
                    ->badge(),

                TextColumn::make('title')
                    ->searchable(),

                TextColumn::make('boardColumn.name')
                    ->label('Column')
                    ->badge()
                    ->color(fn (Task $record): ?string => $record->boardColumn?->color),

                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (TaskType $state): string => $state->getLabel())
                    ->color(fn (TaskType $state): string => $state->getColor()),

                TextColumn::make('position')
                    ->label('Pos')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
                AssociateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DissociateAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DissociateBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
