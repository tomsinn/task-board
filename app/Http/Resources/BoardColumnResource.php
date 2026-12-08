<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\BoardColumn;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BoardColumn
 */
class BoardColumnResource extends JsonResource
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
            'name' => $this->name,
            'color' => $this->color,
            'position' => (int) $this->position,
            'wip_limit' => $this->wip_limit,
            'is_completed' => (bool) $this->is_completed,
            'tasks' => TaskResource::collection($this->tasks)->resolve($request),
        ];
    }
}
