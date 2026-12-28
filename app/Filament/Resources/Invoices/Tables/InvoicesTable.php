<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices\Tables;

use App\Enums\InvoiceStatus;
use App\Filament\Support\MoneyField;
use App\Models\Invoice;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['client', 'createdBy']))
            ->defaultSort('issue_date', 'desc')
            ->columns(self::getColumns())
            ->filters(self::getFilters())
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
            ...self::billingColumns(),
            ...self::metaColumns(),
        ];
    }

    /**
     * Billing columns: invoice number, client, project, status, and total.
     *
     * @return array<int, Column>
     */
    private static function billingColumns(): array
    {
        return [
            TextColumn::make('invoice_number')
                ->searchable()
                ->sortable(),

            TextColumn::make('client.name')
                ->label('Client')
                ->searchable()
                ->sortable(),

            TextColumn::make('project.name')
                ->label('Project')
                ->searchable()
                ->sortable()
                ->toggleable(),

            TextColumn::make('status')
                ->badge()
                ->formatStateUsing(fn (InvoiceStatus $state): string => $state->label())
                ->color(fn (InvoiceStatus $state): string => match ($state) {
                    InvoiceStatus::Draft => 'gray',
                    InvoiceStatus::Sent => 'info',
                    InvoiceStatus::Paid => 'success',
                    InvoiceStatus::Void => 'danger',
                })
                ->sortable(),

            MoneyField::column(
                'total_cents',
                'Total',
                fn (Invoice $record): string => $record->client->currency ?? 'USD',
            ),
        ];
    }

    /**
     * Date and audit columns: issue date, due date, creator, and creation timestamp.
     *
     * @return array<int, Column>
     */
    private static function metaColumns(): array
    {
        return [
            TextColumn::make('issue_date')
                ->date()
                ->sortable(),

            TextColumn::make('due_date')
                ->date()
                ->sortable()
                ->toggleable(),

            TextColumn::make('createdBy.name')
                ->label('Created by')
                ->searchable()
                ->toggleable(isToggledHiddenByDefault: true),

            TextColumn::make('created_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    /**
     * @return array<int, BaseFilter>
     */
    private static function getFilters(): array
    {
        return [
            SelectFilter::make('team_id')
                ->relationship('team', 'name')
                ->preload(),

            SelectFilter::make('status')
                ->options(InvoiceStatus::class),

            SelectFilter::make('client_id')
                ->relationship('client', 'name')
                ->preload(),
        ];
    }
}
