<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices\RelationManagers;

use App\Models\InvoiceItem;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('description')
                    ->required()
                    ->maxLength(255),

                TextInput::make('quantity_minutes')
                    ->label('Quantity (minutes)')
                    ->numeric()
                    ->minValue(0)
                    ->required(),

                TextInput::make('unit_rate_cents')
                    ->label('Unit rate')
                    ->prefix('$')
                    ->numeric()
                    ->step('0.01')
                    ->minValue(0)
                    ->required()
                    ->formatStateUsing(fn (?int $state): ?string => $state !== null ? number_format($state / 100, 2, '.', '') : null)
                    ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) round(((float) $state) * 100) : null),

                TextInput::make('amount_cents')
                    ->label('Amount')
                    ->prefix('$')
                    ->numeric()
                    ->step('0.01')
                    ->minValue(0)
                    ->required()
                    ->formatStateUsing(fn (?int $state): ?string => $state !== null ? number_format($state / 100, 2, '.', '') : null)
                    ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) round(((float) $state) * 100) : null)
                    ->helperText('Quantity in hours multiplied by the unit rate, rounded.'),

                TextInput::make('position')
                    ->label('Sort position')
                    ->numeric()
                    ->minValue(0)
                    ->default(fn (): int => ((int) InvoiceItem::query()
                        ->where('invoice_id', $this->getOwnerRecord()->getKey())
                        ->max('position')) + 1)
                    ->helperText('Defaults to the next position after the existing items.'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('invoice.client'))
            ->recordTitleAttribute('description')
            ->defaultSort('position')
            ->columns([
                TextColumn::make('description')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('quantity_minutes')
                    ->label('Minutes')
                    ->sortable(),

                TextColumn::make('unit_rate_cents')
                    ->label('Unit rate')
                    ->money(fn (InvoiceItem $record): string => $record->invoice->client->currency, divideBy: 100)
                    ->sortable(),

                TextColumn::make('amount_cents')
                    ->label('Amount')
                    ->money(fn (InvoiceItem $record): string => $record->invoice->client->currency, divideBy: 100)
                    ->sortable(),

                TextColumn::make('position')
                    ->label('Position')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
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
}
