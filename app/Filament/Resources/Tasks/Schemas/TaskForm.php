<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tasks\Schemas;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Epic;
use App\Models\Team;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class TaskForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Task Details')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('project_id')
                            ->relationship('project', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function (Set $set): void {
                                $set('epic_id', null);
                                $set('team_id', null);
                            }),

                        Select::make('epic_id')
                            ->label('Epic')
                            ->options(fn (Get $get): array => filled($get('project_id'))
                                ? Epic::query()
                                    ->where('project_id', $get('project_id'))
                                    ->pluck('name', 'id')
                                    ->all()
                                : [])
                            ->searchable()
                            ->placeholder('None'),

                        Select::make('team_id')
                            ->label('Team')
                            ->options(fn (Get $get): array => filled($get('project_id'))
                                ? Team::query()
                                    ->whereHas('projects', fn (Builder $query): Builder => $query->whereKey($get('project_id')))
                                    ->pluck('name', 'id')
                                    ->all()
                                : [])
                            ->searchable()
                            ->placeholder('None'),

                        Select::make('assignee_id')
                            ->label('Assignee')
                            ->relationship('assignee', 'name')
                            ->searchable()
                            ->preload()
                            ->placeholder('Unassigned'),

                        Select::make('status')
                            ->options(fn (): array => collect(TaskStatus::cases())
                                ->mapWithKeys(fn (TaskStatus $case): array => [$case->value => $case->label()])
                                ->all())
                            ->required()
                            ->default(TaskStatus::Todo->value),

                        Select::make('priority')
                            ->options(fn (): array => collect(TaskPriority::cases())
                                ->mapWithKeys(fn (TaskPriority $case): array => [$case->value => $case->label()])
                                ->all())
                            ->required()
                            ->default(TaskPriority::Medium->value),

                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
