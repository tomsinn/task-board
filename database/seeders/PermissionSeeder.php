<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'panel.access',
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'posts.view',
            'posts.create',
            'posts.edit',
            'posts.delete',
            'teams.view',
            'teams.create',
            'teams.update',
            'teams.delete',
            'projects.view',
            'projects.create',
            'projects.update',
            'projects.delete',
            'epics.view',
            'epics.create',
            'epics.update',
            'epics.delete',
            'tasks.view',
            'tasks.create',
            'tasks.update',
            'tasks.delete',
            'board.manage',
            'sprints.create',
            'sprints.manage',
            'clients.view',
            'clients.create',
            'clients.update',
            'clients.delete',
            'invoices.view',
            'invoices.create',
            'invoices.update',
            'invoices.delete',
            'time-entries.view',
            'time-entries.create',
            'time-entries.update',
            'time-entries.delete',
            'wiki.view',
            'wiki.create',
            'wiki.update',
            'wiki.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }
    }
}
