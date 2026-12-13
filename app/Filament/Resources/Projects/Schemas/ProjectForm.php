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
                            ->label('Hourly rate')
                            ->prefix('$')
                            ->numeric()
                            ->step('0.01')
                            ->minValue(0)
                            ->formatStateUsing(fn (?int $state): ?string => $state !== null ? number_format($state / 100, 2, '.', '') : null)
                            ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) round(((float) $state) * 100) : null)
                            ->helperText('Optional; enter dollars (e.g. 100.00), stored in cents.'),
                    ]),
            ]);
    }
}
