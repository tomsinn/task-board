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
            ->formatStateUsing(fn (?int $state): ?string => self::formatCents($state))
            ->dehydrateStateUsing(fn (mixed $state): ?int => self::dehydrateCents($state, $nullable));
    }

    /**
     * Format stored cents as a dollar string for display.
     */
    private static function formatCents(?int $state): ?string
    {
        return $state !== null ? number_format($state / 100, 2, '.', '') : null;
    }

    /**
     * Dehydrate a dollar string back to integer cents.
     */
    private static function dehydrateCents(mixed $state, bool $nullable): ?int
    {
        return filled($state) ? (int) round(((float) $state) * 100) : ($nullable ? null : 0);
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
