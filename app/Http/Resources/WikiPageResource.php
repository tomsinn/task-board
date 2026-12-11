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
            'parent_id' => $this->parent_id !== null ? (int) $this->parent_id : null,
            'project_id' => $this->project_id !== null ? (int) $this->project_id : null,
            'project' => $this->relationLoaded('project') && $this->project !== null ? [
                'id' => (int) $this->project->getKey(),
                'name' => $this->project->name,
                'key' => $this->project->key,
            ] : null,
            'author' => $this->relationLoaded('author') && $this->author !== null ? [
                'id' => (int) $this->author->getKey(),
                'name' => $this->author->name,
            ] : null,
            'updated_by' => $this->relationLoaded('updatedBy') && $this->updatedBy !== null ? [
                'id' => (int) $this->updatedBy->getKey(),
                'name' => $this->updatedBy->name,
            ] : null,
            'children' => $this->relationLoaded('children')
                ? WikiPageResource::collection($this->children)->resolve($request)
                : [],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
