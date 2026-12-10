<?php

declare(strict_types=1);

namespace App\Actions\TimeTracking;

use App\Models\TimeEntry;

final class UpdateTimeEntryAction
{
    /**
     * Update a time entry and recompute its end time for completed entries.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(TimeEntry $entry, array $data): TimeEntry
    {
        $data['is_billable'] = filter_var($data['is_billable'] ?? $entry->is_billable, FILTER_VALIDATE_BOOLEAN);

        $entry->fill($data);

        if ($entry->ended_at !== null) {
            $entry->setAttribute('ended_at', $entry->started_at->copy()->addSeconds((int) $entry->duration_seconds));
        }

        $entry->save();

        return $entry;
    }
}
