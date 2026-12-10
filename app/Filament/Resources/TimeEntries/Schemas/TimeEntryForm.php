<?php

declare(strict_types=1);

namespace App\Filament\Resources\TimeEntries\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TimeEntryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Time Entry Details')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('project_id')
                            ->relationship('project', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),

                        Select::make('task_id')
                            ->relationship('task', 'title')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Select::make('user_id')
                            ->relationship('user', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),

                        DatePicker::make('started_at')
                            ->native(false)
                            ->required(),

                        TextInput::make('duration_seconds')
                            ->label('Duration (seconds)')
                            ->numeric()
                            ->minValue(0)
                            ->required(),

                        Toggle::make('is_billable')
                            ->label('Billable')
                            ->required(),

                        Textarea::make('description')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
