<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Spatie\Permission\Models\Permission;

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

        $permissionIds = collect([
            $this->data['permissions_panel'] ?? [],
            $this->data['permissions_users'] ?? [],
            $this->data['permissions_posts'] ?? [],
        ])->flatten()->filter()->map(fn ($id): int => (int) $id)->all();

        $user->syncPermissions(Permission::whereIn('id', $permissionIds)->get());
    }
}
