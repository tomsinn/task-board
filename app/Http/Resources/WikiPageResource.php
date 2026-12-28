<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\WikiPage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WikiPage
 */
class WikiPageResource extends JsonResource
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
            'title' => $this->title,
            'slug' => $this->slug,
            'content' => $this->content,
            'icon' => $this->icon,
            'position' => (int) $this->position,
            'is_pinned' => (bool) $this->is_pinned,
            'team_id' => (int) $this->team_id,
            'parent_id' => $this->nullableId($this->parent_id),
            'project_id' => $this->nullableId($this->project_id),
            'project' => $this->projectReference(),
            'author' => $this->authorReference(),
            'updated_by' => $this->updatedByReference(),
            'children' => $this->childrenPayload($request),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }

    /**
     * Cast a nullable foreign key to int, preserving null.
     */
    private function nullableId(mixed $id): ?int
    {
        return $id !== null ? (int) $id : null;
    }

    /**
     * Summarize the loaded project relation, preserving null.
     *
     * @return array{id: int, name: string, key: string}|null
     */
    private function projectReference(): ?array
    {
        return $this->relationLoaded('project') && $this->project !== null ? [
            'id' => (int) $this->project->getKey(),
            'name' => $this->project->name,
            'key' => $this->project->key,
        ] : null;
    }

    /**
     * Summarize the loaded author relation, preserving null.
     *
     * @return array{id: int, name: string}|null
     */
    private function authorReference(): ?array
    {
        return $this->relationLoaded('author') ? [
            'id' => (int) $this->author->getKey(),
            'name' => $this->author->name,
        ] : null;
    }

    /**
     * Summarize the loaded updatedBy relation, preserving null.
     *
     * @return array{id: int, name: string}|null
     */
    private function updatedByReference(): ?array
    {
        return $this->relationLoaded('updatedBy') && $this->updatedBy !== null ? [
            'id' => (int) $this->updatedBy->getKey(),
            'name' => $this->updatedBy->name,
        ] : null;
    }

    /**
     * Serialize the loaded children relation recursively.
     *
     * @return array<int, array<string, mixed>>
     */
    private function childrenPayload(Request $request): array
    {
        return $this->relationLoaded('children')
            ? WikiPageResource::collection($this->children)->resolve($request)
            : [];
    }
}
