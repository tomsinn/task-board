<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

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

        $permissionIds = collect([
            $this->data['permissions_panel'] ?? [],
            $this->data['permissions_users'] ?? [],
            $this->data['permissions_posts'] ?? [],
        ])->flatten()->filter()->map(fn ($id): int => (int) $id)->all();

        $role->syncPermissions(Permission::whereIn('id', $permissionIds)->get());
    }
}
