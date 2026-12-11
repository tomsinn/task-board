<?php

declare(strict_types=1);

namespace App\Filament\Resources\Projects\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Project Details')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('key')
                            ->maxLength(10)
                            ->unique(ignoreRecord: true)
                            ->alphaNum()
                            ->placeholder('Auto-generated'),

                        Select::make('client_id')
                            ->label('Client')
                            ->relationship('client', 'name')
                            ->searchable()
                            ->preload()
                            ->helperText('Optional; the client this project is billed to.'),

                        TextInput::make('hourly_rate_cents')
                            ->label('Hourly rate (cents)')
                            ->numeric()
                            ->minValue(0)
                            ->helperText('Stored in cents; 10000 = 100.00.'),
                    ]),
            ]);
    }
}
