<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(fn (Role $record): bool => $record->name === 'super-admin'),
        ];
    }

    protected function afterSave(): void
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
