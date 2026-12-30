<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions([
            'teams.view',
            'teams.create',
            'teams.update',
            'teams.delete',
        ]);

        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions(Permission::all());

        $editor = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
        $editor->syncPermissions([
            'panel.access',
            'posts.view',
            'posts.create',
            'posts.edit',
            'projects.view',
            'teams.view',
            'epics.view',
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
        ]);

        $member = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web']);
        $member->syncPermissions([
            'posts.view',
            'projects.view',
            'teams.view',
            'epics.view',
            'tasks.view',
            'tasks.create',
            'tasks.update',
            'tasks.delete',
            'board.manage',
            'sprints.create',
            'sprints.manage',
            'clients.view',
            'invoices.view',
            'time-entries.view',
            'time-entries.create',
            'time-entries.update',
            'time-entries.delete',
            'wiki.view',
            'wiki.create',
            'wiki.update',
            'wiki.delete',
        ]);

        $viewer = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'web']);
        $viewer->syncPermissions([
            'posts.view',
            'projects.view',
            'teams.view',
            'epics.view',
            'tasks.view',
            'wiki.view',
        ]);
    }
}
