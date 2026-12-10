<?php

declare(strict_types=1);

namespace App\Actions\TimeTracking;

use App\Models\TimeEntry;

final class StopTimerAction
{
    /**
     * Stop the running timer of the given entry and record its duration.
     */
    public function execute(TimeEntry $entry): TimeEntry
    {
        if (! $entry->isRunning()) {
            return $entry;
        }

        $startedAt = $entry->started_at;
        $endedAt = now();

        $entry->fill([
            'ended_at' => $endedAt,
            'duration_seconds' => max(1, (int) $startedAt->diffInSeconds($endedAt)),
        ])->save();

        return $entry;
    }
}
