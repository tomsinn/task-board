<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\Support\Htmlable;

enum TaskType: string implements HasColor, HasLabel
{
    case Story = 'story';
    case Task = 'task';
    case Bug = 'bug';
    case Subtask = 'subtask';

    /**
     * Get the human-readable label for the type.
     */
    public function getLabel(): string|Htmlable|null
    {
        return match ($this) {
            self::Story => 'Story',
            self::Task => 'Task',
            self::Bug => 'Bug',
            self::Subtask => 'Subtask',
        };
    }

    /**
     * Get the badge color for the type.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Story => 'info',
            self::Task => 'success',
            self::Bug => 'danger',
            self::Subtask => 'gray',
        };
    }
}
