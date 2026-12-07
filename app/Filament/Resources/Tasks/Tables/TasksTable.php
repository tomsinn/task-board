<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tasks\Tables;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Models\Task;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TasksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')
                    ->badge()
                    ->sortable(),

                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('project.name')
                    ->label('Project')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('epic.name')
                    ->label('Epic')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('team.name')
                    ->label('Team')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('assignee.name')
                    ->label('Assignee')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('reporter.name')
                    ->label('Reporter')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (TaskStatus $state): string => $state->label())
                    ->sortable(),

                TextColumn::make('priority')
                    ->badge()
                    ->formatStateUsing(fn (TaskPriority $state): string => $state->label())
                    ->sortable(),

                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (TaskType $state): string => $state->getLabel())
                    ->color(fn (TaskType $state): string => $state->getColor())
                    ->sortable(),

                TextColumn::make('due_date')
                    ->date()
                    ->sortable()
                    ->color(fn (Task $record): ?string => $record->due_date?->isPast()
                        && $record->status !== TaskStatus::Done ? 'danger' : null),

                TextColumn::make('position')
                    ->label('Pos')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('project_id')
                    ->relationship('project', 'name')
                    ->preload(),

                SelectFilter::make('status')
                    ->options(fn (): array => collect(TaskStatus::cases())
                        ->mapWithKeys(fn (TaskStatus $case): array => [$case->value => $case->label()])
                        ->all()),

                SelectFilter::make('priority')
                    ->options(fn (): array => collect(TaskPriority::cases())
                        ->mapWithKeys(fn (TaskPriority $case): array => [$case->value => $case->label()])
                        ->all()),

                SelectFilter::make('type')
                    ->options(fn (): array => collect(TaskType::cases())
                        ->mapWithKeys(fn (TaskType $case): array => [$case->value => $case->getLabel()])
                        ->all()),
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
