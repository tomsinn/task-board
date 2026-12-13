<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices\Schemas;

use App\Enums\InvoiceStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Invoice Details')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('team_id')
                            ->relationship('team', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),

                        Select::make('client_id')
                            ->label('Client')
                            ->relationship('client', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),

                        Select::make('project_id')
                            ->label('Project')
                            ->relationship('project', 'name')
                            ->searchable()
                            ->preload()
                            ->helperText('Optional.'),

                        Select::make('created_by_id')
                            ->label('Created by')
                            ->relationship('createdBy', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->default(fn (): ?int => auth()->id() === null ? null : (int) auth()->id()),

                        TextInput::make('invoice_number')
                            ->required()
                            ->maxLength(255)
                            ->helperText('Must be unique within the team.'),

                        Select::make('status')
                            ->options(InvoiceStatus::class)
                            ->default(InvoiceStatus::Draft->value)
                            ->required(),

                        DatePicker::make('issue_date')
                            ->required(),

                        DatePicker::make('due_date')
                            ->required(),

                        TextInput::make('tax_rate_bps')
                            ->label('Tax rate (bps)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(10000)
                            ->default(0)
                            ->helperText('Basis points; 10000 = 100%.'),

                        TextInput::make('subtotal_cents')
                            ->label('Subtotal')
                            ->prefix('$')
                            ->numeric()
                            ->step('0.01')
                            ->minValue(0)
                            ->default(0)
                            ->formatStateUsing(fn (?int $state): ?string => $state !== null ? number_format($state / 100, 2, '.', '') : null)
                            ->dehydrateStateUsing(fn (mixed $state): int => filled($state) ? (int) round(((float) $state) * 100) : 0),

                        TextInput::make('tax_cents')
                            ->label('Tax')
                            ->prefix('$')
                            ->numeric()
                            ->step('0.01')
                            ->minValue(0)
                            ->default(0)
                            ->formatStateUsing(fn (?int $state): ?string => $state !== null ? number_format($state / 100, 2, '.', '') : null)
                            ->dehydrateStateUsing(fn (mixed $state): int => filled($state) ? (int) round(((float) $state) * 100) : 0),

                        TextInput::make('total_cents')
                            ->label('Total')
                            ->prefix('$')
                            ->numeric()
                            ->step('0.01')
                            ->minValue(0)
                            ->default(0)
                            ->formatStateUsing(fn (?int $state): ?string => $state !== null ? number_format($state / 100, 2, '.', '') : null)
                            ->dehydrateStateUsing(fn (mixed $state): int => filled($state) ? (int) round(((float) $state) * 100) : 0),

                        Textarea::make('notes')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
