<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tasks\Tables;

use App\Enums\TaskPriority;
use App\Enums\TaskType;
use App\Models\Task;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TasksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::getColumns())
            ->filters(self::getFilters())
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

    /**
     * @return array<int, Column>
     */
    private static function getColumns(): array
    {
        return [
            ...self::taskColumns(),
            ...self::statusColumns(),
        ];
    }

    /**
     * Identity and people columns: key, title, project, epic, team, assignee, reporter.
     *
     * @return array<int, Column>
     */
    private static function taskColumns(): array
    {
        return [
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
        ];
    }

    /**
     * Workflow and scheduling columns: board column, priority, type, due date, position, created at.
     *
     * @return array<int, Column>
     */
    private static function statusColumns(): array
    {
        return [
            TextColumn::make('boardColumn.name')
                ->label('Column')
                ->badge()
                ->color(fn (Task $record): ?string => $record->boardColumn?->color)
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
                    && $record->boardColumn?->is_completed !== true ? 'danger' : null),

            TextColumn::make('position')
                ->label('Pos')
                ->sortable()
                ->toggleable(),

            TextColumn::make('created_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    /**
     * @return array<int, BaseFilter>
     */
    private static function getFilters(): array
    {
        return [
            SelectFilter::make('project_id')
                ->relationship('project', 'name')
                ->preload(),

            SelectFilter::make('board_column_id')
                ->label('Board Column')
                ->relationship('boardColumn', 'name')
                ->preload(),

            SelectFilter::make('priority')
                ->options(fn (): array => collect(TaskPriority::cases())
                    ->mapWithKeys(fn (TaskPriority $case): array => [$case->value => $case->label()])
                    ->all()),

            SelectFilter::make('type')
                ->options(fn (): array => collect(TaskType::cases())
                    ->mapWithKeys(fn (TaskType $case): array => [$case->value => $case->getLabel()])
                    ->all()),
        ];
    }
}
