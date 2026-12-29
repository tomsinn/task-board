<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->group('browser')
    ->in('Browser');

/**
 * Seed the workspace permissions and roles.
 */
function seedWorkspacePermissions(): void
{
    (new PermissionSeeder)->run();
    (new RoleSeeder)->run();
}

/**
 * Create a user assigned the given role, ensuring roles and permissions are seeded.
 */
function createUserWithRole(string $role = 'member'): User
{
    seedWorkspacePermissions();

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}
