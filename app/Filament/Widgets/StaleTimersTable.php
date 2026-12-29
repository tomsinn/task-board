<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\TimeEntries\TimeEntryResource;
use App\Models\TimeEntry;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class StaleTimersTable extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->staleTimersQuery())
            ->columns($this->getColumns())
            ->recordActions([
                Action::make('edit')
                    ->label('Edit')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->url(fn (TimeEntry $record): string => TimeEntryResource::getUrl('edit', ['record' => $record])),
            ])
            ->emptyStateHeading('No stale timers')
            ->emptyStateDescription('Every running timer was started in the last 8 hours.');
    }

    /**
     * @return Builder<TimeEntry>
     */
    private function staleTimersQuery(): Builder
    {
        return TimeEntry::query()
            ->running()
            ->where('started_at', '<', now()->subHours(8))
            ->with(['user', 'project', 'task'])
            ->orderBy('started_at');
    }

    /**
     * @return array<int, TextColumn>
     */
    private function getColumns(): array
    {
        return [
            TextColumn::make('user.name')
                ->label('User'),

            TextColumn::make('project.name')
                ->label('Project'),

            TextColumn::make('description')
                ->label('Task')
                ->formatStateUsing(function (TimeEntry $record): string {
                    $task = $record->task;

                    if ($task !== null) {
                        return $task->key;
                    }

                    return $record->description ?? '';
                }),

            TextColumn::make('started_at')
                ->since()
                ->sortable(),
        ];
    }
}
