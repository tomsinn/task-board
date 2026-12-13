<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use Filament\Resources\Pages\CreateRecord;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    protected function afterCreate(): void
    {
        /** @var Role $role */
        $role = $this->record;

        $permissionIds = collect($this->data)
            ->filter(fn (mixed $value, string $key): bool => str_starts_with($key, 'permissions_'))
            ->flatten()
            ->filter()
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $role->syncPermissions(Permission::whereIn('id', $permissionIds)->get());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
