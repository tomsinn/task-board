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

        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);

        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions(Permission::all());

        $editor = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
        $editor->syncPermissions([
            'panel.access',
            'posts.view',
            'posts.create',
            'posts.edit',
            'projects.view',
            'epics.view',
            'tasks.view',
            'tasks.create',
            'tasks.update',
            'tasks.delete',
            'board.manage',
            'sprints.create',
            'sprints.manage',
        ]);

        $member = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web']);
        $member->syncPermissions([
            'posts.view',
            'projects.view',
            'epics.view',
            'tasks.view',
            'tasks.create',
            'tasks.update',
            'tasks.delete',
            'board.manage',
            'sprints.create',
            'sprints.manage',
        ]);

        $viewer = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'web']);
        $viewer->syncPermissions([
            'posts.view',
            'projects.view',
            'epics.view',
            'tasks.view',
        ]);
    }
}
