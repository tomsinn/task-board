<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use Filament\Resources\Pages\CreateRecord;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    protected function afterCreate(): void
    {
        /** @var Role $role */
        $role = $this->record;

        $permissionIds = collect([
            $this->data['permissions_panel'] ?? [],
            $this->data['permissions_users'] ?? [],
            $this->data['permissions_posts'] ?? [],
        ])->flatten()->filter()->map(fn ($id): int => (int) $id)->all();

        $role->syncPermissions(Permission::whereIn('id', $permissionIds)->get());
    }
}
