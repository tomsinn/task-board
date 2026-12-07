<?php

declare(strict_types=1);

namespace App\Filament\Resources\Projects\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BoardColumnsRelationManager extends RelationManager
{
    protected static string $relationship = 'boardColumns';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),

                Select::make('color')
                    ->options([
                        'gray' => 'Gray',
                        'info' => 'Info',
                        'warning' => 'Warning',
                        'success' => 'Success',
                        'danger' => 'Danger',
                    ])
                    ->required()
                    ->default('gray'),

                TextInput::make('wip_limit')
                    ->label('WIP Limit')
                    ->numeric()
                    ->minValue(1)
                    ->placeholder('No limit'),

                Toggle::make('is_completed')
                    ->label('Completed column')
                    ->helperText('Tasks moved here are considered finished.')
                    ->default(false),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->reorderable('position')
            ->defaultSort('position')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('color')
                    ->badge()
                    ->sortable(),

                TextColumn::make('wip_limit')
                    ->label('WIP Limit')
                    ->badge()
                    ->placeholder('None')
                    ->toggleable(),

                TextColumn::make('tasks_count')
                    ->label('Tasks')
                    ->badge()
                    ->counts('tasks')
                    ->sortable(),

                IconColumn::make('is_completed')
                    ->label('Completed')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
