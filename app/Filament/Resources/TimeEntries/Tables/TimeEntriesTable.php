<?php

declare(strict_types=1);

namespace App\Filament\Resources\TimeEntries\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TimeEntriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('started_at', 'desc')
            ->columns(self::getColumns())
            ->filters([
                SelectFilter::make('project_id')
                    ->relationship('project', 'name')
                    ->preload(),

                SelectFilter::make('user_id')
                    ->relationship('user', 'name')
                    ->preload(),

                SelectFilter::make('is_billable')
                    ->label('Billable')
                    ->options([
                        '1' => 'Billable',
                        '0' => 'Non-billable',
                    ]),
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

    /**
     * @return array<int, Column>
     */
    private static function getColumns(): array
    {
        return [
            TextColumn::make('project.name')
                ->label('Project')
                ->searchable()
                ->sortable(),

            TextColumn::make('task.title')
                ->label('Task')
                ->placeholder('—')
                ->searchable()
                ->sortable(),

            TextColumn::make('user.name')
                ->label('User')
                ->searchable()
                ->sortable(),

            TextColumn::make('started_at')
                ->label('Started')
                ->dateTime()
                ->sortable(),

            TextColumn::make('duration_seconds')
                ->label('Duration')
                ->formatStateUsing(fn (int $state): string => self::formatDuration($state))
                ->sortable(),

            IconColumn::make('is_billable')
                ->label('Billable')
                ->boolean(),

            TextColumn::make('description')
                ->label('Description')
                ->limit(40)
                ->searchable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    /**
     * Format whole seconds as a compact human label, e.g. "1h 30m".
     */
    private static function formatDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($hours === 0) {
            return $minutes > 0 ? "{$minutes}m" : ($seconds > 0 ? "{$seconds}s" : 'running');
        }

        return $minutes > 0 ? "{$hours}h {$minutes}m" : "{$hours}h";
    }
}
