<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;

class MoneyField
{
    /**
     * Build a dollar-denominated text input that stores integer cents.
     *
     * When $nullable is false, blank input dehydrates to 0; otherwise it
     * dehydrates to null.
     */
    public static function input(string $name, string $label, bool $nullable = false): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->prefix('$')
            ->numeric()
            ->step('0.01')
            ->minValue(0)
            ->formatStateUsing(fn (?int $state): ?string => $state !== null ? number_format($state / 100, 2, '.', '') : null)
            ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) round(((float) $state) * 100) : ($nullable ? null : 0));
    }

    /**
     * Build a sortable money table column that divides stored cents for display.
     */
    public static function column(string $name, string $label, string|Closure $currency = 'USD'): TextColumn
    {
        return TextColumn::make($name)
            ->label($label)
            ->money($currency, divideBy: 100)
            ->sortable();
    }
}
