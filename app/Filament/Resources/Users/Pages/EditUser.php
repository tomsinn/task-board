<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        /** @var User $user */
        $user = $this->record;

        $permissionIds = collect($this->data)
            ->filter(fn (mixed $value, string $key): bool => str_starts_with($key, 'permissions_'))
            ->flatten()
            ->filter()
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $user->syncPermissions(Permission::whereIn('id', $permissionIds)->get());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
