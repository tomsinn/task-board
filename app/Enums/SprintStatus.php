<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SprintStatus: string implements HasColor, HasLabel
{
    case Planning = 'planning';
    case Active = 'active';
    case Completed = 'completed';

    /**
     * Get the human-readable label for the status.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Planning => 'Planning',
            self::Active => 'Active',
            self::Completed => 'Completed',
        };
    }

    /**
     * Get the badge color for the status.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::Planning => 'warning',
            self::Active => 'success',
            self::Completed => 'info',
        };
    }
}
