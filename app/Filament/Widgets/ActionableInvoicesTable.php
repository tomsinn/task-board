<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Support\MoneyField;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class ActionableInvoicesTable extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->actionableInvoicesQuery())
            ->columns($this->getColumns())
            ->recordActions([
                Action::make('edit')
                    ->label('Edit')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->url(fn (Invoice $record): string => InvoiceResource::getUrl('edit', ['record' => $record])),
            ])
            ->emptyStateHeading('No invoices need attention')
            ->emptyStateDescription('Every invoice has been sent and none are overdue.');
    }

    /**
     * @return Builder<Invoice>
     */
    private function actionableInvoicesQuery(): Builder
    {
        return Invoice::query()
            ->where(function (Builder $query): void {
                $query->where('status', InvoiceStatus::Draft);

                $query->orWhere(function (Builder $overdue): void {
                    $overdue->where('status', InvoiceStatus::Sent);
                    $overdue->where('due_date', '<', Carbon::today());
                });
            })
            ->with(['client', 'project'])
            ->orderBy('due_date');
    }

    /**
     * @return array<int, TextColumn>
     */
    private function getColumns(): array
    {
        return [
            TextColumn::make('invoice_number')
                ->label('Invoice'),

            TextColumn::make('client.name')
                ->label('Client'),

            TextColumn::make('status')
                ->badge()
                ->formatStateUsing(fn (InvoiceStatus $state): string => $state->label())
                ->color(fn (InvoiceStatus $state): string => match ($state) {
                    InvoiceStatus::Draft => 'gray',
                    InvoiceStatus::Sent => 'info',
                    InvoiceStatus::Paid => 'success',
                    InvoiceStatus::Void => 'danger',
                }),

            TextColumn::make('due_date')
                ->date()
                ->sortable(),

            MoneyField::column(
                'total_cents',
                'Total',
                fn (Invoice $record): string => $record->client->currency ?? 'USD',
            ),
        ];
    }
}
