<?php

declare(strict_types=1);

namespace App\Filament\Resources\Clients\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Client Details')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('team_id')
                            ->relationship('team', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),

                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->email()
                            ->maxLength(255),

                        TextInput::make('company_name')
                            ->label('Company')
                            ->maxLength(255),

                        TextInput::make('default_hourly_rate_cents')
                            ->label('Default hourly rate')
                            ->prefix('$')
                            ->numeric()
                            ->step('0.01')
                            ->minValue(0)
                            ->required()
                            ->default(10000)
                            ->formatStateUsing(fn (?int $state): ?string => $state !== null ? number_format($state / 100, 2, '.', '') : null)
                            ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) round(((float) $state) * 100) : null)
                            ->helperText('Enter dollars (e.g. 100.00); stored in cents.'),

                        TextInput::make('currency')
                            ->maxLength(3)
                            ->required()
                            ->default('USD')
                            ->helperText('ISO 4217 code, e.g. USD.'),

                        Textarea::make('address')
                            ->rows(3)
                            ->columnSpanFull(),

                        Textarea::make('notes')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
