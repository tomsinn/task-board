<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/**
 * @mixin Team
 */
class TeamResource extends JsonResource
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
            'users_count' => (int) $this->users_count,
            'projects_count' => (int) $this->projects_count,
            'created_at' => $this->created_at->toIso8601String(),
            'members' => $this->whenLoaded('users', fn (): array => $this->serializeMembers()),
            'projects' => $this->whenLoaded('projects', fn (): array => $this->serializeProjects()),
            'can' => $this->authorizationFlags($request),
        ];
    }

    /**
     * Serialize the loaded team members.
     *
     * @return array<int, array{id: int, name: string, email: string}>
     */
    private function serializeMembers(): array
    {
        return $this->users
            ->map(fn (User $member): array => [
                'id' => (int) $member->getKey(),
                'name' => $member->name,
                'email' => $member->email,
            ])
            ->values()
            ->all();
    }

    /**
     * Serialize the loaded team projects.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function serializeProjects(): array
    {
        return $this->projects
            ->map(fn (Project $project): array => [
                'id' => (int) $project->getKey(),
                'name' => $project->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve the current user's ability flags for the team.
     *
     * @return array{update: bool, delete: bool}
     */
    private function authorizationFlags(Request $request): array
    {
        $gate = Gate::forUser($request->user());

        return [
            'update' => $gate->allows('update', $this->resource),
            'delete' => $gate->allows('delete', $this->resource),
        ];
    }
}
