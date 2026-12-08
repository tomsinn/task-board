<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tasks\Schemas;

use App\Enums\TaskPriority;
use App\Enums\TaskType;
use App\Models\BoardColumn;
use App\Models\Epic;
use App\Models\Team;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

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
                                $set('board_column_id', null);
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

                        Select::make('reporter_id')
                            ->label('Reporter')
                            ->relationship('reporter', 'name')
                            ->default(fn (): ?int => Auth::id() === null ? null : (int) Auth::id())
                            ->searchable()
                            ->preload()
                            ->placeholder('Unassigned'),

                        Select::make('board_column_id')
                            ->label('Board Column')
                            ->options(fn (Get $get): array => filled($get('project_id'))
                                ? BoardColumn::query()
                                    ->where('project_id', $get('project_id'))
                                    ->orderBy('position')
                                    ->pluck('name', 'id')
                                    ->all()
                                : [])
                            ->required()
                            ->searchable()
                            ->placeholder('Select a column'),

                        Select::make('priority')
                            ->options(fn (): array => collect(TaskPriority::cases())
                                ->mapWithKeys(fn (TaskPriority $case): array => [$case->value => $case->label()])
                                ->all())
                            ->required()
                            ->default(TaskPriority::Medium->value),

                        Select::make('type')
                            ->options(fn (): array => collect(TaskType::cases())
                                ->mapWithKeys(fn (TaskType $case): array => [$case->value => $case->getLabel()])
                                ->all())
                            ->required()
                            ->default(TaskType::Task->value),

                        DatePicker::make('due_date')
                            ->native(false),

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
