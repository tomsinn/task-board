<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\TimeEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TimeEntry
 */
class TimeEntryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->getKey(),
            'description' => $this->description,
            'started_at' => $this->started_at->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),
            'duration_seconds' => (int) $this->duration_seconds,
            'is_billable' => (bool) $this->is_billable,
            'is_running' => $this->isRunning(),
            'project' => [
                'id' => (int) $this->project->getKey(),
                'name' => $this->project->name,
                'key' => $this->project->key,
            ],
            'task' => $this->task !== null ? [
                'id' => (int) $this->task->getKey(),
                'title' => $this->task->title,
            ] : null,
            'user' => [
                'id' => (int) $this->user->getKey(),
                'name' => $this->user->name,
            ],
        ];
    }
}
