<?php

declare(strict_types=1);

namespace App\Actions\Board;

use App\Models\BoardColumn;

final class UpdateBoardColumnAction
{
    /**
     * Update the editable attributes of a board column.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function execute(BoardColumn $column, array $attributes): BoardColumn
    {
        $column->update([
            'name' => (string) $attributes['name'],
            'color' => (string) $attributes['color'],
            'wip_limit' => isset($attributes['wip_limit'])
                ? (int) $attributes['wip_limit']
                : null,
            'is_completed' => (bool) ($attributes['is_completed'] ?? false),
        ]);

        return $column;
    }
}
